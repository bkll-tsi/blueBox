<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\MotivoPerda;
use App\Repositories\MotivoPerdaRepository;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\Validator;
use PDO;
use Throwable;

/**
 * Motivos de perda: padrões do sistema + motivos personalizados da conta.
 *
 * Os padrões existem apenas no código e não podem ser excluídos. Apenas os
 * motivos criados pelo usuário são persistidos e podem ser removidos.
 */
final class LossReasonService
{
    /** @var array<int, string> */
    public const PADROES = [
        'Preço',
        'Prazo',
        'Concorrente',
        'Cliente sumiu',
        'Fora do escopo',
    ];

    public const MSG_PERMISSAO = DealOutcomeService::MSG_PERMISSAO;
    public const MSG_TITULO = 'Informe o nome do motivo.';
    public const MSG_DUPLICADO = 'Já existe um motivo com esse nome.';
    public const MSG_NAO_ENCONTRADO = 'Motivo não encontrado.';
    public const MSG_CRIADO = 'Motivo adicionado.';
    public const MSG_EXCLUIDO = 'Motivo excluído.';
    public const MSG_EXCLUIDOS = 'Motivos excluídos.';
    public const NOME_MAXIMO = 40;

    private PDO $pdo;

    private MotivoPerdaRepository $motivos;

    public function __construct(?PDO $pdo = null, ?MotivoPerdaRepository $motivos = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->motivos = $motivos ?? new MotivoPerdaRepository($this->pdo);
    }

    /**
     * @return array<int, MotivoPerda>
     */
    public function listar(int $contaId): array
    {
        $lista = [];

        foreach (self::PADROES as $nome) {
            $lista[] = MotivoPerda::padrao($nome, $contaId);
        }

        foreach ($this->motivos->list($contaId) as $motivo) {
            $lista[] = $motivo;
        }

        return $lista;
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,motivo?:MotivoPerda}
     */
    public function criar(int $contaId, int $atorId, bool $podeFechar, mixed $titulo): array
    {
        if (!$podeFechar) {
            return $this->falha('forbidden', self::MSG_PERMISSAO);
        }

        $nome = Str::collapseSpaces(is_string($titulo) ? $titulo : '');

        $errors = Validator::validate(
            ['titulo' => $nome],
            ['titulo' => 'required|min:3|max:' . self::NOME_MAXIMO],
            [
                'titulo.required' => self::MSG_TITULO,
                'titulo.min' => self::MSG_TITULO,
                'titulo.max' => self::MSG_TITULO,
            ]
        );

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        if ($this->ehPadrao($nome) || $this->motivos->existsByNome($contaId, $nome)) {
            return $this->falha('validacao', self::MSG_DUPLICADO, ['titulo' => self::MSG_DUPLICADO]);
        }

        try {
            $id = $this->motivos->create($contaId, $nome, $atorId);
            $motivo = $this->motivos->find($id, $contaId);

            if ($motivo === null) {
                throw new \RuntimeException('Motivo criado não encontrado.');
            }
        } catch (Throwable $e) {
            Logger::app('Falha ao criar motivo de perda.', [
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível adicionar o motivo. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'motivo' => $motivo,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function excluir(int $id, int $contaId, bool $podeFechar): array
    {
        if (!$podeFechar) {
            return $this->falha('forbidden', self::MSG_PERMISSAO);
        }

        $motivo = $this->motivos->find($id, $contaId);

        if ($motivo === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        try {
            if (!$this->motivos->delete($id, $contaId)) {
                return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
            }
        } catch (Throwable $e) {
            Logger::app('Falha ao excluir motivo de perda.', [
                'conta_id' => $contaId,
                'motivo_id' => $id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir o motivo. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
        ];
    }

    /**
     * @param array<int, mixed> $ids
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,ids?:array<int, int>}
     */
    public function excluirVarios(array $ids, int $contaId, bool $podeFechar): array
    {
        if (!$podeFechar) {
            return $this->falha('forbidden', self::MSG_PERMISSAO);
        }

        try {
            $excluidos = $this->motivos->deleteMany($ids, $contaId);
        } catch (Throwable $e) {
            Logger::app('Falha ao excluir motivos de perda em lote.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir os motivos. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => 'excluidos',
            'message' => self::MSG_EXCLUIDOS,
            'errors' => [],
            'ids' => $excluidos,
        ];
    }

    private function ehPadrao(string $nome): bool
    {
        $alvo = mb_strtolower(trim($nome), 'UTF-8');

        foreach (self::PADROES as $padrao) {
            if (mb_strtolower($padrao, 'UTF-8') === $alvo) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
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
}
