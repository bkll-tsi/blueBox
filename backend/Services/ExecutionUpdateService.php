<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ExecucaoServico;
use App\Repositories\ExecucaoRepository;
use App\Support\History;
use App\Support\Logger;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Alteração de status das execuções de serviço (TASK-19).
 *
 * A máquina de estados é validada aqui, nunca no cliente. O service é dono da
 * transação: atualiza a execução e grava o histórico no negócio de origem no
 * mesmo commit. Nenhum valor financeiro circula por este fluxo.
 */
final class ExecutionUpdateService
{
    public const MSG_STATUS = 'Status inválido.';
    public const MSG_TRANSICAO = 'Transição de status não permitida.';
    public const MSG_INICIO = 'Inicie a execução antes de concluir.';
    public const MSG_OBSERVACOES = 'Observações muito longas.';
    public const MSG_NAO_ENCONTRADA = 'Execução não encontrada.';
    public const MSG_SUCESSO = 'Status da execução atualizado.';

    /** @var array<string, array<int, string>> */
    private const TRANSICOES = [
        ExecucaoServico::STATUS_PLANEJADO => [
            ExecucaoServico::STATUS_EM_EXECUCAO,
            ExecucaoServico::STATUS_PAUSADO,
            ExecucaoServico::STATUS_CANCELADO,
        ],
        ExecucaoServico::STATUS_EM_EXECUCAO => [
            ExecucaoServico::STATUS_PAUSADO,
            ExecucaoServico::STATUS_CONCLUIDO,
            ExecucaoServico::STATUS_CANCELADO,
        ],
        ExecucaoServico::STATUS_PAUSADO => [
            ExecucaoServico::STATUS_EM_EXECUCAO,
            ExecucaoServico::STATUS_CANCELADO,
        ],
        ExecucaoServico::STATUS_CONCLUIDO => [
            ExecucaoServico::STATUS_EM_EXECUCAO,
        ],
        ExecucaoServico::STATUS_CANCELADO => [],
    ];

    /** @var array<string, string> */
    private const ROTULOS = [
        ExecucaoServico::STATUS_PLANEJADO => 'Planejado',
        ExecucaoServico::STATUS_EM_EXECUCAO => 'Em execução',
        ExecucaoServico::STATUS_PAUSADO => 'Pausado',
        ExecucaoServico::STATUS_CONCLUIDO => 'Concluído',
        ExecucaoServico::STATUS_CANCELADO => 'Cancelado',
    ];

    private PDO $pdo;

    private ExecucaoRepository $execucoes;

    public function __construct(?PDO $pdo = null, ?ExecucaoRepository $execucoes = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->execucoes = $execucoes ?? new ExecucaoRepository($this->pdo);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,execucao?:ExecucaoServico}
     */
    public function alterarStatus(
        int $id,
        int $contaId,
        int $atorId,
        mixed $status,
        mixed $observacoes
    ): array {
        $novoStatus = is_string($status) ? strtolower(trim($status)) : '';

        if (!isset(self::TRANSICOES[$novoStatus])) {
            return $this->falha('validacao', self::MSG_STATUS, ['status' => self::MSG_STATUS]);
        }

        $observacoesTexto = null;

        if (is_string($observacoes)) {
            $observacoesTexto = trim($observacoes);

            if (mb_strlen($observacoesTexto, 'UTF-8') > 2000) {
                return $this->falha(
                    'validacao',
                    self::MSG_OBSERVACOES,
                    ['observacoes' => self::MSG_OBSERVACOES]
                );
            }
        } elseif ($observacoes !== null) {
            return $this->falha(
                'validacao',
                self::MSG_OBSERVACOES,
                ['observacoes' => self::MSG_OBSERVACOES]
            );
        }

        $this->pdo->beginTransaction();

        try {
            $execucao = $this->execucoes->find($id, $contaId, true);

            if ($execucao === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADA);
            }

            $statusAtual = $execucao->status;

            if (
                $novoStatus === ExecucaoServico::STATUS_CONCLUIDO
                && $execucao->iniciadoEm === null
                && $statusAtual !== ExecucaoServico::STATUS_EM_EXECUCAO
            ) {
                return $this->abortar('conflito', self::MSG_INICIO, ['status' => self::MSG_INICIO]);
            }

            $permitidos = self::TRANSICOES[$statusAtual] ?? [];

            if (!in_array($novoStatus, $permitidos, true)) {
                return $this->abortar('conflito', self::MSG_TRANSICAO, ['status' => self::MSG_TRANSICAO]);
            }

            $agora = new DateTimeImmutable('now');
            $iniciadoEm = $execucao->iniciadoEm?->format('Y-m-d H:i:s');
            $concluidoEm = $execucao->concluidoEm?->format('Y-m-d H:i:s');

            if ($novoStatus === ExecucaoServico::STATUS_EM_EXECUCAO && $iniciadoEm === null) {
                $iniciadoEm = $agora->format('Y-m-d H:i:s');
            }

            if ($novoStatus === ExecucaoServico::STATUS_CONCLUIDO) {
                $iniciadoEm ??= $agora->format('Y-m-d H:i:s');
                $concluidoEm = $agora->format('Y-m-d H:i:s');
            } elseif ($statusAtual === ExecucaoServico::STATUS_CONCLUIDO) {
                // Reabertura: a execução volta a andar sem data de conclusão.
                $concluidoEm = null;
            }

            $observacoesFinal = is_string($observacoes)
                ? ($observacoesTexto === '' ? null : $observacoesTexto)
                : $execucao->observacoes;

            if (!$this->execucoes->changeStatus(
                $id,
                $contaId,
                $novoStatus,
                $iniciadoEm,
                $concluidoEm,
                $observacoesFinal
            )) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADA);
            }

            History::log(
                $execucao->negocioId,
                'execucao',
                'Execução: status alterado de ' . self::rotulo($statusAtual)
                    . ' para ' . self::rotulo($novoStatus) . '.',
                [
                    'execucao_id' => $id,
                    'servico_id' => $execucao->servicoId,
                    'status_anterior' => $statusAtual,
                    'status_novo' => $novoStatus,
                ]
            );

            $atualizada = $this->execucoes->find($id, $contaId);

            if ($atualizada === null) {
                throw new \RuntimeException('Execução atualizada não encontrada.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao atualizar execução de serviço.', [
                'execucao_id' => $id,
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar a execução. Tente novamente.');
        }

        Logger::app('Status da execução atualizado.', [
            'execucao_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
            'status' => $novoStatus,
        ]);

        return [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_SUCESSO,
            'errors' => [],
            'execucao' => $atualizada,
        ];
    }

    public static function rotulo(string $status): string
    {
        return self::ROTULOS[$status] ?? ucfirst($status);
    }

    /**
     * @return array<int, string>
     */
    public static function transicoesPermitidas(string $status): array
    {
        return self::TRANSICOES[$status] ?? [];
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,execucao?:ExecucaoServico}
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
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,execucao?:ExecucaoServico}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
