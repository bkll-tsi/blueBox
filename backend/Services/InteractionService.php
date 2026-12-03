<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Interacao;
use App\Models\Negocio;
use App\Models\Usuario;
use App\Repositories\InteracaoRepository;
use App\Repositories\NegocioRepository;
use App\Support\History;
use App\Support\Logger;
use App\Validation\Validator;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

/**
 * Casos de uso do histórico manual de WhatsApp do negócio (TASK-16).
 *
 * O registro é somente manual: não há chat, envio de mensagem nem integração
 * com a API do WhatsApp. A interação e o evento de histórico são gravados na
 * mesma transação para que o tempo de resposta dos relatórios nunca divirja.
 * Negócios terminais continuam aceitando interações (histórico pós-venda).
 */
final class InteractionService
{
    public const MSG_RESUMO = 'Descreva a interação.';
    public const MSG_DATA = 'Informe uma data válida.';
    public const MSG_DATA_FUTURA = 'A data da interação não pode ser futura.';
    public const MSG_CRIADA = 'Interação registrada.';
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_FALHA = 'Não foi possível registrar a interação. Tente novamente.';

    private const POR_PAGINA = 30;

    private PDO $pdo;

    private InteracaoRepository $interacoes;

    private NegocioRepository $negocios;

    public function __construct(
        ?PDO $pdo = null,
        ?InteracaoRepository $interacoes = null,
        ?NegocioRepository $negocios = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->interacoes = $interacoes ?? new InteracaoRepository($this->pdo);
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
    }

    public function negocio(int $negocioId, int $contaId): ?Negocio
    {
        if ($negocioId <= 0 || $contaId <= 0) {
            return null;
        }

        return $this->negocios->find($negocioId, $contaId, false, false);
    }

    /**
     * @return array{nome:?string,telefone:?string}
     */
    public function contato(int $negocioId, int $contaId): array
    {
        if ($negocioId <= 0 || $contaId <= 0) {
            return ['nome' => null, 'telefone' => null];
        }

        return $this->interacoes->contact($negocioId, $contaId);
    }

    /**
     * @return array{itens:array<int, Interacao>,temMais:bool,pagina:int}
     */
    public function listar(int $negocioId, int $contaId, int $pagina = 1): array
    {
        $pagina = max(1, $pagina);
        $offset = ($pagina - 1) * self::POR_PAGINA;
        $itens = $this->interacoes->listByNegocio(
            $negocioId,
            $contaId,
            self::POR_PAGINA + 1,
            $offset
        );
        $temMais = count($itens) > self::POR_PAGINA;
        $itens = array_slice($itens, 0, self::POR_PAGINA);

        return [
            'itens' => $itens,
            'temMais' => $temMais,
            'pagina' => $pagina,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,interacao?:Interacao}
     */
    public function registrar(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $resumo,
        mixed $dataInteracao
    ): array {
        if ($contaId <= 0 || $negocioId <= 0) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $resumo = is_string($resumo) ? trim($resumo) : '';
        $dataInteracao = is_string($dataInteracao) ? trim($dataInteracao) : '';

        $errors = Validator::validate(
            ['resumo' => $resumo, 'data_interacao' => $dataInteracao],
            [
                'resumo' => 'required|min:3|max:2000',
                'data_interacao' => 'required|date',
            ],
            [
                'resumo.required' => self::MSG_RESUMO,
                'resumo.min' => self::MSG_RESUMO,
                'resumo.max' => self::MSG_RESUMO,
                'data_interacao.required' => self::MSG_DATA,
                'data_interacao.date' => self::MSG_DATA,
            ]
        );

        $data = $this->interpretarData($dataInteracao);

        if ($data === null) {
            $errors['data_interacao'] = self::MSG_DATA;
        } elseif ($data > $this->agora()) {
            $errors['data_interacao'] = self::MSG_DATA_FUTURA;
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $interacao = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($negocioId, $contaId, true, false);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
            }

            $interacao = $this->interacoes->create(
                $contaId,
                $negocioId,
                $resumo,
                $data->format('Y-m-d H:i:s'),
                $ator->id
            );

            History::log(
                $negocioId,
                'interacao',
                'Interação de WhatsApp registrada.',
                [
                    'interacao_id' => $interacao->id,
                    'data_interacao' => $data->format('Y-m-d H:i:s'),
                ]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao registrar interação de WhatsApp.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA);
        }

        Logger::app('Interação de WhatsApp registrada.', [
            'interacao_id' => $interacao->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'criada',
            'message' => self::MSG_CRIADA,
            'errors' => [],
            'interacao' => $interacao,
        ];
    }

    private function interpretarData(string $valor): ?DateTimeImmutable
    {
        if ($valor === '') {
            return null;
        }

        $timezone = new DateTimeZone('America/Sao_Paulo');
        $formatos = [
            'Y-m-d\TH:i:s',
            'Y-m-d\TH:i',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
        ];

        foreach ($formatos as $formato) {
            $data = DateTimeImmutable::createFromFormat($formato, $valor, $timezone);

            if ($data === false) {
                continue;
            }

            $erros = DateTimeImmutable::getLastErrors();

            if ($erros === false || ((int) $erros['warning_count'] === 0 && (int) $erros['error_count'] === 0)) {
                return $data;
            }
        }

        return null;
    }

    private function agora(): DateTimeImmutable
    {
        try {
            $stmt = $this->pdo->query('SELECT NOW()');
            $valor = $stmt === false ? false : $stmt->fetchColumn();

            if (is_string($valor) && $valor !== '') {
                return new DateTimeImmutable($valor, new DateTimeZone('America/Sao_Paulo'));
            }
        } catch (Throwable $e) {
            Logger::app('Falha ao consultar NOW() para validar interação.', [
                'erro' => $e->getMessage(),
            ]);
        }

        return new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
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
