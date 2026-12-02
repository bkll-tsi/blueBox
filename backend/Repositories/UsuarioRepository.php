<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Enums\Papel;
use App\Models\Enums\StatusUsuario;
use App\Models\Usuario;
use App\Validation\EmailValidator;
use PDO;

/**
 * Única porta de entrada/saída da tabela usuarios.
 */
final class UsuarioRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    public function findByEmail(string $email): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns() . '
             FROM usuarios u
             JOIN contas c ON c.id = u.conta_id
             WHERE u.email = :email AND u.excluido_em IS NULL AND c.excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['email' => EmailValidator::normalize($email)]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function findById(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns() . '
             FROM usuarios u
             JOIN contas c ON c.id = u.conta_id
             WHERE u.id = :id AND u.excluido_em IS NULL AND c.excluido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    /**
     * Usa FOR UPDATE dentro da transação do service.
     */
    public function findForUpdate(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns() . '
             FROM usuarios u
             JOIN contas c ON c.id = u.conta_id
             WHERE u.id = :id AND u.excluido_em IS NULL AND c.excluido_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);

        return $this->hydrate($stmt->fetch(PDO::FETCH_ASSOC));
    }

    public function create(
        int $contaId,
        string $nome,
        string $sobrenome,
        string $email,
        string $whatsapp,
        string $senhaHash,
        Papel $papel = Papel::Colaborador,
        StatusUsuario $status = StatusUsuario::Pendente,
        bool $emailConfirmado = false
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios
                (conta_id, nome, sobrenome, email, whatsapp, senha_hash, papel, status, email_confirmado_em)
             VALUES
                (:conta_id, :nome, :sobrenome, :email, :whatsapp, :senha_hash, :papel, :status, :confirmado_em)'
        );
        $stmt->execute([
            'conta_id' => $contaId,
            'nome' => $nome,
            'sobrenome' => $sobrenome,
            'email' => EmailValidator::normalize($email),
            'whatsapp' => $whatsapp,
            'senha_hash' => $senhaHash,
            'papel' => $papel->value,
            'status' => $status->value,
            'confirmado_em' => $emailConfirmado ? date('Y-m-d H:i:s') : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function confirmarEmail(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET status = :status, email_confirmado_em = NOW(), atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['status' => StatusUsuario::Ativo->value, 'id' => $id]);
    }

    public function touchLastAccess(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET ultimo_acesso_em = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Atualização de hash sem invalidar a sessão corrente (rehash pós-login).
     */
    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    /**
     * Troca de senha com invalidação das sessões antigas (reset/convite).
     */
    public function alterarSenha(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET senha_hash = :hash, session_version = session_version + 1, atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    /**
     * Remoção de colaborador: inativa e invalida as sessões antigas.
     */
    public function desativar(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET status = :status, session_version = session_version + 1, atualizado_em = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['status' => StatusUsuario::Inativo->value, 'id' => $id]);
    }

    public function invalidarSessoesDaConta(int $contaId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios SET session_version = session_version + 1 WHERE conta_id = :conta_id'
        );
        $stmt->execute(['conta_id' => $contaId]);
    }

    /**
     * Trava a linha do usuário pelo e-mail dentro da transação do service.
     */
    public function findByEmailForUpdate(string $email): ?Usuario
    {
        $email = EmailValidator::normalize($email);
        $lock = $this->pdo->prepare(
            'SELECT id
             FROM usuarios
             WHERE email = :email AND excluido_em IS NULL
             LIMIT 1 FOR UPDATE'
        );
        $lock->execute(['email' => $email]);
        $id = $lock->fetchColumn();

        if ($id === false) {
            return null;
        }

        return $this->findForUpdate((int) $id);
    }

    /**
     * Reativa o mesmo colaborador inativo, preservando id, histórico e permissões.
     * session_version++ invalida sessões antigas. Não altera papel.
     */
    public function reativar(
        int $id,
        int $contaId,
        string $nome,
        string $sobrenome,
        string $whatsapp,
        string $senhaHash
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET nome = :nome,
                 sobrenome = :sobrenome,
                 whatsapp = :whatsapp,
                 senha_hash = :senha_hash,
                 status = :status,
                 email_confirmado_em = NOW(),
                 session_version = session_version + 1,
                 atualizado_em = NOW()
             WHERE id = :id
               AND conta_id = :conta_id
               AND papel = :papel
               AND status = :status_anterior
               AND excluido_em IS NULL'
        );
        $stmt->execute([
            'nome' => $nome,
            'sobrenome' => $sobrenome,
            'whatsapp' => $whatsapp,
            'senha_hash' => $senhaHash,
            'status' => StatusUsuario::Ativo->value,
            'id' => $id,
            'conta_id' => $contaId,
            'papel' => Papel::Colaborador->value,
            'status_anterior' => StatusUsuario::Inativo->value,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => EmailValidator::normalize($email)]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Administradores ativos da conta, usados nas notificações de aprovação.
     *
     * @return array<int, Usuario>
     */
    public function adminsAtivos(int $contaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . $this->columns() . '
             FROM usuarios u
             JOIN contas c ON c.id = u.conta_id
             WHERE u.conta_id = :conta_id
               AND u.papel = :papel
               AND u.status = :status
               AND u.excluido_em IS NULL
               AND c.excluido_em IS NULL
             ORDER BY u.nome ASC, u.sobrenome ASC'
        );
        $stmt->bindValue(':conta_id', $contaId, PDO::PARAM_INT);
        $stmt->bindValue(':papel', Papel::Administrador->value, PDO::PARAM_STR);
        $stmt->bindValue(':status', StatusUsuario::Ativo->value, PDO::PARAM_STR);
        $stmt->execute();

        $usuarios = [];
        while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
            if (is_array($row)) {
                $usuarios[] = Usuario::fromRow($row);
            }
        }

        return $usuarios;
    }

    private function columns(): string
    {
        return 'u.id, u.conta_id, u.nome, u.sobrenome, u.email, u.whatsapp, u.senha_hash,
                u.papel, u.status, u.pode_editar_negocio, u.pode_excluir_negocio,
                u.pode_fechar_negocio, u.email_confirmado_em, u.session_version, u.ultimo_acesso_em,
                c.nome_empresa, c.status_conta, c.trial_fim, c.plano_codigo';
    }

    private function hydrate(mixed $row): ?Usuario
    {
        return is_array($row) ? Usuario::fromRow($row) : null;
    }
}
