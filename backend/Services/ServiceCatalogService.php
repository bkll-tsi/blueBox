<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Servico;
use App\Repositories\ServicoRepository;
use App\Support\Logger;
use App\Support\Money;
use App\Support\Str;
use App\Validation\Validator;
use PDO;
use Throwable;

/**
 * Regras de caso de uso do catálogo de serviços.
 *
 * Toda operação é escopada pela conta autenticada. A exclusão é sempre lógica,
 * preservando negócios e execuções que apontam para o serviço.
 */
final class ServiceCatalogService
{
    public const MSG_NOME = 'Informe o nome do serviço.';
    public const MSG_DESCRICAO = 'Descrição muito longa.';
    public const MSG_VALOR = 'Informe um valor de referência válido.';
    public const MSG_STATUS = 'Status inválido.';
    public const MSG_NAO_ENCONTRADO = 'Serviço não encontrado.';
    public const MSG_CRIADO = 'Serviço cadastrado.';
    public const MSG_ATUALIZADO = 'Serviço atualizado.';
    public const MSG_EXCLUIDO = 'Serviço desativado/excluído; históricos preservados.';

    private PDO $pdo;

    private ServicoRepository $servicos;

    public function __construct(?PDO $pdo = null, ?ServicoRepository $servicos = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->servicos = $servicos ?? new ServicoRepository($this->pdo);
    }

    /**
     * @param array{busca?:string,status?:string} $filtros
     * @return array{servicos:array<int, Servico>,total:int,pagina:int,total_paginas:int,por_pagina:int,filtros:array{busca:string,status:string},ordem:string,direcao:string}
     */
    public function listar(
        int $contaId,
        bool $admin,
        array $filtros = [],
        int $pagina = 1,
        string $ordem = 'nome',
        string $direcao = 'asc'
    ): array {
        $filtros = $this->normalizarFiltros($filtros);
        $ordem = in_array($ordem, ['nome', 'criado'], true) ? $ordem : 'nome';
        $direcao = strtolower($direcao) === 'desc' ? 'desc' : 'asc';

        $total = $this->servicos->count($contaId, $filtros);
        $totalPaginas = max(1, (int) ceil($total / ServicoRepository::POR_PAGINA));
        $pagina = max(1, min($pagina, $totalPaginas));

        $lista = $admin
            ? $this->servicos->listAdmin(
                $contaId,
                $filtros,
                ServicoRepository::POR_PAGINA,
                ($pagina - 1) * ServicoRepository::POR_PAGINA,
                $ordem,
                $direcao
            )
            : $this->servicos->listColaborador(
                $contaId,
                $filtros,
                ServicoRepository::POR_PAGINA,
                ($pagina - 1) * ServicoRepository::POR_PAGINA,
                $ordem,
                $direcao
            );

        return [
            'servicos' => $lista,
            'total' => $total,
            'pagina' => $pagina,
            'total_paginas' => $totalPaginas,
            'por_pagina' => ServicoRepository::POR_PAGINA,
            'filtros' => $filtros,
            'ordem' => $ordem,
            'direcao' => $direcao,
        ];
    }

    public function buscar(int $id, int $contaId): ?Servico
    {
        return $this->servicos->find($id, $contaId);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,servico?:Servico}
     */
    public function criar(
        int $contaId,
        int $atorId,
        string $nome,
        ?string $descricao,
        mixed $valorReferencia,
        mixed $ativo
    ): array {
        $preparado = $this->preparar($nome, $descricao, $valorReferencia, $ativo, true);
        $errors = $preparado['errors'];

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $dados = $preparado['dados'];

        try {
            $id = $this->servicos->create(
                $contaId,
                $dados['nome'],
                $dados['descricao'],
                $dados['valor_centavos'],
                $dados['ativo']
            );
        } catch (Throwable $e) {
            Logger::app('Falha ao criar serviço.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível cadastrar o serviço. Tente novamente.');
        }

        $servico = $this->servicos->find($id, $contaId);

        if ($servico === null) {
            return $this->falha('erro', 'Não foi possível cadastrar o serviço. Tente novamente.');
        }

        Logger::app('Serviço cadastrado.', [
            'servico_id' => $servico->id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'servico' => $servico,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,servico?:Servico}
     */
    public function atualizar(
        int $id,
        int $contaId,
        int $atorId,
        string $nome,
        ?string $descricao,
        mixed $valorReferencia,
        mixed $ativo
    ): array {
        $servico = $this->servicos->find($id, $contaId);

        if ($servico === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        $preparado = $this->preparar(
            $nome,
            $descricao,
            $valorReferencia,
            $ativo,
            $servico->ativo
        );
        $errors = $preparado['errors'];

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $dados = $preparado['dados'];

        try {
            $this->servicos->update(
                $id,
                $contaId,
                $dados['nome'],
                $dados['descricao'],
                $dados['valor_centavos'],
                $dados['ativo']
            );
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar serviço.', [
                'servico_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar o serviço. Tente novamente.');
        }

        $atualizado = $this->servicos->find($id, $contaId) ?? $servico;

        Logger::app('Serviço atualizado.', [
            'servico_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_ATUALIZADO,
            'errors' => [],
            'servico' => $atualizado,
        ];
    }

    /**
     * Exclusão lógica: o registro sai das listas, mas negócios e execuções
     * vinculados continuam apontando para ele no histórico.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,servico?:Servico}
     */
    public function excluir(int $id, int $contaId, int $atorId = 0): array
    {
        $this->pdo->beginTransaction();

        try {
            $servico = $this->servicos->find($id, $contaId, true);

            if ($servico === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$this->servicos->softDelete($id, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir serviço.', [
                'servico_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir o serviço. Tente novamente.');
        }

        Logger::app('Serviço excluído (exclusão lógica).', [
            'servico_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
            'servico' => $servico,
        ];
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array{busca:string,status:string}
     */
    private function normalizarFiltros(array $filtros): array
    {
        $busca = is_string($filtros['busca'] ?? null) ? trim($filtros['busca']) : '';
        $status = is_string($filtros['status'] ?? null) ? strtolower(trim($filtros['status'])) : 'todos';

        if (!in_array($status, ['todos', 'ativos', 'inativos'], true)) {
            $status = 'todos';
        }

        return [
            'busca' => mb_substr($busca, 0, 120, 'UTF-8'),
            'status' => $status,
        ];
    }

    /**
     * @return array{dados:array{nome:string,descricao:?string,valor_centavos:?int,ativo:bool},errors:array<string,string>}
     */
    private function preparar(
        string $nome,
        ?string $descricao,
        mixed $valorReferencia,
        mixed $ativo,
        bool $ativoPadrao
    ): array {
        $nome = Str::collapseSpaces($nome);
        $descricao = trim((string) $descricao);

        $errors = Validator::validate(
            ['nome' => $nome],
            ['nome' => 'required|min:2|max:120'],
            [
                'nome.required' => self::MSG_NOME,
                'nome.min' => self::MSG_NOME,
                'nome.max' => self::MSG_NOME,
            ]
        );

        if ($descricao !== '' && mb_strlen($descricao, 'UTF-8') > 2000) {
            $errors['descricao'] = self::MSG_DESCRICAO;
        }

        $valorCentavos = null;
        $valorBruto = is_string($valorReferencia) ? trim($valorReferencia) : $valorReferencia;

        if ($valorBruto !== null && $valorBruto !== '') {
            $valorCentavos = Money::toCents($valorBruto);

            if ($valorCentavos === null || $valorCentavos < 0) {
                $errors['valor_referencia'] = self::MSG_VALOR;
                $valorCentavos = null;
            }
        }

        [$ativoNormalizado, $ativoInvalido] = $this->normalizarAtivo($ativo, $ativoPadrao);

        if ($ativoInvalido) {
            $errors['ativo'] = self::MSG_STATUS;
        }

        return [
            'dados' => [
                'nome' => $nome,
                'descricao' => $descricao === '' ? null : $descricao,
                'valor_centavos' => $valorCentavos,
                'ativo' => $ativoNormalizado ?? $ativoPadrao,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return array{0:?bool,1:bool}
     */
    private function normalizarAtivo(mixed $valor, bool $padrao): array
    {
        if ($valor === null || $valor === '') {
            return [$padrao, false];
        }

        if (is_bool($valor)) {
            return [$valor, false];
        }

        if (!is_scalar($valor)) {
            return [null, true];
        }

        $texto = strtolower(trim((string) $valor));

        if (in_array($texto, ['1', 'true', 'on', 'sim'], true)) {
            return [true, false];
        }

        if (in_array($texto, ['0', 'false', 'off', 'nao', 'não'], true)) {
            return [false, false];
        }

        return [null, true];
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,servico?:Servico}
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
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,servico?:Servico}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
