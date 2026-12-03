<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\DTO\AccountDeletionSummary;
use App\Models\Conta;
use App\Models\Enums\StatusConta;
use PDO;

/**
 * Única porta de SQL da exclusão de conta (LGPD).
 *
 * Não abre nem confirma transação: o AccountDeletionService é o dono do
 * escopo transacional e chama os métodos na ordem que respeita as FKs.
 */
final class AccountDeletionRepository
{
    private const CONTA_COLUMNS = 'id, nome_empresa, cnpj, segmento, porte, ramo_atividade,
        cidade, uf, status_conta, plano_codigo, trial_inicio, trial_fim, ativo_desde,
        exclusao_solicitada_em';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function find(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::CONTA_COLUMNS . '
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Trava a conta para a solicitação ou para a purga (dentro da transação do service).
     */
    public function findContaForUpdate(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::CONTA_COLUMNS . '
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Grava o pedido. A cláusula de data nula protege a data original em caso de
     * concorrência: uma segunda solicitação não altera o registro.
     */
    public function marcarSolicitada(int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET status_conta = :status,
                 exclusao_solicitada_em = NOW(),
                 atualizado_em = NOW()
             WHERE id = :id
               AND exclusao_solicitada_em IS NULL
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'status' => StatusConta::Bloqueado->value,
            'id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Invalida todas as sessões da conta (inclusive outros dispositivos).
     */
    public function incrementarSessionVersion(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET session_version = session_version + 1,
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id'
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    /**
     * Substitui o hash de senha de todos os usuários da conta. O hash antigo
     * nunca é lido nem gravado em log.
     */
    public function trocarSenhas(int $contaId, string $senhaHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET senha_hash = :senha_hash,
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id'
        );
        $stmt->execute([
            'senha_hash' => $senhaHash,
            'conta_id' => $contaId,
        ]);
    }

    /**
     * Rate limit atômico da confirmação por senha.
     *
     * @return array{allowed:bool,count:int,limit:int,retry_after:int}
     */
    public function registrarTentativa(string $chave, int $limite, int $janelaSegundos = 3600): array
    {
        $limite = max(1, $limite);
        $janelaSegundos = max(1, $janelaSegundos);
        $agora = time();
        $janelaInicioTs = intdiv($agora, $janelaSegundos) * $janelaSegundos;
        $janelaInicio = date('Y-m-d H:i:s', $janelaInicioTs);
        $retryAfter = max(1, $janelaInicioTs + $janelaSegundos - $agora);

        $stmt = $this->pdo->prepare(
            'INSERT INTO rate_limits (chave, janela_inicio, contador)
             VALUES (:chave, :janela, 1)
             ON DUPLICATE KEY UPDATE contador = contador + 1'
        );
        $stmt->execute([
            'chave' => $chave,
            'janela' => $janelaInicio,
        ]);

        $stmt = $this->pdo->prepare(
            'SELECT contador, bloqueado_ate
             FROM rate_limits
             WHERE chave = :chave AND janela_inicio = :janela
             LIMIT 1'
        );
        $stmt->execute([
            'chave' => $chave,
            'janela' => $janelaInicio,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = is_array($row) ? (int) ($row['contador'] ?? 0) : 0;

        if ($count > $limite) {
            $bloqueio = $this->pdo->prepare(
                'UPDATE rate_limits
                 SET bloqueado_ate = :bloqueado_ate
                 WHERE chave = :chave AND janela_inicio = :janela'
            );
            $bloqueio->execute([
                'bloqueado_ate' => date('Y-m-d H:i:s', $janelaInicioTs + $janelaSegundos),
                'chave' => $chave,
                'janela' => $janelaInicio,
            ]);
        }

        return [
            'allowed' => $count <= $limite,
            'count' => $count,
            'limit' => $limite,
            'retry_after' => $retryAfter,
        ];
    }

    /**
     * Contas bloqueadas cujo prazo de retenção já venceu.
     *
     * @return array<int, Conta>
     */
    public function contasElegiveis(int $dias, int $limite = 100): array
    {
        $dias = max(30, $dias);
        $limite = max(1, min(100, $limite));

        $stmt = $this->pdo->prepare(
            'SELECT ' . self::CONTA_COLUMNS . '
             FROM contas
             WHERE status_conta = :status
               AND exclusao_solicitada_em IS NOT NULL
               AND exclusao_solicitada_em <= DATE_SUB(NOW(), INTERVAL ' . $dias . ' DAY)
               AND excluido_em IS NULL
             ORDER BY exclusao_solicitada_em ASC, id ASC
             LIMIT ' . $limite
        );
        $stmt->execute(['status' => StatusConta::Bloqueado->value]);

        $contas = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            $conta = $this->hydrate($row);
            if ($conta !== null) {
                $contas[] = $conta;
            }
        }

        return $contas;
    }

    public function contarDados(int $contaId): AccountDeletionSummary
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM usuarios WHERE conta_id = :conta_usuarios) AS usuarios,
                (SELECT COUNT(*) FROM clientes WHERE conta_id = :conta_clientes) AS clientes,
                (SELECT COUNT(*) FROM negocios WHERE conta_id = :conta_negocios) AS negocios,
                (SELECT COUNT(*) FROM negocio_pessoas WHERE conta_id = :conta_pessoas) AS pessoas,
                (SELECT COUNT(*) FROM interacoes WHERE conta_id = :conta_interacoes) AS interacoes,
                (SELECT COUNT(*) FROM negocio_historico WHERE conta_id = :conta_historico) AS historico,
                (SELECT COUNT(*) FROM execucoes_servico WHERE conta_id = :conta_execucoes) AS execucoes,
                (SELECT COUNT(*) FROM documentos WHERE conta_id = :conta_documentos) AS documentos,
                (SELECT COUNT(*) FROM convites WHERE conta_id = :conta_convites) AS convites
             LIMIT 1'
        );
        $stmt->execute([
            'conta_usuarios' => $contaId,
            'conta_clientes' => $contaId,
            'conta_negocios' => $contaId,
            'conta_pessoas' => $contaId,
            'conta_interacoes' => $contaId,
            'conta_historico' => $contaId,
            'conta_execucoes' => $contaId,
            'conta_documentos' => $contaId,
            'conta_convites' => $contaId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return AccountDeletionSummary::vazio($contaId);
        }

        return new AccountDeletionSummary(
            contaId: $contaId,
            usuarios: (int) $row['usuarios'],
            clientes: (int) $row['clientes'],
            negocios: (int) $row['negocios'],
            pessoas: (int) $row['pessoas'],
            interacoes: (int) $row['interacoes'],
            historico: (int) $row['historico'],
            execucoes: (int) $row['execucoes'],
            documentos: (int) $row['documentos'],
            convites: (int) $row['convites'],
        );
    }

    /**
     * Gera um CNPJ sintético de 14 dígitos, único, sem reutilizar o CNPJ real.
     * O prefixo 9 não forma um CNPJ válido e é reservado para contas removidas.
     */
    public function cnpjSintetico(int $contaId): string
    {
        $base = substr(str_pad((string) $contaId, 13, '0', STR_PAD_LEFT), -13);
        $candidato = '9' . $base;

        if (!$this->cnpjEmUso($candidato, $contaId)) {
            return $candidato;
        }

        for ($i = 0; $i < 50; $i++) {
            $candidato = '9' . str_pad((string) random_int(0, 9999999999999), 13, '0', STR_PAD_LEFT);
            if (!$this->cnpjEmUso($candidato, $contaId)) {
                return $candidato;
            }
        }

        throw new \RuntimeException('Não foi possível gerar um CNPJ sintético único.');
    }

    public function cnpjEmUso(string $cnpj, int $ignorarContaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM contas WHERE cnpj = :cnpj AND id <> :id LIMIT 1'
        );
        $stmt->execute(['cnpj' => $cnpj, 'id' => $ignorarContaId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Confirma que a conta já foi purgada, para a limpeza de arquivos restantes.
     */
    public function estaExcluida(int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM contas
             WHERE id = :id
               AND status_conta = :status
               AND excluido_em IS NOT NULL
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $contaId,
            'status' => StatusConta::Excluido->value,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function anonimizarConta(int $contaId, string $cnpjSintetico): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET nome_empresa = :nome_empresa,
                 cnpj = :cnpj,
                 segmento = :segmento,
                 cidade = :cidade,
                 uf = :uf,
                 status_conta = :status,
                 excluido_em = NOW(),
                 atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'nome_empresa' => 'Conta removida',
            'cnpj' => $cnpjSintetico,
            'segmento' => '—',
            'cidade' => '—',
            'uf' => 'XX',
            'status' => StatusConta::Excluido->value,
            'id' => $contaId,
        ]);
    }

    public function anonimizarUsuarios(int $contaId, string $senhaHash): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios
             SET nome = 'Usuário',
                 sobrenome = 'Removido',
                 email = CONCAT('removido.', id, '@anon.invalid'),
                 whatsapp = '',
                 senha_hash = :senha_hash,
                 status = 'inativo',
                 session_version = session_version + 1,
                 excluido_em = NOW(),
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id"
        );
        $stmt->execute([
            'senha_hash' => $senhaHash,
            'conta_id' => $contaId,
        ]);
    }

    public function anonimizarClientes(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE clientes
             SET nome = 'Cliente removido',
                 email = NULL,
                 telefone = NULL,
                 documento = NULL,
                 observacoes = NULL,
                 excluido_em = NOW(),
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id"
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function anonimizarPessoas(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE negocio_pessoas
             SET nome = 'Pessoa removida',
                 email = NULL,
                 telefone = NULL
             WHERE conta_id = :conta_id"
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function anonimizarInteracoes(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE interacoes
             SET resumo = '[Conteúdo removido]'
             WHERE conta_id = :conta_id"
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    /**
     * O motivo da perda é limpo, mas a constraint chk_negocios_perda exige um
     * texto quando o status é 'perdido'; nesse caso fica o marcador neutro.
     */
    public function anonimizarNegocios(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE negocios
             SET titulo = CONCAT('Negócio removido #', id),
                 motivo_perda = CASE
                     WHEN status = 'perdido' THEN '[Motivo removido]'
                     ELSE NULL
                 END,
                 concorrente = NULL,
                 condicao_pagamento = NULL,
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id"
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function anonimizarHistorico(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE negocio_historico
             SET descricao = '[Registro removido]',
                 dados_json = NULL
             WHERE conta_id = :conta_id"
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function anonimizarExecucoes(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE execucoes_servico
             SET observacoes = NULL
             WHERE conta_id = :conta_id'
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function removerDocumentos(int $contaId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM documentos WHERE conta_id = :conta_id');
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function removerConvites(int $contaId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM convites WHERE conta_id = :conta_id');
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function removerConfirmacoesEmail(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE ce
             FROM confirmacao_email ce
             INNER JOIN usuarios u ON u.id = ce.usuario_id
             WHERE u.conta_id = :conta_id'
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    public function removerRecuperacoesSenha(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE rs
             FROM recuperacao_senha rs
             INNER JOIN usuarios u ON u.id = rs.usuario_id
             WHERE u.conta_id = :conta_id'
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    private function hydrate(mixed $row): ?Conta
    {
        if (!is_array($row)) {
            return null;
        }

        return Conta::fromRow($row, (int) $row['id']);
    }
}
