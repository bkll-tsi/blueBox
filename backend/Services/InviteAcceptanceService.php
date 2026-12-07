<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Convite;
use App\Models\Enums\Papel;
use App\Models\Enums\StatusUsuario;
use App\Repositories\ContaRepository;
use App\Repositories\ConviteRepository;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\EmailValidator;
use App\Validation\PasswordValidator;
use App\Validation\Validator;
use PDO;
use PDOException;
use Throwable;

/**
 * Aceite de convite de colaborador.
 *
 * Ordem transacional:
 *   SELECT conta FOR UPDATE
 *   expira convites vencidos
 *   SELECT convite pendente FOR UPDATE
 *   revalida ativos + pendentes contra o limite
 *   cria ou reativa o colaborador
 *   marca o convite como aceito
 */
final class InviteAcceptanceService
{
    public const MSG_TOKEN = 'Convite inválido ou expirado.';
    public const MSG_LIMITE = 'Não há vaga disponível. Fale com o administrador.';
    public const MSG_EQUIPE = 'Este e-mail já participa da equipe.';
    public const MSG_NOME = 'Informe seu nome.';
    public const MSG_SOBRENOME = 'Informe seu sobrenome.';
    public const MSG_WHATSAPP = 'Informe um WhatsApp válido com DDD.';
    public const MSG_SENHA = 'A senha não atende à política mínima.';
    public const MSG_CONFIRMACAO = 'As senhas não conferem.';
    public const MSG_TERMOS = 'É necessário aceitar os termos.';

    private PDO $pdo;

    private ConviteRepository $convites;

    private UsuarioRepository $usuarios;

    private ContaRepository $contas;

    private SeatService $seats;

    public function __construct(
        ?PDO $pdo = null,
        ?ConviteRepository $convites = null,
        ?UsuarioRepository $usuarios = null,
        ?ContaRepository $contas = null,
        ?SeatService $seats = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->convites = $convites ?? new ConviteRepository($this->pdo);
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
        $this->contas = $contas ?? new ContaRepository($this->pdo);
        $this->seats = $seats ?? new SeatService($this->pdo, $this->convites, $this->contas);
    }

    /**
     * Leitura do link. Não altera estado.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite:?Convite}
     */
    public function consultar(string $token): array
    {
        $convite = $this->buscar($token);

        if ($convite === null) {
            return $this->falha('invalido', self::MSG_TOKEN);
        }

        $code = $this->codigoEstado($convite);

        if ($code !== 'valido') {
            return $this->falha($code, $this->mensagemEstado($code), $convite);
        }

        return [
            'ok' => true,
            'code' => 'valido',
            'message' => '',
            'errors' => [],
            'convite' => $convite,
        ];
    }

    /**
     * Aceita o convite e devolve o id do colaborador autenticável.
     *
     * @param array<string, mixed> $dados
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite:?Convite,usuario_id?:int}
     */
    public function accept(string $token, array $dados, string $ip): array
    {
        $ip = $this->normalizarIp($ip);
        $convite = $this->buscar($token);

        if ($convite === null) {
            return $this->falha('invalido', self::MSG_TOKEN);
        }

        $code = $this->codigoEstado($convite);

        if ($code !== 'valido') {
            return $this->falha($code, $this->mensagemEstado($code), $convite);
        }

        $nome = Str::collapseSpaces((string) ($dados['nome'] ?? ''));
        $sobrenome = Str::collapseSpaces((string) ($dados['sobrenome'] ?? ''));
        $nomeCompleto = trim($nome . ' ' . $sobrenome);
        $whatsapp = Str::digits((string) ($dados['whatsapp'] ?? ''));
        $senha = (string) ($dados['senha'] ?? '');
        $confirmacao = (string) ($dados['senha_confirmacao'] ?? '');
        $email = EmailValidator::normalize($convite->email);

        $errors = $this->validar($nome, $sobrenome, $nomeCompleto, $whatsapp, $senha, $confirmacao, $dados, $email);

        if ($errors !== []) {
            return $this->falha('validacao', 'Verifique os campos destacados.', $convite, $errors);
        }

        $senhaHash = $this->hashSenha($senha);

        $this->pdo->beginTransaction();

        try {
            if ($this->contas->findForUpdate($convite->contaId) === null) {
                return $this->abortar('indisponivel', $this->mensagemEstado('indisponivel'), $convite);
            }

            $this->convites->expirarVencidos($convite->contaId);

            $tokenHash = hash('sha256', $token);
            $pendente = $this->convites->findPendenteForUpdate($tokenHash);

            if ($pendente === null) {
                $atual = $this->convites->findByTokenHashForUpdate($tokenHash);
                $estado = $atual === null ? 'invalido' : $this->codigoEstado($atual);

                return $this->abortar($estado, $this->mensagemEstado($estado), $atual ?? $convite);
            }

            $uso = $this->seats->uso($pendente->contaId);
            // A reserva deste convite já entra em pendentes. Só estoura se a conta
            // estiver acima do teto, ou se este convite não reservou vaga.
            $contagem = $uso->ativos + $uso->pendentes + ($pendente->vagaReservada ? 0 : 1);

            if ($uso->limite < 1 || $contagem > $uso->limite) {
                return $this->abortar('limite', self::MSG_LIMITE, $pendente);
            }

            $resultado = $this->criarOuReativar($pendente, $nome, $sobrenome, $whatsapp, $senhaHash);

            if ($resultado['ok'] !== true) {
                return $this->abortar(
                    (string) $resultado['code'],
                    (string) $resultado['message'],
                    $pendente
                );
            }

            if (!$this->convites->marcarAceito($pendente->id)) {
                return $this->abortar('aceito', $this->mensagemEstado('aceito'), $pendente);
            }

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->desfazer();

            if ($this->emailDuplicado($e)) {
                return $this->falha('email_ativo', self::MSG_EQUIPE, $convite);
            }

            throw $e;
        } catch (Throwable $e) {
            $this->desfazer();
            throw $e;
        }

        $usuarioId = (int) $resultado['usuario_id'];

        Logger::security('Convite aceito.', [
            'convite_id' => $pendente->id,
            'conta_id' => $pendente->contaId,
            'usuario_id' => $usuarioId,
            'ip' => $ip,
            'reativado' => (bool) $resultado['reativado'],
        ]);

        return [
            'ok' => true,
            'code' => 'aceito',
            'message' => '',
            'errors' => [],
            'convite' => $pendente,
            'usuario_id' => $usuarioId,
        ];
    }

    public static function tokenValido(string $token): bool
    {
        return strlen($token) === 64 && ctype_xdigit($token);
    }

    private function buscar(string $token): ?Convite
    {
        if (!self::tokenValido($token)) {
            return null;
        }

        return $this->convites->findByTokenHash(hash('sha256', $token));
    }

    private function codigoEstado(Convite $convite): string
    {
        if ($convite->contaExcluida || $convite->conta === null || $convite->conta->statusConta->isExcluido()) {
            return 'indisponivel';
        }

        if ($convite->status->isCancelado()) {
            return 'cancelado';
        }

        if ($convite->status->isAceito()) {
            return 'aceito';
        }

        if ($convite->expirado() || $convite->status->isExpirado()) {
            return 'expirado';
        }

        if ($convite->podeSerAceito()) {
            return 'valido';
        }

        return 'indisponivel';
    }

    private function mensagemEstado(string $code): string
    {
        return match ($code) {
            'expirado', 'invalido' => self::MSG_TOKEN,
            'cancelado' => 'Este convite foi cancelado.',
            'aceito' => 'Este convite não está mais disponível.',
            'limite' => self::MSG_LIMITE,
            'email_ativo' => self::MSG_EQUIPE,
            default => 'Este convite não está mais disponível.',
        };
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    private function validar(
        string $nome,
        string $sobrenome,
        string $nomeCompleto,
        string $whatsapp,
        string $senha,
        string $confirmacao,
        array $dados,
        string $email
    ): array {
        $nomePattern = "/^[\\p{L}][\\p{L}\\s'\\-]*[\\p{L}]$/u";

        $errors = Validator::validate([
            'nome' => $nome,
            'sobrenome' => $sobrenome,
            'whatsapp' => $whatsapp,
            'senha' => $senha,
            'senha_confirmacao' => $confirmacao,
        ], [
            'nome' => 'required|min:2|max:80|regex:' . $nomePattern,
            'sobrenome' => 'required|min:2|max:80|regex:' . $nomePattern,
            'whatsapp' => 'required|regex:/^\\d{10,11}$/',
            'senha' => 'required',
            'senha_confirmacao' => 'required|same:senha',
        ], [
            'nome.required' => self::MSG_NOME,
            'nome.min' => self::MSG_NOME,
            'nome.max' => self::MSG_NOME,
            'nome.regex' => self::MSG_NOME,
            'sobrenome.required' => self::MSG_SOBRENOME,
            'sobrenome.min' => self::MSG_SOBRENOME,
            'sobrenome.max' => self::MSG_SOBRENOME,
            'sobrenome.regex' => self::MSG_SOBRENOME,
            'whatsapp.required' => self::MSG_WHATSAPP,
            'whatsapp.regex' => self::MSG_WHATSAPP,
            'senha.required' => self::MSG_SENHA,
            'senha_confirmacao.required' => self::MSG_CONFIRMACAO,
            'senha_confirmacao.same' => self::MSG_CONFIRMACAO,
        ]);

        $senhaFraca = !PasswordValidator::validate($senha, $email, $nome, $sobrenome);
        $igualAoNome = $nomeCompleto !== '' && Str::lower($senha) === Str::lower($nomeCompleto);

        if (!isset($errors['senha']) && ($senhaFraca || $igualAoNome)) {
            $errors['senha'] = self::MSG_SENHA;
        }

        if (!$this->termosAceitos($dados['termos'] ?? null)) {
            $errors['termos'] = self::MSG_TERMOS;
        }

        return $errors;
    }

    private function termosAceitos(mixed $valor): bool
    {
        return $valor === true || $valor === 1 || $valor === '1' || $valor === 'on' || $valor === 'true';
    }

    /**
     * @return array{ok:bool,code?:string,message?:string,usuario_id?:int,reativado?:bool}
     */
    private function criarOuReativar(
        Convite $convite,
        string $nome,
        string $sobrenome,
        string $whatsapp,
        string $senhaHash
    ): array {
        $email = EmailValidator::normalize($convite->email);
        $existente = $this->usuarios->findByEmailForUpdate($email);

        if ($existente === null && $this->usuarios->emailExists($email)) {
            return ['ok' => false, 'code' => 'email_ativo', 'message' => self::MSG_EQUIPE];
        }

        if ($existente !== null) {
            $mesmaConta = $existente->contaId === $convite->contaId;
            $inativo = $existente->status === StatusUsuario::Inativo;

            if (!$mesmaConta || $existente->isAdmin() || !$inativo || $existente->estaAtivo()) {
                return ['ok' => false, 'code' => 'email_ativo', 'message' => self::MSG_EQUIPE];
            }

            $reativou = $this->usuarios->reativar(
                $existente->id,
                $convite->contaId,
                $nome,
                $sobrenome,
                $whatsapp,
                $senhaHash
            );

            if (!$reativou) {
                return ['ok' => false, 'code' => 'email_ativo', 'message' => self::MSG_EQUIPE];
            }

            return [
                'ok' => true,
                'usuario_id' => $existente->id,
                'reativado' => true,
            ];
        }

        $usuarioId = $this->usuarios->create(
            $convite->contaId,
            $nome,
            $sobrenome,
            $email,
            $whatsapp,
            $senhaHash,
            Papel::Colaborador,
            StatusUsuario::Ativo,
            true
        );

        return [
            'ok' => true,
            'usuario_id' => $usuarioId,
            'reativado' => false,
        ];
    }

    private function hashSenha(string $senha): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($senha, $algorithm);

        if (!is_string($hash) || $hash === '') {
            throw new \RuntimeException('Não foi possível gerar o hash da senha.');
        }

        return $hash;
    }

    private function normalizarIp(string $ip): string
    {
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    private function emailDuplicado(PDOException $e): bool
    {
        $message = $e->getMessage();

        return ((string) $e->getCode() === '23000' || str_contains($message, 'Duplicate entry'))
            && (str_contains($message, 'uq_usuarios_email') || str_contains($message, 'email'));
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite:?Convite}
     */
    private function abortar(string $code, string $message, ?Convite $convite = null, array $errors = []): array
    {
        $this->desfazer();

        return $this->falha($code, $message, $convite, $errors);
    }

    private function desfazer(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite:?Convite}
     */
    private function falha(string $code, string $message, ?Convite $convite = null, array $errors = []): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
            'convite' => $convite,
        ];
    }
}
