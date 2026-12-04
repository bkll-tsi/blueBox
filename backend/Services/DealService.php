<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Enums\EtapaNegocio;
use App\Models\Enums\OrigemNegocio;
use App\Models\Negocio;
use App\Repositories\ClienteRepository;
use App\Repositories\NegocioRepository;
use App\Repositories\ServicoRepository;
use App\Support\History;
use App\Support\Logger;
use App\Support\Money;
use App\Support\Str;
use App\Validation\Validator;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Casos de uso do funil e do negócio.
 *
 * Todas as escritas rodam em transação e gravam o histórico antes do commit.
 * O colaborador nunca informa nem recebe valor: o parâmetro `$admin` controla
 * a validação e a projeção; a coluna só aparece no UPDATE administrativo.
 */
final class DealService
{
    public const MSG_TITULO = 'Informe o nome do negócio.';
    public const MSG_CLIENTE = 'Selecione um cliente válido.';
    public const MSG_RESPONSAVEL = 'Selecione um responsável válido.';
    public const MSG_SERVICO = 'Selecione um serviço válido.';
    public const MSG_ETAPA = 'Selecione uma etapa válida.';
    public const MSG_ORIGEM = 'Selecione a origem.';
    public const MSG_PREVISAO = 'Informe uma previsão de fechamento válida.';
    public const MSG_VALOR = 'Informe um valor válido.';
    public const MSG_CONDICAO = 'Condição de pagamento muito longa.';
    public const MSG_CONCORRENTE = 'Concorrente muito longo.';
    public const MSG_MESMA_ETAPA = 'Selecione uma etapa diferente.';
    public const MSG_TERMINAL = 'Negócios ganhos ou perdidos não podem ser movimentados.';
    public const MSG_TERMINAL_EDICAO = 'Negócios ganhos ou perdidos não podem ser editados ou excluídos.';
    public const MSG_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_CRIADO = 'Negócio criado.';
    public const MSG_ATUALIZADO = 'Negócio atualizado.';
    public const MSG_EXCLUIDO = 'Negócio excluído.';
    public const MSG_EDICAO_PASSADO = 'A previsão de fechamento está no passado.';

    public const LIMITE_POR_COLUNA = 100;
    public const VALOR_MAXIMO_CENTAVOS = 99999999999; // R$ 999.999.999,99

    private PDO $pdo;

    private NegocioRepository $negocios;

    private ClienteRepository $clientes;

    private ServicoRepository $servicos;

    public function __construct(
        ?PDO $pdo = null,
        ?NegocioRepository $negocios = null,
        ?ClienteRepository $clientes = null,
        ?ServicoRepository $servicos = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
        $this->clientes = $clientes ?? new ClienteRepository($this->pdo);
        $this->servicos = $servicos ?? new ServicoRepository($this->pdo);
    }

    /**
     * @param array{responsavel?:int|null,cliente?:int|null,origem?:string|null,de?:string|null,ate?:string|null,prioridades?:bool} $filtros
     * @return array{negocios:array<int, Negocio>,por_etapa:array<string, array<int, Negocio>>,total:int,totais_etapa:array<string,int>,ocultos:array<string,int>,indicadores:array{abertos:int,valor_aberto_centavos:?int,valor_ponderado_centavos:?int,atrasados:int,quentes:int,ticket_medio_centavos:?int,conversao:?float},filtros:array<string, mixed>}
     */
    public function listarFunnel(int $contaId, bool $admin, array $filtros = []): array
    {
        $filtros = $this->normalizarFiltros($filtros);
        $lista = $this->negocios->listFunnel($contaId, $admin, $filtros);

        $porEtapa = [];
        $totaisEtapa = [];
        $ocultos = [];

        foreach (EtapaNegocio::cases() as $etapa) {
            $porEtapa[$etapa->value] = [];
            $totaisEtapa[$etapa->value] = 0;
            $ocultos[$etapa->value] = 0;
        }

        $hoje = new DateTimeImmutable('today');
        $limiteSeteDias = $hoje->modify('+7 days');
        $abertos = 0;
        $atrasados = 0;
        $quentes = 0;
        $valorAberto = $admin ? 0 : null;
        $valorPonderado = $admin ? 0 : null;

        foreach ($lista as $negocio) {
            $abertos++;
            $etapa = $negocio->etapa->value;
            $totaisEtapa[$etapa]++;

            if (count($porEtapa[$etapa]) < self::LIMITE_POR_COLUNA) {
                $porEtapa[$etapa][] = $negocio;
            } else {
                $ocultos[$etapa]++;
            }

            $previsao = $negocio->previsaoFechamento;

            if ($previsao !== null && $previsao < $hoje) {
                $atrasados++;
            } elseif ($previsao !== null && $previsao <= $limiteSeteDias) {
                $quentes++;
            }

            if ($valorAberto !== null) {
                $valorAberto += $negocio->valorCentavos ?? 0;
            }

            if ($valorPonderado !== null) {
                $valorPonderado += (int) round(
                    (($negocio->valorCentavos ?? 0) * $negocio->etapa->probabilidade()) / 100
                );
            }
        }

        $ticketMedio = $valorAberto !== null && $abertos > 0
            ? intdiv($valorAberto, $abertos)
            : null;

        $conversao = null;

        if ($admin) {
            $inicioMes = (new DateTimeImmutable('first day of this month'))->setTime(0, 0, 0);
            $fimMes = $inicioMes->modify('+1 month');

            $stmtConversao = $this->pdo->prepare(
                "SELECT COALESCE(SUM(CASE WHEN status = 'ganho' THEN 1 ELSE 0 END), 0) AS ganhos,
                        COALESCE(SUM(CASE WHEN status = 'perdido' THEN 1 ELSE 0 END), 0) AS perdidos
                 FROM negocios
                 WHERE conta_id = :conta_id
                   AND status IN ('ganho', 'perdido')
                   AND excluido_em IS NULL
                   AND data_fechamento >= :inicio
                   AND data_fechamento < :fim"
            );
            $stmtConversao->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
            $stmtConversao->bindValue(':inicio', $inicioMes->format('Y-m-d H:i:s'));
            $stmtConversao->bindValue(':fim', $fimMes->format('Y-m-d H:i:s'));
            $stmtConversao->execute();
            $linhaConversao = $stmtConversao->fetch(PDO::FETCH_ASSOC);
            $ganhos = (int) ($linhaConversao['ganhos'] ?? 0);
            $perdidos = (int) ($linhaConversao['perdidos'] ?? 0);
            $baseConversao = $ganhos + $perdidos;

            if ($baseConversao > 0) {
                $conversao = round(($ganhos / $baseConversao) * 100, 1);
            }
        }

        return [
            'negocios' => $lista,
            'por_etapa' => $porEtapa,
            'total' => $abertos,
            'totais_etapa' => $totaisEtapa,
            'ocultos' => $ocultos,
            'indicadores' => [
                'abertos' => $abertos,
                'valor_aberto_centavos' => $valorAberto,
                'valor_ponderado_centavos' => $valorPonderado,
                'atrasados' => $atrasados,
                'quentes' => $quentes,
                'ticket_medio_centavos' => $ticketMedio,
                'conversao' => $conversao,
            ],
            'filtros' => $filtros,
        ];
    }

    public function buscar(int $id, int $contaId, bool $admin, bool $forUpdate = false): ?Negocio
    {
        return $this->negocios->find($id, $contaId, $forUpdate, $admin);
    }

    /**
     * Opções de filtro/formulário. Serviços usam a projeção por papel para não
     * carregar valor de referência ao colaborador.
     *
     * @return array{clientes:array<int, \App\Models\Cliente>,responsaveis:array<int, \App\Models\Usuario>,servicos:array<int, \App\Models\Servico>}
     */
    public function opcoes(int $contaId, bool $admin): array
    {
        $servicos = $admin
            ? $this->servicos->listAdmin($contaId, [], 100, 0, 'nome', 'asc')
            : $this->servicos->listColaborador($contaId, [], 100, 0, 'nome', 'asc');

        return [
            'clientes' => $this->clientes->list($contaId, [], 100, 0, 'nome', 'asc'),
            'responsaveis' => $this->negocios->responsaveisAtivos($contaId),
            'servicos' => $servicos,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio}
     */
    public function criar(
        int $contaId,
        int $atorId,
        bool $admin,
        string $titulo,
        mixed $clienteId,
        mixed $responsavelId,
        mixed $servicoId,
        mixed $etapa,
        mixed $origem,
        mixed $previsaoFechamento,
        mixed $valor,
        mixed $condicaoPagamento,
        mixed $concorrente
    ): array {
        $preparado = $this->preparar(
            $contaId,
            $admin,
            true,
            $titulo,
            $clienteId,
            $responsavelId,
            $servicoId,
            $etapa,
            $origem,
            $previsaoFechamento,
            $valor,
            $condicaoPagamento,
            $concorrente
        );

        if ($preparado['errors'] !== []) {
            return $this->falha('validacao', (string) reset($preparado['errors']), $preparado['errors']);
        }

        $dados = $preparado['dados'];
        $negocio = null;

        $this->pdo->beginTransaction();

        try {
            $id = $this->negocios->create(
                $contaId,
                $dados['titulo'],
                $dados['cliente_id'],
                $dados['responsavel_id'],
                $dados['servico_id'],
                $dados['valor_centavos'],
                $dados['etapa']->value,
                $dados['origem']->value,
                $dados['previsao_fechamento']->format('Y-m-d'),
                $dados['condicao_pagamento'],
                $dados['concorrente'],
                $atorId
            );

            $negocio = $this->negocios->find($id, $contaId, false, $admin);

            if ($negocio === null) {
                throw new \RuntimeException('Negócio criado não encontrado.');
            }

            History::log(
                $id,
                'criacao',
                'Negócio criado em ' . $dados['etapa']->label() . '.',
                ['etapa' => $dados['etapa']->value]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao criar negócio.', [
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível criar o negócio. Tente novamente.');
        }

        Logger::app('Negócio criado.', [
            'negocio_id' => $negocio->id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'negocio' => $negocio,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio,aviso?:string}
     */
    public function atualizar(
        int $id,
        int $contaId,
        int $atorId,
        bool $admin,
        bool $podeEditar,
        string $titulo,
        mixed $clienteId,
        mixed $responsavelId,
        mixed $servicoId,
        mixed $etapa,
        mixed $origem,
        mixed $previsaoFechamento,
        mixed $valor,
        mixed $condicaoPagamento,
        mixed $concorrente
    ): array {
        if (!$podeEditar) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        $atual = $this->negocios->find($id, $contaId, false, $admin);

        if ($atual === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        if (!$atual->estaAberto()) {
            return $this->falha('terminal', self::MSG_TERMINAL_EDICAO);
        }

        $preparado = $this->preparar(
            $contaId,
            $admin,
            false,
            $titulo,
            $clienteId,
            $responsavelId,
            $servicoId,
            $etapa,
            $origem,
            $previsaoFechamento,
            $valor,
            $condicaoPagamento,
            $concorrente
        );

        if ($preparado['errors'] !== []) {
            return $this->falha('validacao', (string) reset($preparado['errors']), $preparado['errors']);
        }

        $dados = $preparado['dados'];
        $negocio = null;

        $this->pdo->beginTransaction();

        try {
            $travado = $this->negocios->find($id, $contaId, true, $admin);

            if ($travado === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$travado->estaAberto()) {
                return $this->abortar('terminal', self::MSG_TERMINAL_EDICAO);
            }

            $this->negocios->update(
                $id,
                $contaId,
                $dados['titulo'],
                $dados['cliente_id'],
                $dados['responsavel_id'],
                $dados['servico_id'],
                $dados['etapa']->value,
                $dados['origem']->value,
                $dados['previsao_fechamento']->format('Y-m-d'),
                $dados['condicao_pagamento'],
                $dados['concorrente'],
                $admin,
                $dados['valor_centavos']
            );

            $campos = $this->camposAlterados($travado, $dados);

            History::log(
                $id,
                'edicao',
                'Negócio atualizado.',
                ['campos' => $campos]
            );

            // Se a edição também mudou a etapa, registra o evento específico
            // para que "dias na etapa" reinicie corretamente.
            if ($travado->etapa !== $dados['etapa']) {
                History::log(
                    $id,
                    'etapa',
                    'Etapa alterada de ' . $travado->etapa->label() . ' para ' . $dados['etapa']->label() . '.',
                    ['de' => $travado->etapa->value, 'para' => $dados['etapa']->value]
                );
            }

            $negocio = $this->negocios->find($id, $contaId, false, $admin);

            if ($negocio === null) {
                throw new \RuntimeException('Negócio atualizado não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao atualizar negócio.', [
                'negocio_id' => $id,
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar o negócio. Tente novamente.');
        }

        Logger::app('Negócio atualizado.', [
            'negocio_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        $resultado = [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_ATUALIZADO,
            'errors' => [],
            'negocio' => $negocio,
        ];

        if ($preparado['aviso'] !== null) {
            $resultado['aviso'] = $preparado['aviso'];
        }

        return $resultado;
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio}
     */
    public function excluir(
        int $id,
        int $contaId,
        int $atorId,
        bool $podeExcluir
    ): array {
        if (!$podeExcluir) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        $negocio = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($id, $contaId, true, false);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$negocio->estaAberto()) {
                return $this->abortar('terminal', self::MSG_TERMINAL_EDICAO);
            }

            if (!$this->negocios->softDelete($id, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir negócio.', [
                'negocio_id' => $id,
                'conta_id' => $contaId,
                'usuario_id' => $atorId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir o negócio. Tente novamente.');
        }

        Logger::app('Negócio excluído (exclusão lógica).', [
            'negocio_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
            'negocio' => $negocio,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio,dias_etapa?:int}
     */
    public function moverEtapa(int $id, int $contaId, mixed $etapa): array
    {
        $destino = EtapaNegocio::tryFrom(is_string($etapa) ? trim($etapa) : '');

        if ($destino === null) {
            return $this->falha('validacao', self::MSG_ETAPA, ['etapa' => self::MSG_ETAPA]);
        }

        $negocio = null;

        $this->pdo->beginTransaction();

        try {
            $negocio = $this->negocios->find($id, $contaId, true, false);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$negocio->estaAberto()) {
                return $this->abortar('terminal', self::MSG_TERMINAL);
            }

            if ($negocio->etapa === $destino) {
                return $this->abortar(
                    'validacao',
                    self::MSG_MESMA_ETAPA,
                    ['etapa' => self::MSG_MESMA_ETAPA]
                );
            }

            $origem = $negocio->etapa;

            if (!$this->negocios->moveStage($id, $contaId, $destino->value)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            History::log(
                $id,
                'etapa',
                'Etapa alterada de ' . $origem->label() . ' para ' . $destino->label() . '.',
                ['de' => $origem->value, 'para' => $destino->value]
            );

            $negocio = $this->negocios->find($id, $contaId, false, false);

            if ($negocio === null) {
                throw new \RuntimeException('Negócio movido não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao mover negócio de etapa.', [
                'negocio_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível mover o negócio. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => 'movido',
            'message' => 'Negócio movido para ' . $destino->label() . '.',
            'errors' => [],
            'negocio' => $negocio,
            'dias_etapa' => $negocio->diasEtapa,
        ];
    }

    /**
     * @param array{responsavel?:mixed,cliente?:mixed,origem?:mixed,de?:mixed,ate?:mixed,prioridades?:mixed} $filtros
     * @return array{responsavel:?int,cliente:?int,origem:?string,de:?string,ate:?string,prioridades:bool}
     */
    private function normalizarFiltros(array $filtros): array
    {
        $responsavel = $this->intValue($filtros['responsavel'] ?? null);
        $cliente = $this->intValue($filtros['cliente'] ?? null);

        $origem = OrigemNegocio::normalizar($filtros['origem'] ?? null);

        $de = $this->parseDate($filtros['de'] ?? null);
        $ate = $this->parseDate($filtros['ate'] ?? null);

        return [
            'responsavel' => $responsavel > 0 ? $responsavel : null,
            'cliente' => $cliente > 0 ? $cliente : null,
            'origem' => $origem?->value,
            'de' => $de?->format('Y-m-d'),
            'ate' => $ate?->format('Y-m-d'),
            'prioridades' => $this->boolValue($filtros['prioridades'] ?? false),
        ];
    }

    /**
     * @return array{dados:array<string, mixed>,errors:array<string,string>,aviso:?string}
     */
    private function preparar(
        int $contaId,
        bool $admin,
        bool $criacao,
        string $titulo,
        mixed $clienteId,
        mixed $responsavelId,
        mixed $servicoId,
        mixed $etapa,
        mixed $origem,
        mixed $previsaoFechamento,
        mixed $valor,
        mixed $condicaoPagamento,
        mixed $concorrente
    ): array {
        $titulo = Str::collapseSpaces($titulo);
        $errors = Validator::validate(
            ['titulo' => $titulo],
            ['titulo' => 'required|min:3|max:160'],
            [
                'titulo.required' => self::MSG_TITULO,
                'titulo.min' => self::MSG_TITULO,
                'titulo.max' => self::MSG_TITULO,
            ]
        );

        $cliente = $this->intValue($clienteId);
        if ($cliente <= 0 || !$this->negocios->clientePertenceConta($cliente, $contaId)) {
            $errors['cliente_id'] = self::MSG_CLIENTE;
        }

        $responsavel = $this->intValue($responsavelId);
        if ($responsavel <= 0 || !$this->negocios->responsavelAtivo($responsavel, $contaId)) {
            $errors['responsavel_id'] = self::MSG_RESPONSAVEL;
        }

        $servico = null;
        if ($servicoId !== null && $servicoId !== '' && $servicoId !== '0' && $servicoId !== 0) {
            $servico = $this->intValue($servicoId);

            if ($servico <= 0 || !$this->negocios->servicoAtivo($servico, $contaId)) {
                $errors['servico_id'] = self::MSG_SERVICO;
                $servico = null;
            }
        }

        $etapaNormalizada = EtapaNegocio::tryFrom(is_string($etapa) ? trim($etapa) : '');
        if ($etapaNormalizada === null) {
            $errors['etapa'] = self::MSG_ETAPA;
        }

        $origemNormalizada = OrigemNegocio::normalizar($origem);
        if ($origemNormalizada === null) {
            $errors['origem'] = self::MSG_ORIGEM;
        }

        $previsao = $this->parseDate($previsaoFechamento);
        $aviso = null;
        $hoje = new DateTimeImmutable('today');

        if ($previsao === null) {
            $errors['previsao_fechamento'] = self::MSG_PREVISAO;
        } elseif ($criacao && $previsao < $hoje) {
            $errors['previsao_fechamento'] = self::MSG_PREVISAO;
        } elseif ($previsao > $hoje->modify('+5 years')) {
            $errors['previsao_fechamento'] = self::MSG_PREVISAO;
        } elseif (!$criacao && $previsao < $hoje) {
            $aviso = self::MSG_EDICAO_PASSADO;
        }

        $valorCentavos = null;
        if ($admin) {
            $valorTexto = is_string($valor) ? trim($valor) : $valor;

            if ($valorTexto !== null && $valorTexto !== '') {
                $valorCentavos = Money::toCents($valorTexto);

                if ($valorCentavos === null
                    || $valorCentavos < 1
                    || $valorCentavos > self::VALOR_MAXIMO_CENTAVOS) {
                    $errors['valor'] = self::MSG_VALOR;
                    $valorCentavos = null;
                }
            }
        }

        $condicaoPagamento = $this->textOrNull($condicaoPagamento);
        if ($condicaoPagamento !== null && mb_strlen($condicaoPagamento, 'UTF-8') > 160) {
            $errors['condicao_pagamento'] = self::MSG_CONDICAO;
        }

        $concorrente = $this->textOrNull($concorrente);
        if ($concorrente !== null && mb_strlen($concorrente, 'UTF-8') > 160) {
            $errors['concorrente'] = self::MSG_CONCORRENTE;
        }

        return [
            'dados' => [
                'titulo' => $titulo,
                'cliente_id' => $cliente,
                'responsavel_id' => $responsavel,
                'servico_id' => $servico,
                'etapa' => $etapaNormalizada ?? EtapaNegocio::Prospeccao,
                'origem' => $origemNormalizada ?? OrigemNegocio::Outro,
                'previsao_fechamento' => $previsao ?? $hoje,
                'valor_centavos' => $valorCentavos,
                'condicao_pagamento' => $condicaoPagamento,
                'concorrente' => $concorrente,
            ],
            'errors' => $errors,
            'aviso' => $aviso,
        ];
    }

    /**
     * Compara somente campos operacionais. O valor nunca entra no histórico.
     *
     * @param array<string, mixed> $dados
     * @return array<int, string>
     */
    private function camposAlterados(Negocio $atual, array $dados): array
    {
        $comparacoes = [
            'titulo' => [$atual->titulo, $dados['titulo']],
            'cliente_id' => [$atual->clienteId, $dados['cliente_id']],
            'responsavel_id' => [$atual->responsavelId, $dados['responsavel_id']],
            'servico_id' => [$atual->servicoId, $dados['servico_id']],
            'etapa' => [$atual->etapa->value, $dados['etapa']->value],
            'origem' => [$atual->origem->value, $dados['origem']->value],
            'previsao_fechamento' => [
                $atual->previsaoFechamento?->format('Y-m-d'),
                $dados['previsao_fechamento']->format('Y-m-d'),
            ],
            'condicao_pagamento' => [$atual->condicaoPagamento, $dados['condicao_pagamento']],
            'concorrente' => [$atual->concorrente, $dados['concorrente']],
        ];

        $alterados = [];
        foreach ($comparacoes as $campo => [$antes, $depois]) {
            if ((string) ($antes ?? '') !== (string) ($depois ?? '')) {
                $alterados[] = $campo;
            }
        }

        // A mudança financeira não é registrada em detalhe (RN19/segurança).
        return $alterados;
    }

    private function parseDate(mixed $valor): ?DateTimeImmutable
    {
        if ($valor instanceof DateTimeImmutable) {
            return $valor->setTime(0, 0, 0);
        }

        if (!is_string($valor)) {
            return null;
        }

        $texto = trim($valor);
        if ($texto === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $formato) {
            $data = DateTimeImmutable::createFromFormat('!' . $formato, $texto);

            if ($data instanceof DateTimeImmutable && $data->format($formato) === $texto) {
                return $data->setTime(0, 0, 0);
            }
        }

        return null;
    }

    private function intValue(mixed $valor): int
    {
        if (is_int($valor)) {
            return $valor;
        }

        if (is_string($valor) && preg_match('/^\d+$/', trim($valor)) === 1) {
            return (int) trim($valor);
        }

        return 0;
    }

    private function boolValue(mixed $valor): bool
    {
        if (is_bool($valor)) {
            return $valor;
        }

        if (is_string($valor)) {
            return in_array(mb_strtolower(trim($valor), 'UTF-8'), ['1', 'true', 'on', 'sim'], true);
        }

        return (int) $valor === 1;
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
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio}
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
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,negocio?:Negocio}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
