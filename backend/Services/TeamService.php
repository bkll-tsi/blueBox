<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTO\SeatUsage;
use App\DTO\TeamMember;
use App\Exceptions\SeatLimitException;
use App\Mail\MailService;
use App\Models\Enums\StatusUsuario;
use App\Models\Usuario;
use App\Repositories\ContaRepository;
use App\Repositories\ConviteRepository;
use App\Repositories\EquipeRepository;
use App\Repositories\UsuarioRepository;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\EmailValidator;
use PDO;
use Throwable;

/**
 * Regras de caso de uso da equipe: convites, vagas, remoção e permissões.
 *
 * Toda operação de escrita é escopada pela conta autenticada. O limite de
 * vagas é sempre conferido no servidor via SeatService.
 */
final class TeamService
{
    public const MSG_EMAIL = 'Informe um e-mail válido.';
    public const MSG_EQUIPE = 'Este e-mail já participa da equipe.';
    public const MSG_CONVITE_PENDENTE = 'Já existe um convite pendente para este e-mail.';
    public const MSG_LIMITE = 'Limite de vagas atingido.';
    public const MSG_CONVITE_ENVIADO = 'Convite enviado; válido por 48 horas.';
    public const MSG_CONVITE_EMAIL_FALHOU = 'Convite criado, mas não foi possível enviar o e-mail. Use "Reenviar".';
    public const MSG_CONVITE_CANCELADO = 'Convite cancelado.';
    public const MSG_CONVITE_REENVIADO = 'Convite reenviado; válido por 48 horas.';
    public const MSG_REENVIO_EMAIL_FALHOU = 'Convite prorrogado, mas não foi possível enviar o e-mail. Tente reenviar novamente.';
    public const MSG_CONVITE_INVALIDO = 'Convite não encontrado ou indisponível.';
    public const MSG_REMOVIDO = 'Acesso inativado e vaga liberada.';
    public const MSG_REATIVADO = 'Acesso reativado. A pessoa já pode entrar com a senha que possui.';
    public const MSG_REATIVADO_EMAIL_FALHOU = 'Acesso reativado, mas não foi possível enviar o e-mail de aviso.';
    public const MSG_JA_ATIVO = 'Este colaborador já está ativo.';
    public const MSG_REATIVAR = 'Este colaborador está inativo. Use "Reativar acesso" na lista da equipe.';
    public const MSG_PERMISSOES = 'Permissões atualizadas.';
    public const MSG_SELF = 'Você não pode remover a si mesmo.';
    public const MSG_ADMIN = 'O titular da conta não pode ser removido.';
    public const MSG_ADMIN_PERMISSOES = 'O titular da conta já possui todas as permissões.';
    public const MSG_INATIVO = 'Este colaborador está inativo.';
    public const MSG_CONTA = 'Conta não encontrada.';
    public const MSG_NOME = 'O nome deve ter no máximo 160 caracteres.';
    public const MSG_RATE = 'Limite de 20 convites por conta a cada 24 horas. Tente novamente mais tarde.';

    public const VALIDADE_HORAS = 48;
    public const MAX_CONVITES_24H = 20;

    private PDO $pdo;

    private EquipeRepository $equipe;

    private UsuarioRepository $usuarios;

    private ConviteRepository $convites;

    private ContaRepository $contas;

    private SeatService $seats;

    private MailService $mail;

    public function __construct(
        ?PDO $pdo = null,
        ?EquipeRepository $equipe = null,
        ?UsuarioRepository $usuarios = null,
        ?ConviteRepository $convites = null,
        ?ContaRepository $contas = null,
        ?SeatService $seats = null,
        ?MailService $mail = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->equipe = $equipe ?? new EquipeRepository($this->pdo);
        $this->usuarios = $usuarios ?? new UsuarioRepository($this->pdo);
        $this->convites = $convites ?? new ConviteRepository($this->pdo);
        $this->contas = $contas ?? new ContaRepository($this->pdo);
        $this->seats = $seats ?? new SeatService($this->pdo, $this->convites, $this->contas);
        $this->mail = $mail ?? new MailService();
    }

    /**
     * @return array<int, TeamMember>
     */
    public function listar(int $contaId): array
    {
        return $this->equipe->listar($contaId);
    }

    public function uso(int $contaId): SeatUsage
    {
        return $this->seats->uso($contaId);
    }

    /**
     * Cria o convite, reserva a vaga e envia o e-mail.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite_id?:int,email_sent?:bool,uso?:SeatUsage|null}
     */
    public function convidar(string $email, ?string $nome, int $contaId, int $criadoPor = 0): array
    {
        $email = EmailValidator::normalize($email);
        $nome = $nome !== null ? Str::collapseSpaces($nome) : null;

        if ($nome === '') {
            $nome = null;
        }

        if (!EmailValidator::validate($email)) {
            return $this->falha('validacao', self::MSG_EMAIL, ['email' => self::MSG_EMAIL]);
        }

        if ($nome !== null && mb_strlen($nome, 'UTF-8') > 160) {
            return $this->falha('validacao', self::MSG_NOME, ['nome' => self::MSG_NOME]);
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $this->pdo->beginTransaction();

        try {
            if ($this->contas->findForUpdate($contaId) === null) {
                return $this->abortar('not_found', self::MSG_CONTA);
            }

            $this->convites->expirarVencidos($contaId);

            // Dentro do bloqueio da conta a contagem e a duplicidade ficam estáveis.
            if ($this->equipe->contarConvitesRecentes($contaId) >= self::MAX_CONVITES_24H) {
                return $this->abortar('rate_limited', self::MSG_RATE);
            }

            $existente = $this->usuarios->findByEmail($email);

            // Colaborador já cadastrado e inativo volta pelo botão "Reativar
            // acesso": não gera token nem exige uma nova senha.
            if ($this->usuarioInativoDaConta($existente, $contaId)) {
                return $this->abortar('inativo', self::MSG_REATIVAR, ['email' => self::MSG_REATIVAR]);
            }

            if ($this->usuarioBloqueiaConvite($existente, $contaId)) {
                return $this->abortar('duplicado', self::MSG_EQUIPE, ['email' => self::MSG_EQUIPE]);
            }

            if ($this->equipe->temConvitePendente($contaId, $email)) {
                return $this->abortar('duplicado', self::MSG_CONVITE_PENDENTE, ['email' => self::MSG_CONVITE_PENDENTE]);
            }

            try {
                $this->seats->assertDisponivel($contaId);
            } catch (SeatLimitException $e) {
                return $this->abortar('limite', $this->mensagemLimite($e), [], $e->uso);
            }

            $conviteId = $this->equipe->criarConvite(
                $contaId,
                $email,
                $nome,
                $tokenHash,
                $criadoPor,
                self::VALIDADE_HORAS
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        $sent = $this->enviarEmailConvite($conviteId, $contaId, $email, $nome, $token);

        Logger::security('Convite de colaborador criado.', [
            'convite_id' => $conviteId,
            'conta_id' => $contaId,
            'criado_por' => $criadoPor,
            'email_sent' => $sent,
        ]);

        return [
            'ok' => true,
            'code' => 'criado',
            'message' => $sent ? self::MSG_CONVITE_ENVIADO : self::MSG_CONVITE_EMAIL_FALHOU,
            'errors' => [],
            'convite_id' => $conviteId,
            'email_sent' => $sent,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,uso?:SeatUsage|null}
     */
    public function cancelar(int $conviteId, int $contaId, int $atorId = 0): array
    {
        $this->pdo->beginTransaction();

        try {
            $this->convites->expirarVencidos($contaId);

            $convite = $this->equipe->findConvite($conviteId, $contaId, true);

            if ($convite === null || !$convite->status->isPendente()) {
                return $this->abortar('not_found', self::MSG_CONVITE_INVALIDO);
            }

            if (!$this->equipe->cancelarConvite($conviteId, $contaId)) {
                return $this->abortar('not_found', self::MSG_CONVITE_INVALIDO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        Logger::security('Convite de colaborador cancelado.', [
            'convite_id' => $conviteId,
            'conta_id' => $contaId,
            'ator_id' => $atorId,
        ]);

        return [
            'ok' => true,
            'code' => 'cancelado',
            'message' => self::MSG_CONVITE_CANCELADO,
            'errors' => [],
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,convite_id?:int,email_sent?:bool,uso?:SeatUsage|null}
     */
    public function reenviar(int $conviteId, int $contaId, int $atorId = 0): array
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $this->pdo->beginTransaction();

        try {
            if ($this->contas->findForUpdate($contaId) === null) {
                return $this->abortar('not_found', self::MSG_CONTA);
            }

            $this->convites->expirarVencidos($contaId);

            $convite = $this->equipe->findConvite($conviteId, $contaId, true);

            if (
                $convite === null
                || (!$convite->status->isPendente() && !$convite->status->isExpirado())
            ) {
                return $this->abortar('not_found', self::MSG_CONVITE_INVALIDO);
            }

            if ($convite->status->isExpirado() || !$convite->vagaReservada) {
                try {
                    $this->seats->assertDisponivel($contaId);
                } catch (SeatLimitException $e) {
                    return $this->abortar('limite', $this->mensagemLimite($e), [], $e->uso);
                }
            }

            if (
                !$this->equipe->reenviarConvite(
                    $conviteId,
                    $contaId,
                    $tokenHash,
                    self::VALIDADE_HORAS
                )
            ) {
                return $this->abortar('not_found', self::MSG_CONVITE_INVALIDO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        $sent = $this->enviarEmailConvite(
            $conviteId,
            $contaId,
            $convite->email,
            $convite->nome,
            $token
        );

        Logger::security('Convite de colaborador reenviado.', [
            'convite_id' => $conviteId,
            'conta_id' => $contaId,
            'ator_id' => $atorId,
            'email_sent' => $sent,
        ]);

        return [
            'ok' => true,
            'code' => 'reenviado',
            'message' => $sent ? self::MSG_CONVITE_REENVIADO : self::MSG_REENVIO_EMAIL_FALHOU,
            'errors' => [],
            'convite_id' => $conviteId,
            'email_sent' => $sent,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function remover(int $usuarioId, int $contaId, int $atorId): array
    {
        $this->pdo->beginTransaction();

        try {
            $usuario = $this->equipe->findUsuario($usuarioId, $contaId, true);

            if ($usuario === null) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            if ($usuario->id === $atorId) {
                return $this->abortar('self', self::MSG_SELF);
            }

            if ($usuario->isAdmin()) {
                return $this->abortar('admin', self::MSG_ADMIN);
            }

            if (!$usuario->estaAtivo()) {
                return $this->abortar('inativo', self::MSG_INATIVO);
            }

            if (!$this->equipe->desativarColaborador($usuarioId, $contaId)) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        Logger::security('Acesso de colaborador inativado.', [
            'usuario_id' => $usuarioId,
            'conta_id' => $contaId,
            'ator_id' => $atorId,
            'sessao_invalidada' => true,
        ]);

        return [
            'ok' => true,
            'code' => 'removido',
            'message' => self::MSG_REMOVIDO,
            'errors' => [],
        ];
    }

    /**
     * Devolve o acesso a um colaborador inativo sem novo convite ou senha.
     * Mantém o mesmo registro, as permissões e o histórico; invalida sessões
     * antigas com session_version++.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,email_sent?:bool,uso?:SeatUsage|null}
     */
    public function reativar(int $usuarioId, int $contaId, int $atorId = 0): array
    {
        $this->pdo->beginTransaction();

        try {
            if ($this->contas->findForUpdate($contaId) === null) {
                return $this->abortar('not_found', self::MSG_CONTA);
            }

            $this->convites->expirarVencidos($contaId);

            $usuario = $this->equipe->findUsuario($usuarioId, $contaId, true);

            if ($usuario === null) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            if ($usuario->isAdmin()) {
                return $this->abortar('admin', self::MSG_ADMIN);
            }

            if ($usuario->estaAtivo()) {
                return $this->abortar('ja_ativo', self::MSG_JA_ATIVO);
            }

            if ($usuario->status !== StatusUsuario::Inativo) {
                return $this->abortar('inativo', self::MSG_INATIVO);
            }

            // Um convite pendente do mesmo e-mail pode ter sobrado do fluxo
            // antigo; ele é cancelado para não reservar vaga em dobro.
            $this->equipe->cancelarConvitesPendentesDoEmail($contaId, $usuario->email);

            try {
                $this->seats->assertDisponivel($contaId);
            } catch (SeatLimitException $e) {
                return $this->abortar('limite', $this->mensagemLimite($e), [], $e->uso);
            }

            if (!$this->equipe->reativarColaborador($usuarioId, $contaId)) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        $sent = $this->enviarEmailReativacao($contaId, $usuario->email, $usuario->nome);

        Logger::security('Acesso de colaborador reativado.', [
            'usuario_id' => $usuarioId,
            'conta_id' => $contaId,
            'ator_id' => $atorId,
            'email_sent' => $sent,
        ]);

        return [
            'ok' => true,
            'code' => 'reativado',
            'message' => $sent ? self::MSG_REATIVADO : self::MSG_REATIVADO_EMAIL_FALHOU,
            'errors' => [],
            'email_sent' => $sent,
        ];
    }

    /**
     * Atualiza apenas as três flags booleanas, com log de antes/depois.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,member?:TeamMember}
     */
    public function atualizarPermissoes(
        int $usuarioId,
        int $contaId,
        bool $editar,
        bool $excluir,
        bool $fechar,
        int $atorId
    ): array {
        $this->pdo->beginTransaction();

        try {
            $usuario = $this->equipe->findUsuario($usuarioId, $contaId, true);

            if ($usuario === null) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            if ($usuario->isAdmin()) {
                return $this->abortar('admin', self::MSG_ADMIN_PERMISSOES);
            }

            if (!$usuario->estaAtivo()) {
                return $this->abortar('inativo', self::MSG_INATIVO);
            }

            $antes = [
                'pode_editar_negocio' => $usuario->podeEditarNegocio,
                'pode_excluir_negocio' => $usuario->podeExcluirNegocio,
                'pode_fechar_negocio' => $usuario->podeFecharNegocio,
            ];

            // Mesmo quando os três valores não mudam, o UPDATE é aceito; a
            // existência e o vínculo já foram confirmados com FOR UPDATE.
            $this->equipe->atualizarPermissoes($usuarioId, $contaId, $editar, $excluir, $fechar);

            $member = $this->equipe->findMemberUsuario($usuarioId, $contaId);

            if ($member === null) {
                return $this->abortar('not_found', 'Colaborador não encontrado.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->desfazer();

            throw $e;
        }

        Logger::security('Permissões de colaborador atualizadas.', [
            'usuario_id' => $usuarioId,
            'conta_id' => $contaId,
            'ator_id' => $atorId,
            'antes' => $antes,
            'depois' => [
                'pode_editar_negocio' => $editar,
                'pode_excluir_negocio' => $excluir,
                'pode_fechar_negocio' => $fechar,
            ],
        ]);

        return [
            'ok' => true,
            'code' => 'atualizado',
            'message' => self::MSG_PERMISSOES,
            'errors' => [],
            'member' => $member,
        ];
    }

    private function enviarEmailConvite(
        int $conviteId,
        int $contaId,
        string $email,
        ?string $nome,
        string $token
    ): bool {
        try {
            $conta = $this->contas->find($contaId);
            $empresa = $conta?->nomeEmpresa ?? 'Blue Box';

            return $this->mail->send(
                $email,
                'Convite para colaborar no Blue Box',
                'convite-colaborador',
                [
                    'nome' => $nome ?? '',
                    'empresa' => $empresa,
                    'email' => $email,
                    'url' => absolute_url('/convite/' . $token),
                    'expira_horas' => self::VALIDADE_HORAS,
                ]
            );
        } catch (Throwable $e) {
            Logger::app('Falha ao enviar e-mail de convite de colaborador.', [
                'convite_id' => $conviteId,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function enviarEmailReativacao(int $contaId, string $email, string $nome): bool
    {
        try {
            $conta = $this->contas->find($contaId);
            $empresa = $conta?->nomeEmpresa ?? 'Blue Box';

            return $this->mail->send(
                $email,
                'Seu acesso ao Blue Box foi reativado',
                'acesso-reativado',
                [
                    'nome' => $nome,
                    'empresa' => $empresa,
                    'email' => $email,
                    'url' => absolute_url('/login'),
                ]
            );
        } catch (Throwable $e) {
            Logger::app('Falha ao enviar e-mail de reativação de acesso.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Colaborador já cadastrado, inativo e da mesma conta. Nesse caso o
     * caminho é reativar o acesso, não criar um novo convite.
     */
    private function usuarioInativoDaConta(?Usuario $usuario, int $contaId): bool
    {
        return $usuario !== null
            && $usuario->contaId === $contaId
            && !$usuario->isAdmin()
            && $usuario->status === StatusUsuario::Inativo;
    }

    /**
     * Bloqueia convite para o titular, para e-mail de outra conta e para quem
     * já participa ativamente ou está pendente de confirmação.
     */
    private function usuarioBloqueiaConvite(?Usuario $usuario, int $contaId): bool
    {
        if ($usuario === null) {
            return false;
        }

        return $usuario->isAdmin()
            || $usuario->contaId !== $contaId
            || $usuario->estaAtivo()
            || $usuario->status->isPendente();
    }

    private function mensagemLimite(SeatLimitException $e): string
    {
        if ($e->uso === null) {
            return self::MSG_LIMITE;
        }

        return sprintf('Limite de vagas atingido (%d de %d).', $e->uso->total, $e->uso->limite);
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,uso?:SeatUsage|null}
     */
    private function falha(string $code, string $message, array $errors = [], ?SeatUsage $uso = null): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
            'uso' => $uso,
        ];
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,uso?:SeatUsage|null}
     */
    private function abortar(string $code, string $message, array $errors = [], ?SeatUsage $uso = null): array
    {
        $this->desfazer();

        return $this->falha($code, $message, $errors, $uso);
    }

    private function desfazer(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }
}
