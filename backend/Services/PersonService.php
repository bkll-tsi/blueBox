<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Negocio;
use App\Models\Pessoa;
use App\Models\Usuario;
use App\Repositories\NegocioRepository;
use App\Repositories\PessoaRepository;
use App\Support\History;
use App\Support\Logger;
use App\Validation\EmailValidator;
use App\Validation\Validator;
use PDO;
use Throwable;

/**
 * Casos de uso dos contatos do negócio (TASK-17).
 *
 * A pessoa pertence ao negócio, nunca ao cadastro de clientes. O contato
 * principal é único por negócio: antes de inserir um novo principal, os demais
 * são desmarcados na mesma transação. A exclusão é física e exige vínculo
 * (administrador ou autor do cadastro).
 */
final class PersonService
{
    public const MSG_NOME = 'Informe o nome do contato.';
    public const MSG_EMAIL = 'Informe um e-mail válido.';
    public const MSG_TELEFONE = 'Informe um telefone válido.';
    public const MSG_CARGO = 'Cargo muito longo.';
    public const MSG_PRINCIPAL = 'Contato principal inválido.';
    public const MSG_CRIADO = 'Contato cadastrado.';
    public const MSG_EXCLUIDO = 'Contato excluído.';
    public const MSG_NAO_ENCONTRADO = 'Contato não encontrado.';
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_VINCULO = 'Você só pode excluir contatos que cadastrou.';
    public const MSG_FALHA_CRIACAO = 'Não foi possível cadastrar o contato. Tente novamente.';
    public const MSG_FALHA_EXCLUSAO = 'Não foi possível excluir o contato. Tente novamente.';

    private PDO $pdo;

    private PessoaRepository $pessoas;

    private NegocioRepository $negocios;

    public function __construct(
        ?PDO $pdo = null,
        ?PessoaRepository $pessoas = null,
        ?NegocioRepository $negocios = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->pessoas = $pessoas ?? new PessoaRepository($this->pdo);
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
     * @return array<int, Pessoa>
     */
    public function listar(int $negocioId, int $contaId): array
    {
        return $this->pessoas->listByNegocio($negocioId, $contaId);
    }

    public function podeExcluir(Pessoa $pessoa, Usuario $usuario): bool
    {
        return $usuario->isAdmin()
            || ($pessoa->criadoPor !== null && $pessoa->criadoPor === $usuario->id);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,pessoa?:Pessoa}
     */
    public function criar(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $nome,
        mixed $email,
        mixed $telefone,
        mixed $cargo,
        mixed $principal
    ): array {
        if ($contaId <= 0 || $negocioId <= 0) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $nome = is_string($nome) ? trim($nome) : '';
        $email = is_string($email) ? trim($email) : '';
        $telefone = is_string($telefone) ? trim($telefone) : '';
        $cargo = is_string($cargo) ? trim($cargo) : '';
        $principalNormalizado = $this->normalizarPrincipal($principal);

        $errors = Validator::validate(
            ['nome' => $nome],
            ['nome' => 'required|min:2|max:120'],
            [
                'nome.required' => self::MSG_NOME,
                'nome.min' => self::MSG_NOME,
                'nome.max' => self::MSG_NOME,
            ]
        );

        $emailNormalizado = null;

        if ($email !== '') {
            if (!EmailValidator::validate($email)) {
                $errors['email'] = self::MSG_EMAIL;
            } else {
                $emailNormalizado = EmailValidator::normalize($email);
            }
        }

        $telefoneNormalizado = null;

        if ($telefone !== '') {
            $digitos = preg_replace('/\D+/', '', $telefone) ?? '';

            if (strlen($digitos) < 10 || strlen($digitos) > 11) {
                $errors['telefone'] = self::MSG_TELEFONE;
            } else {
                $telefoneNormalizado = $digitos;
            }
        }

        if ($cargo !== '' && mb_strlen($cargo, 'UTF-8') > 80) {
            $errors['cargo'] = self::MSG_CARGO;
        }

        if ($principalNormalizado === null) {
            $errors['principal'] = self::MSG_PRINCIPAL;
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $pessoa = null;

        $this->pdo->beginTransaction();

        try {
            // Trava o negócio para serializar a troca de contato principal.
            $negocio = $this->negocios->find($negocioId, $contaId, true, false);

            if ($negocio === null) {
                return $this->abortar('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
            }

            if ($principalNormalizado === true) {
                $this->pessoas->unsetPrincipal($negocioId, $contaId);
            }

            $pessoa = $this->pessoas->create(
                $contaId,
                $negocioId,
                $nome,
                $emailNormalizado,
                $telefoneNormalizado,
                $cargo === '' ? null : $cargo,
                $principalNormalizado === true,
                $ator->id
            );

            History::log(
                $negocioId,
                'pessoa',
                'Contato cadastrado: ' . $pessoa->nome,
                [
                    'pessoa_id' => $pessoa->id,
                    'nome' => $pessoa->nome,
                ]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao cadastrar contato do negócio.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_CRIACAO);
        }

        Logger::app('Contato do negócio cadastrado.', [
            'pessoa_id' => $pessoa->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
            'principal' => $pessoa->principal,
        ]);

        return [
            'ok' => true,
            'code' => 'criada',
            'message' => self::MSG_CRIADO,
            'errors' => [],
            'pessoa' => $pessoa,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function excluir(
        int $pessoaId,
        int $negocioId,
        int $contaId,
        Usuario $ator
    ): array {
        if ($pessoaId <= 0 || $negocioId <= 0 || $contaId <= 0) {
            return $this->falha('not_found', self::MSG_NAO_ENCONTRADO);
        }

        $this->pdo->beginTransaction();

        try {
            $pessoa = $this->pessoas->find($pessoaId, $negocioId, $contaId, true);

            if ($pessoa === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$this->podeExcluir($pessoa, $ator)) {
                return $this->abortar('forbidden', self::MSG_VINCULO);
            }

            if (!$this->pessoas->delete($pessoaId, $negocioId, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            History::log(
                $negocioId,
                'pessoa',
                'Contato excluído: ' . $pessoa->nome,
                [
                    'pessoa_id' => $pessoa->id,
                    'nome' => $pessoa->nome,
                ]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir contato do negócio.', [
                'pessoa_id' => $pessoaId,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_EXCLUSAO);
        }

        Logger::app('Contato do negócio excluído.', [
            'pessoa_id' => $pessoaId,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'excluida',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
        ];
    }

    private function normalizarPrincipal(mixed $valor): ?bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }

        if (is_bool($valor)) {
            return $valor;
        }

        if (is_int($valor)) {
            return $valor === 1 ? true : ($valor === 0 ? false : null);
        }

        if (is_string($valor)) {
            return match (mb_strtolower(trim($valor), 'UTF-8')) {
                '1', 'on', 'true', 'sim' => true,
                '0', 'off', 'false', 'nao', 'não' => false,
                default => null,
            };
        }

        return null;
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
