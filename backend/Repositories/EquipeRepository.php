<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\DTO\TeamMember;
use App\Models\Convite;
use App\Models\Usuario;
use PDO;

/**
 * Consultas da tela de equipe.
 *
 * Toda leitura/escrita de usuário e convite é escopada por conta_id.
 * O repositório não abre nem confirma transação: o TeamService é o dono.
 */
final class EquipeRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    /**
     * Uma única consulta para administrador, colaboradores e convites válidos.
     *
     * @return array<int, TeamMember>
     */
    public function listar(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id AS id,
                    'usuario' AS tipo,
                    u.nome,
                    u.sobrenome,
                    u.email,
                    u.papel,
                    u.status,
                    u.pode_editar_negocio,
                    u.pode_excluir_negocio,
                    u.pode_fechar_negocio,
                    u.ultimo_acesso_em,
                    NULL AS expira_em
             FROM usuarios u
             WHERE u.conta_id = :conta_usuarios
               AND u.excluido_em IS NULL
             UNION ALL
             SELECT c.id AS id,
                    'convite' AS tipo,
                    c.nome,
                    '' AS sobrenome,
                    c.email,
                    'colaborador' AS papel,
                    'pendente' AS status,
                    0 AS pode_editar_negocio,
                    0 AS pode_excluir_negocio,
                    0 AS pode_fechar_negocio,
                    NULL AS ultimo_acesso_em,
                    c.expira_em
             FROM convites c
             WHERE c.conta_id = :conta_convites
               AND c.status = 'pendente'
               AND c.expira_em > NOW()"
        );
        $stmt->execute([
            'conta_usuarios' => $contaId,
            'conta_convites' => $contaId,
        ]);

        $membros = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $membros[] = TeamMember::fromRow($row);
            }
        }

        usort($membros, static function (TeamMember $a, TeamMember $b): int {
            return self::ordem($a) <=> self::ordem($b)
                ?: strcasecmp($a->nomeCompleto() !== '' ? $a->nomeCompleto() : $a->email, $b->nomeCompleto() !== '' ? $b->nomeCompleto() : $b->email);
        });

        return $membros;
    }

    public function temConvitePendente(int $contaId, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1
             FROM convites
             WHERE conta_id = :conta_id
               AND email = :email
               AND status = 'pendente'
               AND expira_em > NOW()
             LIMIT 1"
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'email' => $email,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function contarConvitesRecentes(int $contaId, int $horas = 24): int
    {
        $horas = max(1, $horas);
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM convites
             WHERE conta_id = :conta_id
               AND criado_em >= DATE_SUB(NOW(), INTERVAL ' . $horas . ' HOUR)'
        );
        $stmt->execute(['conta_id' => $contaId]);

        return (int) $stmt->fetchColumn();
    }

    public function criarConvite(
        int $contaId,
        string $email,
        ?string $nome,
        string $tokenHash,
        int $criadoPor,
        int $horasValidade = 48
    ): int {
        $horasValidade = max(1, $horasValidade);
        $stmt = $this->pdo->prepare(
            "INSERT INTO convites
                (conta_id, email, nome, token_hash, status, expira_em, vaga_reservada, criado_por)
             VALUES
                (:conta_id, :email, :nome, :token_hash, 'pendente',
                 DATE_ADD(NOW(), INTERVAL " . $horasValidade . " HOUR), 1, :criado_por)"
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'email' => $email,
            'nome' => $nome !== null && $nome !== '' ? $nome : null,
            'token_hash' => $tokenHash,
            'criado_por' => $criadoPor > 0 ? $criadoPor : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function reenviarConvite(
        int $id,
        int $contaId,
        string $tokenHash,
        int $horasValidade = 48
    ): bool {
        $horasValidade = max(1, $horasValidade);
        $stmt = $this->pdo->prepare(
            "UPDATE convites
             SET token_hash = :token_hash,
                 status = 'pendente',
                 expira_em = DATE_ADD(NOW(), INTERVAL " . $horasValidade . " HOUR),
                 vaga_reservada = 1,
                 aceito_em = NULL,
                 cancelado_em = NULL,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status IN ('pendente', 'expirado')"
        );
        $stmt->execute([
            'token_hash' => $tokenHash,
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function cancelarConvite(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE convites
             SET status = 'cancelado',
                 cancelado_em = NOW(),
                 vaga_reservada = 0,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND status = 'pendente'"
        );
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function findUsuario(int $id, int $contaId, bool $forUpdate = false): ?Usuario
    {
        $sql = 'SELECT ' . $this->usuarioColumns() . '
                FROM usuarios u
                INNER JOIN contas c ON c.id = u.conta_id
                WHERE u.id = :id
                  AND u.conta_id = :conta_id
                  AND u.excluido_em IS NULL
                  AND c.excluido_em IS NULL
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Usuario::fromRow($row) : null;
    }

    public function findMemberUsuario(int $id, int $contaId): ?TeamMember
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id AS id,
                    'usuario' AS tipo,
                    u.nome,
                    u.sobrenome,
                    u.email,
                    u.papel,
                    u.status,
                    u.pode_editar_negocio,
                    u.pode_excluir_negocio,
                    u.pode_fechar_negocio,
                    u.ultimo_acesso_em,
                    NULL AS expira_em
             FROM usuarios u
             WHERE u.id = :id
               AND u.conta_id = :conta_id
               AND u.excluido_em IS NULL
             LIMIT 1"
        );
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? TeamMember::fromRow($row) : null;
    }

    public function findConvite(int $id, int $contaId, bool $forUpdate = false): ?Convite
    {
        $sql = 'SELECT ' . $this->conviteColumns() . '
                FROM convites cv
                INNER JOIN contas ct ON ct.id = cv.conta_id
                WHERE cv.id = :id
                  AND cv.conta_id = :conta_id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? Convite::fromRow($row) : null;
    }

    public function desativarColaborador(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios
             SET status = 'inativo',
                 session_version = session_version + 1,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND papel = 'colaborador'
               AND status = 'ativo'
               AND excluido_em IS NULL"
        );
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function reativarColaborador(int $id, int $contaId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios
             SET status = 'ativo',
                 email_confirmado_em = COALESCE(email_confirmado_em, NOW()),
                 session_version = session_version + 1,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND papel = 'colaborador'
               AND status = 'inativo'
               AND excluido_em IS NULL"
        );
        $stmt->execute([
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Cancela convites ainda pendentes do mesmo e-mail para não duplicar a
     * pessoa na listagem nem reservar duas vagas na reativação.
     */
    public function cancelarConvitesPendentesDoEmail(int $contaId, string $email): int
    {
        $stmt = $this->pdo->prepare(
            "UPDATE convites
             SET status = 'cancelado',
                 cancelado_em = NOW(),
                 vaga_reservada = 0,
                 atualizado_em = NOW()
             WHERE conta_id = :conta_id
               AND email = :email
               AND status = 'pendente'"
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'email' => $email,
        ]);

        return $stmt->rowCount();
    }

    public function atualizarPermissoes(
        int $id,
        int $contaId,
        bool $editar,
        bool $excluir,
        bool $fechar
    ): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE usuarios
             SET pode_editar_negocio = :editar,
                 pode_excluir_negocio = :excluir,
                 pode_fechar_negocio = :fechar,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND papel = 'colaborador'
               AND excluido_em IS NULL"
        );
        $stmt->execute([
            'editar' => $editar ? 1 : 0,
            'excluir' => $excluir ? 1 : 0,
            'fechar' => $fechar ? 1 : 0,
            'id' => $id,
            'conta_id' => $contaId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private static function ordem(TeamMember $membro): int
    {
        if ($membro->isAdmin()) {
            return 0;
        }

        if ($membro->isConvite()) {
            return 2;
        }

        if ($membro->isAtivo()) {
            return 1;
        }

        return 3;
    }

    private function usuarioColumns(): string
    {
        return 'u.id, u.conta_id, u.nome, u.sobrenome, u.email, u.whatsapp, u.senha_hash,
                u.papel, u.status, u.pode_editar_negocio, u.pode_excluir_negocio,
                u.pode_fechar_negocio, u.email_confirmado_em, u.session_version, u.ultimo_acesso_em,
                c.nome_empresa, c.status_conta, c.trial_fim, c.plano_codigo';
    }

    private function conviteColumns(): string
    {
        return 'cv.id, cv.conta_id, cv.email, cv.nome, cv.token_hash, cv.status,
                cv.expira_em, cv.vaga_reservada, cv.aceito_em,
                ct.nome_empresa, ct.status_conta, ct.trial_fim, ct.plano_codigo,
                ct.excluido_em AS conta_excluida_em';
    }
}
