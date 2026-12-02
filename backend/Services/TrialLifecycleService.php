<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Conta;
use App\Models\Enums\StatusConta;
use App\Repositories\ContaRepository;
use App\Support\Logger;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Ciclo de vida do trial e da ativação manual do plano.
 *
 * Toda transição roda em transação, com SELECT ... FOR UPDATE na conta e
 * registro em security.log (conta, de -> para, origem).
 */
final class TrialLifecycleService
{
    public const MSG_CONTA = 'Conta não encontrada.';
    public const MSG_EXCLUIDA = 'Conta excluída não pode ser reativada.';
    public const MSG_ATIVA = 'Conta já está ativa; use --force para reativar.';

    private PDO $pdo;

    private ContaRepository $contas;

    private PlanCatalog $planos;

    public function __construct(
        ?PDO $pdo = null,
        ?ContaRepository $contas = null,
        ?PlanCatalog $planos = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->contas = $contas ?? new ContaRepository($this->pdo);
        $this->planos = $planos ?? new PlanCatalog();
    }

    /**
     * Bloqueia todas as contas em trial vencido.
     *
     * Idempotente: uma segunda execução não encontra contas em trial e
     * devolve 0. Contas já bloqueadas, ativas ou excluídas são ignoradas.
     */
    public function expirarVencidos(string $origem = 'cli:expirar_trials.php'): int
    {
        $agora = new DateTimeImmutable();
        $auditoria = [];

        $this->pdo->beginTransaction();

        try {
            $candidatas = $this->contas->findTrialVencidos();

            foreach ($candidatas as $candidata) {
                $conta = $this->contas->findForUpdate($candidata->id);

                if ($conta === null || !$this->trialVencido($conta, $agora)) {
                    continue;
                }

                if (!$this->contas->bloquearTrialVencido($conta->id)) {
                    continue;
                }

                $auditoria[] = [
                    'conta_id' => $conta->id,
                    'de' => StatusConta::Trial->value,
                    'para' => StatusConta::Bloqueado->value,
                    'trial_fim' => $conta->trialFim?->format('Y-m-d H:i:s'),
                    'origem' => $origem,
                ];
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        foreach ($auditoria as $contexto) {
            Logger::security('Trial vencido; conta bloqueada.', $contexto);
        }

        return count($auditoria);
    }

    /**
     * Ativa manualmente o plano de uma conta.
     *
     * Aceita contas em trial ou bloqueadas. Conta ativa exige --force.
     * Conta excluída é recusada mesmo com --force.
     */
    public function ativar(
        int $contaId,
        string $plano,
        bool $force = false,
        string $origem = 'cli:ativar_plano.php'
    ): void {
        $planoCodigo = $this->planos->porCodigo($plano)['codigo'];
        $de = null;

        $this->pdo->beginTransaction();

        try {
            $conta = $this->contas->findForUpdate($contaId);

            if ($conta === null) {
                throw new RuntimeException(self::MSG_CONTA);
            }

            $de = $conta->statusConta->value;

            if ($conta->statusConta->isExcluido()) {
                throw new RuntimeException(self::MSG_EXCLUIDA);
            }

            if ($conta->statusConta->isAtivo() && !$force) {
                throw new RuntimeException(self::MSG_ATIVA);
            }

            if (!$conta->statusConta->isTrial()
                && !$conta->statusConta->isBloqueado()
                && !$conta->statusConta->isAtivo()) {
                throw new RuntimeException(self::MSG_CONTA);
            }

            $this->contas->ativarPlano($contaId, $planoCodigo);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        Logger::security('Plano ativado manualmente.', [
            'conta_id' => $contaId,
            'de' => $de,
            'para' => StatusConta::Ativo->value,
            'plano' => $planoCodigo,
            'force' => $force,
            'origem' => $origem,
        ]);
    }

    private function trialVencido(Conta $conta, DateTimeImmutable $agora): bool
    {
        return $conta->statusConta->isTrial()
            && $conta->trialFim !== null
            && $conta->trialFim < $agora;
    }
}
