<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Mail\MailService;
use App\Models\Negocio;
use App\Models\Proposta;
use App\Models\PropostaItem;
use App\Models\Usuario;
use App\Repositories\NegocioRepository;
use App\Repositories\PropostaRepository;
use App\Repositories\UsuarioRepository;
use App\Support\History;
use App\Support\Logger;
use App\Support\Money;
use PDO;
use Throwable;

/**
 * Casos de uso da proposta comercial do negócio (TASK-15).
 *
 * O administrador registra as propostas e enxerga os valores. O convidado vê o
 * histórico sem montantes e pode solicitar aprovação; o administrador decide pelo
 * painel. Proposta, aprovação e histórico são gravados na mesma transação; os
 * e-mails são enviados apenas depois do commit e nunca impedem a operação.
 */
final class ProposalService
{
    public const MSG_DESCRICAO = 'Descreva a proposta.';
    public const MSG_ITENS = 'Adicione pelo menos um item à proposta.';
    public const MSG_ITEM_DESCRICAO = 'Descreva o item da proposta.';
    public const MSG_ITEM_QUANTIDADE = 'Informe uma quantidade válida.';
    public const MSG_ITEM_VALOR = 'Informe um valor unitário válido.';
    public const MSG_DESCONTO = 'Informe um desconto válido.';
    public const MSG_CUSTO = 'Informe um custo válido.';
    public const MSG_CONDICAO = 'Condição de pagamento muito longa.';
    public const MSG_VALOR = 'Informe um valor válido.';
    public const MSG_TERMINAL = 'Negócios fechados não recebem novas propostas.';
    public const MSG_ADMIN = 'Você não tem permissão para gerenciar propostas.';
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_PROPOSTA_NAO_ENCONTRADA = 'Proposta não encontrada.';
    public const MSG_CRIADA = 'Proposta registrada.';
    public const MSG_FALHA = 'Não foi possível registrar a proposta. Tente novamente.';
    public const MSG_SOLICITACAO_CONVIDADO = 'Somente o convidado pode solicitar aprovação.';
    public const MSG_APROVACAO_PENDENTE = 'Esta proposta já está aguardando aprovação.';
    public const MSG_APROVACAO_APROVADA = 'Esta proposta já foi aprovada.';
    public const MSG_APROVACAO_NAO_PENDENTE = 'Esta proposta não está aguardando aprovação.';
    public const MSG_APROVACAO_SOLICITADA = 'Aprovação solicitada ao administrador.';
    public const MSG_APROVACAO_APROVADA_OK = 'Proposta aprovada.';
    public const MSG_APROVACAO_RECUSADA_OK = 'Proposta recusada.';
    public const MSG_MOTIVO = 'Descreva o motivo da recusa.';
    public const MSG_MOTIVO_LONGO = 'Motivo da recusa muito longo.';
    public const MSG_DECISAO_INVALIDA = 'Selecione aprovar ou recusar.';
    public const MSG_FALHA_APROVACAO = 'Não foi possível concluir a aprovação. Tente novamente.';

    private PDO $pdo;

    private PropostaRepository $propostas;

    private NegocioRepository $negocios;

    private UsuarioRepository $usuarios;

    private MailService $mail;

    public function __construct(
        ?PDO $pdo = null,
        ?PropostaRepository $propostas = null,
        ?NegocioRepository $negocios = null,
        ?UsuarioRepository $usuarios = null,
        ?MailService $mail = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->propostas = $propostas ?? new PropostaRepository($this->pdo);
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
        $this->mail = $mail ?? new MailService();
    }

    public function negocio(int $negocioId, int $contaId): ?Negocio
    {
        if ($negocioId <= 0 || $contaId <= 0) {
            return null;
        }

        return $this->negocios->find($negocioId, $contaId, false, true);
    }

    /**
     * @return array<int, Proposta>
     */
    public function listar(int $negocioId, int $contaId, bool $incluirValor = true): array
    {
        return $this->propostas->listByNegocio($negocioId, $contaId, $incluirValor);
    }

    /**
     * Atividades de aprovação exibidas no painel pós-login.
     *
     * @return array<int, Proposta>
     */
    public function atividadesAprovacao(Usuario $usuario): array
    {
        if ($usuario->contaId <= 0) {
            return [];
        }

        return $usuario->isAdmin()
            ? $this->propostas->pendingApprovals($usuario->contaId)
            : $this->propostas->approvalActivitiesByRequester($usuario->contaId, $usuario->id);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,proposta?:Proposta}
     */
    public function registrar(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $descricao,
        mixed $condicaoPagamento,
        mixed $valor,
        mixed $itens = null,
        mixed $desconto = null,
        mixed $custo = null
    ): array {
        if (!PermissionService::can($ator, 'proposta.gerenciar')) {
            return $this->falha('forbidden', self::MSG_ADMIN);
        }

        if ($contaId <= 0 || $negocioId <= 0) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $descricaoLegacy = is_string($descricao) ? trim($descricao) : '';
        $valorLegacy = $this->valorEmCentavos($valor);
        $valorLegacyInvalido = $valorLegacy === false;
        $valorLegacy = $valorLegacy === false ? null : $valorLegacy;

        $itensPreparados = $this->normalizarItens($itens);
        $itensNormalizados = $itensPreparados['itens'];
        $errors = $itensPreparados['errors'];

        if ($itensNormalizados === []) {
            if ($descricaoLegacy !== '' && !$valorLegacyInvalido) {
                $itemLegacy = PropostaItem::fromArray([
                    'descricao' => $descricaoLegacy,
                    'quantidade' => 1,
                    'valor_unitario' => $valorLegacy ?? 0,
                ]);

                if ($itemLegacy !== null) {
                    $itensNormalizados[] = $itemLegacy;
                }
            } else {
                $errors['itens'] = self::MSG_ITENS;
            }
        }

        if ($valorLegacyInvalido) {
            $errors['valor'] = self::MSG_VALOR;
        }

        $descricao = '';

        foreach ($itensNormalizados as $item) {
            $descricao .= ($descricao === '' ? '' : "\n") . $item->descricao;
        }

        $descricao = trim(mb_substr($descricao, 0, 2000, 'UTF-8'));

        if ($descricao === '') {
            $errors['descricao'] = self::MSG_DESCRICAO;
        } elseif (mb_strlen($descricao, 'UTF-8') < 3 || mb_strlen($descricao, 'UTF-8') > 2000) {
            $errors['descricao'] = self::MSG_DESCRICAO;
        }

        $condicaoPagamento = is_string($condicaoPagamento) ? trim($condicaoPagamento) : '';
        if ($condicaoPagamento !== '' && mb_strlen($condicaoPagamento, 'UTF-8') > 160) {
            $errors['condicao_pagamento'] = self::MSG_CONDICAO;
        }

        $descontoPercentual = $this->descontoPercentual($desconto);
        if ($descontoPercentual === false) {
            $errors['desconto_percentual'] = self::MSG_DESCONTO;
            $descontoPercentual = 0.0;
        }

        $custoCentavos = $this->valorEmCentavos($custo);
        if ($custoCentavos === false) {
            $errors['custo_estimado'] = self::MSG_CUSTO;
            $custoCentavos = null;
        }

        $subtotalCentavos = 0;
        foreach ($itensNormalizados as $item) {
            $subtotalCentavos += $item->totalCentavos();
        }

        $descontoCentavos = (int) round($subtotalCentavos * ($descontoPercentual / 100));
        $valorCentavos = max(0, $subtotalCentavos - $descontoCentavos);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $itensJson = json_encode(array_map(
            static fn (PropostaItem $item): array => $item->toArray(true),
            $itensNormalizados
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($itensJson === false) {
            return $this->falha('erro', self::MSG_FALHA);
        }

        $proposta = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($negocioId, $contaId, true, true);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
            }

            if (!$negocio->estaAberto()) {
                return $this->abortar('terminal', self::MSG_TERMINAL);
            }

            $proposta = $this->propostas->create(
                $contaId,
                $negocioId,
                $descricao,
                $condicaoPagamento === '' ? null : $condicaoPagamento,
                $valorCentavos,
                $itensJson,
                $descontoPercentual,
                $custoCentavos,
                $ator->id
            );

            // O histórico nunca recebe o valor da proposta.
            History::log(
                $negocioId,
                'proposta',
                'Proposta registrada.',
                ['proposta_id' => $proposta->id]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao registrar proposta.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA);
        }

        Logger::app('Proposta registrada.', [
            'proposta_id' => $proposta->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'criada',
            'message' => self::MSG_CRIADA,
            'errors' => [],
            'proposta' => $proposta,
        ];
    }

    /**
     * O convidado solicita aprovação da proposta ao administrador.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,proposta?:Proposta}
     */
    public function solicitarAprovacao(
        int $contaId,
        int $negocioId,
        int $propostaId,
        Usuario $ator
    ): array {
        if ($ator->isAdmin()) {
            return $this->falha('forbidden', self::MSG_SOLICITACAO_CONVIDADO);
        }

        if ($contaId <= 0 || $negocioId <= 0 || $propostaId <= 0) {
            return $this->falha('not_found', self::MSG_PROPOSTA_NAO_ENCONTRADA);
        }

        $proposta = null;

        $this->pdo->beginTransaction();

        try {
            $atual = $this->propostas->find($propostaId, $negocioId, $contaId, true, true);

            if ($atual === null) {
                return $this->abortar('not_found', self::MSG_PROPOSTA_NAO_ENCONTRADA);
            }

            if ($atual->aprovacaoPendente()) {
                return $this->abortar('aprovacao_pendente', self::MSG_APROVACAO_PENDENTE);
            }

            if ($atual->aprovacaoAprovada()) {
                return $this->abortar('aprovacao_aprovada', self::MSG_APROVACAO_APROVADA);
            }

            if (!$this->propostas->requestApproval($propostaId, $negocioId, $contaId, $ator->id)) {
                return $this->abortar('nao_pendente', self::MSG_APROVACAO_PENDENTE);
            }

            History::log(
                $negocioId,
                'proposta',
                'Aprovação de proposta solicitada.',
                ['proposta_id' => $propostaId]
            );

            $proposta = $this->propostas->find($propostaId, $negocioId, $contaId, true);

            if ($proposta === null) {
                throw new \RuntimeException('Proposta atualizada não encontrada.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao solicitar aprovação de proposta.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'proposta_id' => $propostaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_APROVACAO);
        }

        Logger::app('Aprovação de proposta solicitada.', [
            'proposta_id' => $propostaId,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        $this->notificarAdministradores($proposta, $ator);

        return [
            'ok' => true,
            'code' => 'solicitada',
            'message' => self::MSG_APROVACAO_SOLICITADA,
            'errors' => [],
            'proposta' => $proposta,
        ];
    }

    /**
     * O administrador aprova ou recusa uma solicitação pendente.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,proposta?:Proposta}
     */
    public function decidirAprovacao(
        int $contaId,
        int $negocioId,
        int $propostaId,
        Usuario $ator,
        mixed $acao,
        mixed $motivo
    ): array {
        if (!$ator->isAdmin()) {
            return $this->falha('forbidden', self::MSG_ADMIN);
        }

        $acao = is_string($acao) ? mb_strtolower(trim($acao), 'UTF-8') : '';
        if (!in_array($acao, ['aprovar', 'recusar'], true)) {
            return $this->falha('validacao', self::MSG_DECISAO_INVALIDA, [
                'acao' => self::MSG_DECISAO_INVALIDA,
            ]);
        }

        $motivo = is_string($motivo) ? trim($motivo) : '';
        $errors = [];

        if ($acao === 'recusar') {
            if (mb_strlen($motivo, 'UTF-8') < 3) {
                $errors['motivo'] = self::MSG_MOTIVO;
            } elseif (mb_strlen($motivo, 'UTF-8') > 500) {
                $errors['motivo'] = self::MSG_MOTIVO_LONGO;
            }
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $status = $acao === 'aprovar'
            ? Proposta::APROVACAO_APROVADA
            : Proposta::APROVACAO_RECUSADA;
        $proposta = null;

        $this->pdo->beginTransaction();

        try {
            $atual = $this->propostas->find($propostaId, $negocioId, $contaId, true, true);

            if ($atual === null) {
                return $this->abortar('not_found', self::MSG_PROPOSTA_NAO_ENCONTRADA);
            }

            if (!$atual->aprovacaoPendente()) {
                return $this->abortar('nao_pendente', self::MSG_APROVACAO_NAO_PENDENTE);
            }

            $decisaoValida = $this->propostas->decideApproval(
                $propostaId,
                $negocioId,
                $contaId,
                $ator->id,
                $status,
                $acao === 'recusar' ? $motivo : null
            );

            if (!$decisaoValida) {
                return $this->abortar('nao_pendente', self::MSG_APROVACAO_NAO_PENDENTE);
            }

            History::log(
                $negocioId,
                'proposta',
                $status === Proposta::APROVACAO_APROVADA
                    ? 'Proposta aprovada.'
                    : 'Proposta recusada.',
                ['proposta_id' => $propostaId]
            );

            $proposta = $this->propostas->find($propostaId, $negocioId, $contaId, true);

            if ($proposta === null) {
                throw new \RuntimeException('Proposta decidida não encontrada.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao decidir aprovação de proposta.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'proposta_id' => $propostaId,
                'usuario_id' => $ator->id,
                'acao' => $acao,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_APROVACAO);
        }

        Logger::app('Aprovação de proposta decidida.', [
            'proposta_id' => $propostaId,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
            'status' => $status,
        ]);

        $this->notificarSolicitante($proposta);

        return [
            'ok' => true,
            'code' => $status,
            'message' => $status === Proposta::APROVACAO_APROVADA
                ? self::MSG_APROVACAO_APROVADA_OK
                : self::MSG_APROVACAO_RECUSADA_OK,
            'errors' => [],
            'proposta' => $proposta,
        ];
    }

    private function notificarAdministradores(Proposta $proposta, Usuario $solicitante): void
    {
        $administradores = $this->usuarios->adminsAtivos($proposta->contaId);

        if ($administradores === []) {
            Logger::app('Solicitação de aprovação sem administrador ativo.', [
                'conta_id' => $proposta->contaId,
                'proposta_id' => $proposta->id,
            ]);
            return;
        }

        $solicitanteNome = trim($solicitante->nome . ' ' . $solicitante->sobrenome);

        foreach ($administradores as $administrador) {
            $this->mail->send(
                $administrador->email,
                'Nova solicitação de aprovação de proposta',
                'proposta-aprovacao-solicitada',
                [
                    'destinatario_nome' => trim($administrador->nome . ' ' . $administrador->sobrenome),
                    'solicitante_nome' => $solicitanteNome !== '' ? $solicitanteNome : 'Convidado',
                    'negocio_titulo' => $proposta->negocioTitulo ?? 'Negócio',
                    'cliente_nome' => $proposta->clienteNome ?? '',
                    'descricao' => $proposta->descricao,
                    'condicao_pagamento' => $proposta->condicaoPagamento,
                    'valor' => $proposta->valorCentavos !== null
                        ? Money::format($proposta->valorCentavos)
                        : null,
                    'url' => absolute_url('/painel'),
                ]
            );
        }
    }

    private function notificarSolicitante(Proposta $proposta): void
    {
        if ($proposta->aprovacaoSolicitadaPor === null) {
            return;
        }

        $solicitante = $this->usuarios->findById($proposta->aprovacaoSolicitadaPor);

        if ($solicitante === null || $solicitante->contaId !== $proposta->contaId) {
            return;
        }

        $this->mail->send(
            $solicitante->email,
            $proposta->aprovacaoAprovada()
                ? 'Proposta aprovada'
                : 'Proposta recusada',
            'proposta-aprovacao-resultado',
            [
                'nome' => trim($solicitante->nome . ' ' . $solicitante->sobrenome),
                'status' => $proposta->aprovacaoLabel(),
                'negocio_titulo' => $proposta->negocioTitulo ?? 'Negócio',
                'cliente_nome' => $proposta->clienteNome ?? '',
                'motivo' => $proposta->aprovacaoMotivo,
                'url' => absolute_url('/funil?negocio=' . $proposta->negocioId . '&aba=proposta&proposta=' . $proposta->id),
            ]
        );
    }

    /**
     * @return array{itens:array<int, PropostaItem>,errors:array<string,string>}
     */
    private function normalizarItens(mixed $itens): array
    {
        if (!is_array($itens)) {
            return ['itens' => [], 'errors' => []];
        }

        $normalizados = [];
        $errors = [];

        foreach ($itens as $indice => $item) {
            if (!is_array($item)) {
                continue;
            }

            $descricao = trim((string) ($item['descricao'] ?? ''));
            $quantidadeRaw = $item['quantidade'] ?? '';
            $valorRaw = $item['valor_unitario'] ?? '';

            $vazio = $descricao === ''
                && (is_string($quantidadeRaw) ? trim($quantidadeRaw) === '' : $quantidadeRaw === null)
                && (is_string($valorRaw) ? trim($valorRaw) === '' : $valorRaw === null);

            if ($vazio) {
                continue;
            }

            if ($descricao === '') {
                $errors['itens'] = self::MSG_ITEM_DESCRICAO;
                continue;
            }

            $quantidade = (float) str_replace(',', '.', (string) ($quantidadeRaw === '' ? '1' : $quantidadeRaw));

            if ($quantidade <= 0 || $quantidade > 999999) {
                $errors['itens'] = self::MSG_ITEM_QUANTIDADE;
                continue;
            }

            $valorCentavos = Money::toCents($valorRaw);

            if ($valorCentavos === null) {
                $errors['itens'] = self::MSG_ITEM_VALOR;
                continue;
            }

            $normalizados[] = new PropostaItem(
                descricao: mb_substr($descricao, 0, 255, 'UTF-8'),
                quantidade: $quantidade,
                valorUnitarioCentavos: $valorCentavos
            );
        }

        return ['itens' => $normalizados, 'errors' => $errors];
    }

    private function descontoPercentual(mixed $desconto): float|false
    {
        if ($desconto === null) {
            return 0.0;
        }

        if (is_string($desconto) && trim($desconto) === '') {
            return 0.0;
        }

        if (is_int($desconto) || is_float($desconto)) {
            $valor = (float) $desconto;
        } elseif (is_string($desconto)) {
            $valor = (float) str_replace(',', '.', trim($desconto));
        } else {
            return false;
        }

        return $valor >= 0 && $valor <= 100 ? $valor : false;
    }

    /**
     * @return int|false|null centavos, null quando vazio e false quando inválido
     */
    private function valorEmCentavos(mixed $valor): int|false|null
    {
        if ($valor === null) {
            return null;
        }

        if (is_string($valor) && trim($valor) === '') {
            return null;
        }

        $centavos = Money::toCents($valor);

        return $centavos === null ? false : $centavos;
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:false,code:string,message:string,errors:array<string,string>}
     */
    private function falha(string $code, string $message, array $errors = []): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:false,code:string,message:string,errors:array<string,string>}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
