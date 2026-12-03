<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ExecucaoServico;
use App\Models\Negocio;
use App\Repositories\ExecucaoRepository;
use PDO;

/**
 * Criação automática da execução do serviço ao ganhar um negócio (TASK-18).
 *
 * O chamador (DealOutcomeService) é o dono da transação: este serviço apenas
 * lê/insere e nunca abre, confirma ou desfaz transação. A criação é
 * idempotente por negócio — a restrição UNIQUE(negocio_id) é a última defesa
 * contra concorrência.
 */
final class ExecutionService
{
    public const OBSERVACAO_PADRAO = 'Execução criada automaticamente ao ganhar o negócio.';

    private PDO $pdo;

    private ExecucaoRepository $execucoes;

    public function __construct(?PDO $pdo = null, ?ExecucaoRepository $execucoes = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->execucoes = $execucoes ?? new ExecucaoRepository($this->pdo);
    }

    /**
     * Cria a execução do negócio ganho quando há serviço vinculado.
     *
     * @return int|null id da execução criada; null quando não há serviço ou
     *                  quando a execução já existe.
     */
    public function criarDoNegocio(Negocio $negocio, int $contaId): ?int
    {
        if ($negocio->servicoId === null || $negocio->servicoId <= 0) {
            return null;
        }

        if ($this->execucoes->findByNegocio($negocio->id, $contaId, true) !== null) {
            return null;
        }

        $prazo = $negocio->previsaoFechamento?->format('Y-m-d');

        return $this->execucoes->create(
            $contaId,
            $negocio->id,
            $negocio->servicoId,
            $negocio->clienteId,
            $negocio->responsavelId,
            ExecucaoServico::STATUS_PLANEJADO,
            $prazo,
            self::OBSERVACAO_PADRAO
        );
    }
}
