<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Cliente;
use App\Repositories\ClienteRepository;
use App\Support\Cnpj;
use App\Support\Enums;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\EmailValidator;
use App\Validation\Validator;
use PDO;
use PDOException;
use Throwable;

/**
 * Regras de caso de uso do cadastro de clientes.
 *
 * Toda operação é escopada pela conta autenticada. A exclusão é sempre lógica
 * e bloqueada quando existe negócio não excluído vinculado (RN24).
 */
final class ClientService
{
    public const MSG_NOME = 'Informe o nome do cliente.';
    public const MSG_EMAIL = 'Informe um e-mail válido.';
    public const MSG_TELEFONE = 'Informe um telefone válido.';
    public const MSG_DOCUMENTO = 'Documento inválido.';
    public const MSG_DOCUMENTO_DUPLICADO = 'Já existe um cliente com este documento.';
    public const MSG_CIDADE = 'Informe a cidade.';
    public const MSG_UF = 'UF inválida.';
    public const MSG_OBSERVACOES = 'Observações muito longas.';
    public const MSG_NAO_ENCONTRADO = 'Cliente não encontrado.';
    public const MSG_NEGOCIOS = 'Este cliente possui negócios vinculados e não pode ser excluído.';
    public const MSG_CRIADO = 'Cliente cadastrado.';
    public const MSG_ATUALIZADO = 'Cliente atualizado.';
    public const MSG_EXCLUIDO = 'Cliente excluído.';

    private PDO $pdo;

    private ClienteRepository $clientes;

    public function __construct(?PDO $pdo = null, ?ClienteRepository $clientes = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->clientes = $clientes ?? new ClienteRepository($this->pdo);
    }

    /**
     * @param array{busca?:string,nome?:string,email?:string,telefone?:string,cidade?:string} $filtros
     * @return array{clientes:array<int, Cliente>,total:int,pagina:int,total_paginas:int,por_pagina:int,filtros:array<string,string>,ordem:string,direcao:string}
     */
    public function listar(
        int $contaId,
        array $filtros = [],
        int $pagina = 1,
        string $ordem = 'nome',
        string $direcao = 'asc'
    ): array {
        $filtros = $this->normalizarFiltros($filtros);
        $ordem = in_array($ordem, ['nome', 'cidade', 'criado'], true) ? $ordem : 'nome';
        $direcao = strtolower($direcao) === 'desc' ? 'desc' : 'asc';

        $total = $this->clientes->count($contaId, $filtros);
        $totalPaginas = max(1, (int) ceil($total / ClienteRepository::POR_PAGINA));
        $pagina = max(1, min($pagina, $totalPaginas));

        $clientes = $this->clientes->list(
            $contaId,
            $filtros,
            ClienteRepository::POR_PAGINA,
            ($pagina - 1) * ClienteRepository::POR_PAGINA,
            $ordem,
            $direcao
        );

        return [
            'clientes' => $clientes,
            'total' => $total,
            'pagina' => $pagina,
            'total_paginas' => $totalPaginas,
            'por_pagina' => ClienteRepository::POR_PAGINA,
            'filtros' => $filtros,
            'ordem' => $ordem,
            'direcao' => $direcao,
        ];
    }

    public function buscar(int $id, int $contaId, bool $comNegocios = false): ?Cliente
    {
        $cliente = $this->clientes->find($id, $contaId);

        if ($cliente === null || !$comNegocios) {
            return $cliente;
        }

        return $cliente->comTotalNegocios($this->clientes->countNegocios($id, $contaId));
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,cliente?:Cliente}
     */
    public function criar(
        int $contaId,
        int $criadoPor,
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $documento,
        ?string $cidade,
        ?string $uf,
        ?string $observacoes
    ): array {
        $dados = $this->normalizar($nome, $email, $telefone, $documento, $cidade, $uf, $observacoes);
        $errors = $this->validar($dados, $contaId);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        try {
            $id = $this->clientes->create(
                $contaId,
                $dados['nome'],
                $dados['email'],
                $dados['telefone'],
                $dados['documento'],
                $dados['cidade'],
                $dados['uf'],
                $dados['observacoes'],
                $criadoPor
            );
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return $this->falha('validacao', self::MSG_DOCUMENTO_DUPLICADO, [
                    'documento' => self::MSG_DOCUMENTO_DUPLICADO,
                ]);
            }

            Logger::app('Falha ao criar cliente.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível cadastrar o cliente. Tente novamente.');
        } catch (Throwable $e) {
            Logger::app('Falha ao criar cliente.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível cadastrar o cliente. Tente novamente.');
        }

        $cliente = $this->clientes->find($id, $contaId);

        if ($cliente === null) {
            return $this->falha('erro', 'Não foi possível cadastrar o cliente. Tente novamente.');
        }

        Logger::app('Cliente cadastrado.', [
            'cliente_id' => $cliente->id,
            'conta_id' => $contaId,
            'usuario_id' => $criadoPor,
        ]);

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'cliente' => $cliente,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,cliente?:Cliente}
     */
    public function atualizar(
        int $id,
        int $contaId,
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $documento,
        ?string $cidade,
        ?string $uf,
        ?string $observacoes
    ): array {
        $cliente = $this->clientes->find($id, $contaId);

        if ($cliente === null) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        $dados = $this->normalizar($nome, $email, $telefone, $documento, $cidade, $uf, $observacoes);
        $errors = $this->validar($dados, $contaId, $id);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        try {
            $this->clientes->update(
                $id,
                $contaId,
                $dados['nome'],
                $dados['email'],
                $dados['telefone'],
                $dados['documento'],
                $dados['cidade'],
                $dados['uf'],
                $dados['observacoes']
            );
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                return $this->falha('validacao', self::MSG_DOCUMENTO_DUPLICADO, [
                    'documento' => self::MSG_DOCUMENTO_DUPLICADO,
                ]);
            }

            Logger::app('Falha ao atualizar cliente.', [
                'cliente_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar o cliente. Tente novamente.');
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar cliente.', [
                'cliente_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar o cliente. Tente novamente.');
        }

        $atualizado = $this->clientes->find($id, $contaId);

        Logger::app('Cliente atualizado.', [
            'cliente_id' => $id,
            'conta_id' => $contaId,
        ]);

        return [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_ATUALIZADO,
            'errors' => [],
            'cliente' => $atualizado ?? $cliente,
        ];
    }

    /**
     * Exclusão lógica com bloqueio por negócios vinculados.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,cliente?:Cliente,negocios?:int}
     */
    public function excluir(int $id, int $contaId, int $atorId = 0): array
    {
        $this->pdo->beginTransaction();

        try {
            $cliente = $this->clientes->find($id, $contaId, true);

            if ($cliente === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            // A contagem e o UPDATE enxergam o mesmo estado do cliente.
            $negocios = $this->clientes->countNegocios($id, $contaId);

            if ($negocios > 0) {
                return $this->abortar('negocios', self::MSG_NEGOCIOS, [], $negocios);
            }

            if (!$this->clientes->softDelete($id, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir cliente.', [
                'cliente_id' => $id,
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir o cliente. Tente novamente.');
        }

        Logger::app('Cliente excluído.', [
            'cliente_id' => $id,
            'conta_id' => $contaId,
            'usuario_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
            'cliente' => $cliente,
        ];
    }

    /**
     * @param array<string, mixed> $filtros
     * @return array{busca:string,nome:string,email:string,telefone:string,cidade:string}
     */
    private function normalizarFiltros(array $filtros): array
    {
        return [
            'busca' => mb_substr($this->textoFiltro($filtros['busca'] ?? null), 0, 160, 'UTF-8'),
            'nome' => mb_substr($this->textoFiltro($filtros['nome'] ?? null), 0, 160, 'UTF-8'),
            'email' => mb_substr($this->textoFiltro($filtros['email'] ?? null), 0, 180, 'UTF-8'),
            'telefone' => mb_substr($this->textoFiltro($filtros['telefone'] ?? null), 0, 20, 'UTF-8'),
            'cidade' => mb_substr($this->textoFiltro($filtros['cidade'] ?? null), 0, 120, 'UTF-8'),
        ];
    }

    private function textoFiltro(mixed $valor): string
    {
        return is_string($valor) ? trim($valor) : '';
    }

    /**
     * @return array{nome:string,email:?string,telefone:?string,documento:?string,cidade:?string,uf:?string,observacoes:?string}
     */
    private function normalizar(
        string $nome,
        ?string $email,
        ?string $telefone,
        ?string $documento,
        ?string $cidade,
        ?string $uf,
        ?string $observacoes
    ): array {
        $nome = Str::collapseSpaces($nome);
        $email = EmailValidator::normalize($email);
        $telefone = Str::digits($telefone);
        $documento = Str::digits($documento);
        $cidade = Str::collapseSpaces($cidade);
        $uf = strtoupper(trim((string) $uf));
        $observacoes = trim((string) $observacoes);

        return [
            'nome' => $nome,
            'email' => $email === '' ? null : $email,
            'telefone' => $telefone === '' ? null : $telefone,
            'documento' => $documento === '' ? null : $documento,
            'cidade' => $cidade === '' ? null : $cidade,
            'uf' => $uf === '' ? null : $uf,
            'observacoes' => $observacoes === '' ? null : $observacoes,
        ];
    }

    /**
     * @param array{nome:string,email:?string,telefone:?string,documento:?string,cidade:?string,uf:?string,observacoes:?string} $dados
     * @return array<string, string>
     */
    private function validar(array $dados, int $contaId, ?int $ignorarId = null): array
    {
        $errors = Validator::validate(
            ['nome' => $dados['nome']],
            ['nome' => 'required|min:2|max:160'],
            [
                'nome.required' => self::MSG_NOME,
                'nome.min' => self::MSG_NOME,
                'nome.max' => self::MSG_NOME,
            ]
        );

        if ($dados['email'] !== null) {
            $errors += Validator::validate(
                ['email' => $dados['email']],
                ['email' => 'email|max:180'],
                ['email.email' => self::MSG_EMAIL, 'email.max' => self::MSG_EMAIL]
            );
        }

        if ($dados['telefone'] !== null && !in_array(strlen($dados['telefone']), [10, 11], true)) {
            $errors['telefone'] = self::MSG_TELEFONE;
        }

        if ($dados['documento'] !== null) {
            if (!$this->documentoValido($dados['documento'])) {
                $errors['documento'] = self::MSG_DOCUMENTO;
            } elseif ($this->clientes->documentoExiste($contaId, $dados['documento'], $ignorarId)) {
                $errors['documento'] = self::MSG_DOCUMENTO_DUPLICADO;
            }
        }

        if ($dados['cidade'] !== null && mb_strlen($dados['cidade'], 'UTF-8') > 120) {
            $errors['cidade'] = self::MSG_CIDADE;
        }

        if ($dados['uf'] !== null && !Enums::isUf($dados['uf'])) {
            $errors['uf'] = self::MSG_UF;
        }

        if ($dados['observacoes'] !== null && mb_strlen($dados['observacoes'], 'UTF-8') > 2000) {
            $errors['observacoes'] = self::MSG_OBSERVACOES;
        }

        return $errors;
    }

    private function documentoValido(string $documento): bool
    {
        $documento = Str::digits($documento);

        if (strlen($documento) === 14) {
            return Cnpj::validate($documento);
        }

        return strlen($documento) === 11 && $this->cpfValido($documento);
    }

    private function cpfValido(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($posicao = 9; $posicao <= 10; $posicao++) {
            $soma = 0;

            for ($indice = 0; $indice < $posicao; $indice++) {
                $soma += (int) $cpf[$indice] * (($posicao + 1) - $indice);
            }

            $resto = $soma % 11;
            $digito = $resto < 2 ? 0 : 11 - $resto;

            if ((int) $cpf[$posicao] !== $digito) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,cliente?:Cliente,negocios?:int}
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
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,cliente?:Cliente,negocios?:int}
     */
    private function abortar(string $code, string $message, array $errors = [], int $negocios = 0): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        $result = $this->falha($code, $message, $errors);

        if ($negocios > 0) {
            $result['negocios'] = $negocios;
        }

        return $result;
    }
}
