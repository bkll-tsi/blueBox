<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Mail\MailService;
use App\Models\Enums\Papel;
use App\Models\Enums\StatusUsuario;
use App\Models\Usuario;
use App\Repositories\ContaRepository;
use App\Repositories\UsuarioRepository;
use App\Support\Cnpj;
use App\Support\Enums;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\CnpjValidator;
use App\Validation\EmailValidator;
use App\Validation\PasswordValidator;
use PDO;
use PDOException;
use Throwable;

/**
 * Regras das três etapas do cadastro.
 */
final class SignupService
{
    private PDO $pdo;
    private EmailConfirmationService $confirmation;
    private MailService $mail;
    private UsuarioRepository $usuarios;
    private ContaRepository $contas;

    public function __construct(
        ?PDO $pdo = null,
        ?EmailConfirmationService $confirmation = null,
        ?MailService $mail = null,
        ?UsuarioRepository $usuarios = null,
        ?ContaRepository $contas = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->mail = $mail ?? new MailService();
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
        $this->contas = $contas ?? new ContaRepository($this->pdo);
        $this->confirmation = $confirmation ?? new EmailConfirmationService($this->pdo, $this->mail, $this->usuarios);
    }

    /**
     * Normaliza os dados da etapa 1. A senha em claro não é devolvida.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function normalizeStep1(array $input): array
    {
        return [
            'nome' => Str::collapseSpaces((string) ($input['nome'] ?? '')),
            'sobrenome' => Str::collapseSpaces((string) ($input['sobrenome'] ?? '')),
            'email' => EmailValidator::normalize((string) ($input['email'] ?? '')),
            'whatsapp' => Str::digits((string) ($input['whatsapp'] ?? '')),
            'termos' => isset($input['termos']) && in_array($input['termos'], ['1', 'on', 'true', 'yes', true, 1], true),
        ];
    }

    /**
     * Valida a etapa 1 já normalizada e recebe a senha em claro separadamente.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function validateStep1(array $data, string $senha, string $senhaConfirmacao): array
    {
        $errors = [];

        if (!$this->isValidName((string) ($data['nome'] ?? ''))) {
            $errors['nome'] = 'Informe um nome válido.';
        }

        if (!$this->isValidName((string) ($data['sobrenome'] ?? ''))) {
            $errors['sobrenome'] = 'Informe um nome válido.';
        }

        if (!EmailValidator::validate((string) ($data['email'] ?? ''))) {
            $errors['email'] = 'Informe um e-mail válido.';
        } elseif ($this->emailExists((string) $data['email'])) {
            $errors['email'] = 'Este e-mail já está em uso.';
        }

        $whatsapp = (string) ($data['whatsapp'] ?? '');
        if (!preg_match('/^\d{10,11}$/', $whatsapp)) {
            $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD.';
        }

        if (!PasswordValidator::validate(
            $senha,
            (string) ($data['email'] ?? ''),
            (string) ($data['nome'] ?? ''),
            (string) ($data['sobrenome'] ?? '')
        )) {
            $errors['senha'] = 'A senha não atende à política mínima.';
        }

        if ($senha !== $senhaConfirmacao) {
            $errors['senha_confirmacao'] = 'As senhas não conferem.';
        }

        if (($data['termos'] ?? false) !== true) {
            $errors['termos'] = 'É necessário aceitar os termos.';
        }

        return $errors;
    }

    /**
     * Prepara a etapa 1 para a sessão: guarda apenas o hash da senha.
     *
     * @param array<string, mixed> $input
     * @return array{ok:bool,errors:array<string,string>,data:array<string,mixed>}
     */
    public function prepareStep1(array $input): array
    {
        $senha = (string) ($input['senha'] ?? '');
        $confirmacao = (string) ($input['senha_confirmacao'] ?? '');
        $data = $this->normalizeStep1($input);
        $errors = $this->validateStep1($data, $senha, $confirmacao);

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'data' => $data];
        }

        $data['senha_hash'] = $this->hashPassword($senha);

        return ['ok' => true, 'errors' => [], 'data' => $data];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function normalizeStep2(array $input): array
    {
        return [
            'nome_empresa' => Str::collapseSpaces((string) ($input['nome_empresa'] ?? '')),
            'cnpj' => Cnpj::onlyDigits((string) ($input['cnpj'] ?? '')),
            'segmento' => Str::collapseSpaces((string) ($input['segmento'] ?? '')),
            'porte' => strtoupper(trim((string) ($input['porte'] ?? ''))),
            'ramo_atividade' => mb_strtolower(trim((string) ($input['ramo_atividade'] ?? '')), 'UTF-8'),
            'cidade' => Str::collapseSpaces((string) ($input['cidade'] ?? '')),
            'uf' => strtoupper(trim((string) ($input['uf'] ?? ''))),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function validateStep2(array $data): array
    {
        $errors = [];

        $nomeEmpresa = (string) ($data['nome_empresa'] ?? '');
        if (mb_strlen($nomeEmpresa, 'UTF-8') < 2 || mb_strlen($nomeEmpresa, 'UTF-8') > 160) {
            $errors['nome_empresa'] = 'Informe o nome da empresa.';
        }

        $cnpj = (string) ($data['cnpj'] ?? '');
        if (!CnpjValidator::validate($cnpj)) {
            $errors['cnpj'] = 'CNPJ inválido.';
        } elseif ($this->cnpjExists($cnpj)) {
            $errors['cnpj'] = 'Este CNPJ já está cadastrado.';
        }

        $segmento = (string) ($data['segmento'] ?? '');
        if (mb_strlen($segmento, 'UTF-8') < 2 || mb_strlen($segmento, 'UTF-8') > 80) {
            $errors['segmento'] = 'Informe o segmento.';
        }

        if (!in_array((string) ($data['porte'] ?? ''), Enums::portes(), true)) {
            $errors['porte'] = 'Selecione um porte válido.';
        }

        if (!in_array((string) ($data['ramo_atividade'] ?? ''), Enums::ramos(), true)) {
            $errors['ramo_atividade'] = 'Selecione o ramo de atividade.';
        }

        $cidade = (string) ($data['cidade'] ?? '');
        if (mb_strlen($cidade, 'UTF-8') < 2 || mb_strlen($cidade, 'UTF-8') > 120) {
            $errors['cidade'] = 'Informe a cidade.';
        }

        if (!Enums::isUf((string) ($data['uf'] ?? ''))) {
            $errors['uf'] = 'Selecione a UF.';
        }

        return $errors;
    }

    /**
     * Cria conta + administrador pendente + código, em uma única transação.
     * O trial só é iniciado na confirmação do e-mail.
     *
     * @param array<string, mixed> $step1
     * @param array<string, mixed> $step2
     * @return array{ok:bool,errors:array<string,string>,conta_id?:int,usuario_id?:int,codigo?:string,email_sent?:bool}
     */
    public function createAccount(array $step1, array $step2, string $ip = '0.0.0.0'): array
    {
        $data = $this->normalizeStep2($step2);
        $errors = $this->validateStep2($data);

        if (!isset($step1['senha_hash']) || !is_string($step1['senha_hash']) || $step1['senha_hash'] === '') {
            $errors['geral'] = 'Sua sessão de cadastro expirou. Preencha os dados do responsável novamente.';
        }

        if (!EmailValidator::validate((string) ($step1['email'] ?? ''))) {
            $errors['email'] = 'Informe um e-mail válido.';
        } elseif ($this->emailExists((string) $step1['email'])) {
            $errors['email'] = 'Este e-mail já está em uso.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $codigo = '';
        $emailSent = false;

        try {
            $result = $this->transaction(function () use ($step1, $data, $ip, &$codigo): array {
                $contaId = $this->contas->create(
                    nomeEmpresa: $data['nome_empresa'],
                    cnpj: $data['cnpj'],
                    segmento: $data['segmento'],
                    porte: $data['porte'],
                    ramoAtividade: $data['ramo_atividade'],
                    cidade: $data['cidade'],
                    uf: $data['uf'],
                );

                $usuarioId = $this->usuarios->create(
                    contaId: $contaId,
                    nome: (string) $step1['nome'],
                    sobrenome: (string) $step1['sobrenome'],
                    email: (string) $step1['email'],
                    whatsapp: (string) $step1['whatsapp'],
                    senhaHash: (string) $step1['senha_hash'],
                    papel: Papel::Administrador,
                    status: StatusUsuario::Pendente,
                    emailConfirmado: false,
                );

                $codigo = $this->confirmation->gerar($usuarioId, $ip);

                return ['conta_id' => $contaId, 'usuario_id' => $usuarioId];
            });
        } catch (PDOException $e) {
            $errors = $this->mapDuplicateError($e);
            if ($errors !== []) {
                return ['ok' => false, 'errors' => $errors];
            }

            Logger::app('Falha ao criar conta no cadastro.', ['erro' => $e->getMessage()]);
            return ['ok' => false, 'errors' => ['geral' => 'Não foi possível concluir o cadastro. Tente novamente.']];
        } catch (Throwable $e) {
            Logger::app('Erro inesperado no cadastro.', ['erro' => $e->getMessage()]);
            return ['ok' => false, 'errors' => ['geral' => 'Não foi possível concluir o cadastro. Tente novamente.']];
        }

        // O envio acontece fora da transação: falha de e-mail não desfaz o cadastro.
        $emailSent = $this->mail->send(
            (string) $step1['email'],
            'Confirme seu e-mail — Blue Box',
            'confirmacao-email',
            [
                'nome' => (string) $step1['nome'],
                'codigo' => $codigo,
                'expira_minutos' => (int) config('app.email_code_minutes', 30),
            ]
        );

        if (!$emailSent) {
            Logger::app('Cadastro criado, mas o e-mail de confirmação falhou.', ['usuario_id' => $result['usuario_id']]);
        }

        return [
            'ok' => true,
            'errors' => [],
            'conta_id' => $result['conta_id'],
            'usuario_id' => $result['usuario_id'],
            'codigo' => $codigo,
            'email_sent' => $emailSent,
        ];
    }

    /**
     * Confirma o código e ativa usuário + trial em transação.
     *
     * @return array{ok:bool,error?:string}
     */
    public function confirm(int $usuarioId, string|array|null $codigo): array
    {
        $pdo = $this->pdo;
        $owns = !$pdo->inTransaction();

        if ($owns) {
            $pdo->beginTransaction();
        }

        try {
            $usuario = $this->usuarios->findForUpdate($usuarioId);

            if ($usuario === null) {
                if ($owns) {
                    $pdo->commit();
                }
                return ['ok' => false, 'error' => 'codigo'];
            }

            if (!$usuario->status->isPendente()) {
                if ($owns) {
                    $pdo->commit();
                }
                return ['ok' => false, 'error' => 'not_pending'];
            }

            if (!$this->confirmation->validar($usuarioId, $codigo)) {
                // A tentativa precisa persistir mesmo quando o código é inválido.
                if ($owns) {
                    $pdo->commit();
                }
                return ['ok' => false, 'error' => 'codigo'];
            }

            $this->usuarios->confirmarEmail($usuarioId);

            $dias = max(1, (int) config('app.trial_days', 14));
            $this->contas->iniciarTrial($usuario->contaId, $dias);

            if ($owns) {
                $pdo->commit();
            }

            Logger::app('E-mail confirmado e trial iniciado.', [
                'usuario_id' => $usuarioId,
                'conta_id' => $usuario->contaId,
            ]);

            return ['ok' => true];
        } catch (Throwable $e) {
            if ($owns && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::app('Falha ao confirmar e-mail.', ['erro' => $e->getMessage()]);
            return ['ok' => false, 'error' => 'erro'];
        }
    }

    /**
     * @return array{ok:bool,sent:bool,reason:string,retry_after?:int}
     */
    public function reenviarCodigo(int $usuarioId, string $ip = '0.0.0.0'): array
    {
        return $this->confirmation->reenviar($usuarioId, $ip);
    }

    /**
     * @return Usuario|null
     */
    public function pendingUser(int $usuarioId): ?Usuario
    {
        return $this->usuarios->findById($usuarioId);
    }

    public function emailExists(string $email): bool
    {
        return $this->usuarios->emailExists($email);
    }

    public function cnpjExists(string $cnpj): bool
    {
        return $this->contas->cnpjExists(Cnpj::onlyDigits($cnpj));
    }

    public function hashPassword(string $senha): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($senha, $algorithm);

        if (!is_string($hash) || $hash === '') {
            throw new \RuntimeException('Não foi possível gerar o hash da senha.');
        }

        return $hash;
    }

    public function isValidName(string $value): bool
    {
        $value = Str::collapseSpaces($value);
        $length = mb_strlen($value, 'UTF-8');

        return $length >= 2
            && $length <= 80
            && preg_match("/^[\p{L}][\p{L}\s'\-]*[\p{L}]$/u", $value) === 1;
    }

    /** @param callable(): array<string, int> $callback */
    private function transaction(callable $callback): array
    {
        $owns = !$this->pdo->inTransaction();

        if ($owns) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $callback();
            if ($owns) {
                $this->pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($owns && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<string, string> */
    private function mapDuplicateError(PDOException $e): array
    {
        $message = $e->getMessage();

        if ((string) $e->getCode() === '23000' || str_contains($message, 'Duplicate entry')) {
            if (str_contains($message, 'uq_usuarios_email') || str_contains($message, 'usuarios.email')) {
                return ['email' => 'Este e-mail já está em uso.'];
            }

            if (str_contains($message, 'uq_contas_cnpj') || str_contains($message, 'contas.cnpj')) {
                return ['cnpj' => 'Este CNPJ já está cadastrado.'];
            }
        }

        return [];
    }
}
