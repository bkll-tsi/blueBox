<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Enums\EtapaNegocio;
use App\Models\Negocio;
use App\Repositories\NegocioRepository;
use App\Support\History;
use App\Support\Logger;
use App\Validation\Validator;
use PDO;
use Throwable;

/**
 * Casos de uso de fechamento do negócio: ganho e perda (TASK-18).
 *
 * O service é o dono da transação. O UPDATE do negócio, o histórico e a
 * criação automática da execução acontecem no mesmo commit; qualquer falha
 * desfaz tudo. A autorização é repetida aqui (nunca apenas na interface).
 */
final class DealOutcomeService
{
    public const MSG_PERMISSAO = 'Você não tem permissão para fechar negócios.';
    public const MSG_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_JA_FECHADO = 'Este negócio já foi fechado.';
    public const MSG_ETAPA = 'Mova o negócio para Fechamento antes de marcar como ganho.';
    public const MSG_VALOR = 'Informe o valor antes de marcar como ganho.';
    public const MSG_MOTIVO = 'Informe o motivo da perda.';
    public const MSG_MUITOS_MOTIVOS = 'Selecione menos motivos.';
    public const MSG_CONCORRENTE = 'Concorrente muito longo.';
    public const MSG_GANHO = 'Negócio marcado como ganho.';
    public const MSG_PERDA = 'Negócio marcado como perdido.';

    private PDO $pdo;

    private NegocioRepository $negocios;

    private ExecutionService $execucoes;

    public function __construct(
        ?PDO $pdo = null,
        ?NegocioRepository $negocios = null,
        ?ExecutionService $execucoes = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
        $this->execucoes = $execucoes ?? new ExecutionService($this->pdo);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio,execucao_id?:int|null}
     */
    public function ganhar(int $id, int $contaId, int $atorId, bool $podeFechar): array
    {
        if (!$podeFechar) {
            return $this->falha('forbidden', self::MSG_PERMISSAO);
        }

        $negocio = null;
        $execucaoId = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($id, $contaId, true, true);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$negocio->estaAberto()) {
                return $this->abortar('terminal', self::MSG_JA_FECHADO);
            }

            if ($negocio->etapa !== EtapaNegocio::Fechamento) {
                return $this->abortar('etapa', self::MSG_ETAPA);
            }

            if ($negocio->valorCentavos === null) {
                return $this->abortar('valor', self::MSG_VALOR);
            }

            if (!$this->negocios->closeAsWon($id, $contaId, $atorId)) {
                return $this->abortar('terminal', self::MSG_JA_FECHADO);
            }

            $execucaoId = $this->execucoes->criarDoNegocio($negocio, $contaId);

            History::log(
                $id,
                'ganho',
                self::MSG_GANHO,
                [
                    'etapa' => $negocio->etapa->value,
                    'servico_id' => $negocio->servicoId,
                    'execucao_criada' => $execucaoId !== null,
                ]
            );

            $negocio = $this->negocios->find($id, $contaId, false, true);

            if ($negocio === null) {
                throw new \RuntimeException('Negócio ganho não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao marcar negócio como ganho.', [
                'negocio_id' => $id,
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível marcar o negócio como ganho. Tente novamente.');
        }

        Logger::app('Negócio marcado como ganho.', [
            'negocio_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
            'execucao_id' => $execucaoId,
        ]);

        return [
            'ok' => true,
            'code' => 'ganho',
            'message' => self::MSG_GANHO,
            'errors' => [],
            'negocio' => $negocio,
            'execucao_id' => $execucaoId,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio}
     */
    public function perder(
        int $id,
        int $contaId,
        int $atorId,
        bool $podeFechar,
        mixed $motivoPerda,
        mixed $concorrente
    ): array {
        if (!$podeFechar) {
            return $this->falha('forbidden', self::MSG_PERMISSAO);
        }

        $motivo = implode(', ', $this->normalizarMotivos($motivoPerda));
        $concorrente = $this->textOrNull($concorrente);

        $errors = Validator::validate(
            ['motivo_perda' => $motivo],
            ['motivo_perda' => 'required|min:3|max:255'],
            [
                'motivo_perda.required' => self::MSG_MOTIVO,
                'motivo_perda.min' => self::MSG_MOTIVO,
                'motivo_perda.max' => self::MSG_MUITOS_MOTIVOS,
            ]
        );

        if ($concorrente !== null && mb_strlen($concorrente, 'UTF-8') > 160) {
            $errors['concorrente'] = self::MSG_CONCORRENTE;
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $negocio = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($id, $contaId, true, true);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$negocio->estaAberto()) {
                return $this->abortar('terminal', self::MSG_JA_FECHADO);
            }

            if (!$this->negocios->closeAsLost($id, $contaId, $atorId, $motivo, $concorrente)) {
                return $this->abortar('terminal', self::MSG_JA_FECHADO);
            }

            History::log(
                $id,
                'perda',
                self::MSG_PERDA,
                [
                    'etapa' => $negocio->etapa->value,
                    'motivo_perda' => $motivo,
                ]
            );

            $negocio = $this->negocios->find($id, $contaId, false, true);

            if ($negocio === null) {
                throw new \RuntimeException('Negócio perdido não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao marcar negócio como perdido.', [
                'negocio_id' => $id,
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível marcar o negócio como perdido. Tente novamente.');
        }

        Logger::app('Negócio marcado como perdido.', [
            'negocio_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'perda',
            'message' => self::MSG_PERDA,
            'errors' => [],
            'negocio' => $negocio,
        ];
    }

    /**
     * Aceita um texto (fallback sem JS) ou a lista de checkboxes selecionados.
     *
     * @return array<int, string>
     */
    private function normalizarMotivos(mixed $valor): array
    {
        if (is_array($valor)) {
            $motivos = [];

            foreach ($valor as $item) {
                if (!is_string($item)) {
                    continue;
                }

                $texto = trim($item);

                if ($texto !== '') {
                    $motivos[] = $texto;
                }
            }

            return array_values(array_unique($motivos));
        }

        if (is_string($valor)) {
            $texto = trim($valor);

            return $texto === '' ? [] : [$texto];
        }

        return [];
    }

    private function textOrNull(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }

        $texto = trim($valor);

        return $texto === '' ? null : $texto;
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

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
