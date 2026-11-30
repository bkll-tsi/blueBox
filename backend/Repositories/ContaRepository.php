<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Conta;
use App\Models\Enums\StatusConta;
use PDO;

/**
 * Única porta de entrada/saída da tabela contas.
 */
final class ContaRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function find(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome_empresa, status_conta, trial_fim, plano_codigo
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function findForUpdate(int $id): ?Conta
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome_empresa, status_conta, trial_fim, plano_codigo
             FROM contas
             WHERE id = :id AND excluido_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function create(
        string $nomeEmpresa,
        string $cnpj,
        string $segmento,
        string $porte,
        string $ramoAtividade,
        string $cidade,
        string $uf
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO contas
                (nome_empresa, cnpj, segmento, porte, ramo_atividade, cidade, uf, status_conta, trial_inicio, trial_fim)
             VALUES
                (:nome_empresa, :cnpj, :segmento, :porte, :ramo_atividade, :cidade, :uf, :status, NULL, NULL)'
        );
        $stmt->execute([
            'nome_empresa' => $nomeEmpresa,
            'cnpj' => $cnpj,
            'segmento' => $segmento,
            'porte' => $porte,
            'ramo_atividade' => $ramoAtividade,
            'cidade' => $cidade,
            'uf' => $uf,
            'status' => StatusConta::Trial->value,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function iniciarTrial(int $id, int $dias): void
    {
        $dias = max(1, $dias);

        $stmt = $this->pdo->prepare(
            'UPDATE contas
             SET status_conta = :status,
                 trial_inicio = NOW(),
                 trial_fim = DATE_ADD(NOW(), INTERVAL ' . $dias . ' DAY),
                 atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['status' => StatusConta::Trial->value, 'id' => $id]);
    }

    public function cnpjExists(string $cnpj): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM contas WHERE cnpj = :cnpj LIMIT 1');
        $stmt->execute(['cnpj' => $cnpj]);

        return $stmt->fetchColumn() !== false;
    }

    private function hydrate(mixed $row): ?Conta
    {
        if (!is_array($row)) {
            return null;
        }

        return Conta::fromRow($row, (int) $row['id']);
    }
}
