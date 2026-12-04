<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTO\SeatUsage;
use App\Exceptions\SeatLimitException;
use App\Models\Enums\Papel;
use App\Models\Enums\StatusUsuario;
use App\Repositories\ContaRepository;
use App\Repositories\ConviteRepository;
use App\Support\Enums;
use PDO;
use Throwable;

/**
 * Limite de colaboradores do porte. O administrador não ocupa vaga.
 * Contagem = colaboradores ativos + convites pendentes válidos.
 */
final class SeatService
{
    private PDO $pdo;

    private ConviteRepository $convites;

    private ContaRepository $contas;

    public function __construct(
        ?PDO $pdo = null,
        ?ConviteRepository $convites = null,
        ?ContaRepository $contas = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->convites = $convites ?? new ConviteRepository($this->pdo);
        $this->contas = $contas ?? new ContaRepository($this->pdo);
    }

    public function limite(int $contaId): int
    {
        $porte = $this->porteDaConta($contaId);

        if ($porte === null) {
            return 0;
        }

        return self::limitePorPorte($porte['porte'], $porte['ramo']);
    }

    public function uso(int $contaId): SeatUsage
    {
        $limite = $this->limite($contaId);
        $ativos = $this->contarAtivos($contaId);
        $pendentes = $this->contarPendentes($contaId);
        $total = $ativos + $pendentes;

        return new SeatUsage(
            limite: $limite,
            ativos: $ativos,
            pendentes: $pendentes,
            total: $total,
            disponiveis: max(0, $limite - $total),
        );
    }

    /**
     * Garante vaga para um novo convite. Participa da transação corrente se houver.
     * No aceite, a reserva já conta: use uso()/limite() e recuse só se total > limite.
     */
    public function assertDisponivel(int $contaId): void
    {
        $owns = !$this->pdo->inTransaction();

        if ($owns) {
            $this->pdo->beginTransaction();
        }

        try {
            if ($this->contas->findForUpdate($contaId) === null) {
                throw new SeatLimitException('Conta não encontrada.');
            }

            $this->convites->expirarVencidos($contaId);
            $uso = $this->uso($contaId);

            if ($uso->limite < 1 || $uso->disponiveis < 1) {
                throw new SeatLimitException('Não há vaga disponível.', $uso);
            }

            if ($owns) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($owns && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public static function limitePorPorte(string $porte, string $ramo): int
    {
        $industria = Enums::normalizeRamo($ramo) === 'Indústria';

        return match ($porte) {
            'MEI' => 1,
            'ME' => $industria ? 19 : 9,
            'EPP' => $industria ? 99 : 49,
            default => 0,
        };
    }

    private function contarAtivos(int $contaId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM usuarios
             WHERE conta_id = :conta_id
               AND papel = :papel
               AND status = :status
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'papel' => Papel::Colaborador->value,
            'status' => StatusUsuario::Ativo->value,
        ]);

        return (int) $stmt->fetchColumn();
    }

    private function contarPendentes(int $contaId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM convites
             WHERE conta_id = :conta_id
               AND status = :status
               AND expira_em > NOW()
               AND vaga_reservada = 1'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'status' => 'pendente',
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{porte:string,ramo:string}|null
     */
    private function porteDaConta(int $contaId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT porte, ramo_atividade
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $contaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        return [
            'porte' => (string) ($row['porte'] ?? ''),
            'ramo' => (string) ($row['ramo_atividade'] ?? ''),
        ];
    }
}
