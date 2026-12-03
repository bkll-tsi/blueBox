<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTO\AccountDeletionSummary;
use App\Models\Conta;
use App\Models\Usuario;
use App\Repositories\AccountDeletionRepository;
use App\Support\Logger;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Exclusão de conta (LGPD): solicitação imediata, retenção de 30 dias e purga.
 *
 * A solicitação encerra o acesso na hora (status bloqueado + sessões + senhas),
 * mas nenhum registro é apagado. A purga anonimiza PII depois do prazo, em uma
 * transação por conta, e remove os arquivos após o commit.
 */
final class AccountDeletionService
{
    public const TENTATIVAS_POR_HORA = 5;
    public const JANELA_SEGUNDOS = 3600;
    public const DIAS_RETENCAO = 30;
    public const LOTE_PURGA = 100;

    public const MSG_SENHA_OBRIGATORIA = 'Informe sua senha.';
    public const MSG_SENHA_INCORRETA = 'Senha incorreta.';
    public const MSG_CONFIRMACAO_OBRIGATORIA = 'Digite EXCLUIR para confirmar.';
    public const MSG_CONFIRMACAO_INVALIDA = 'Digite EXCLUIR em maiúsculas para confirmar.';
    public const MSG_JA_SOLICITADA = 'A exclusão desta conta já foi solicitada.';
    public const MSG_ADMIN = 'Apenas o administrador pode excluir a conta.';
    public const MSG_RATE = 'Muitas tentativas. Tente novamente mais tarde.';
    public const MSG_CONTA = 'Conta não encontrada.';
    public const MSG_ERRO = 'Não foi possível concluir a exclusão. Tente novamente.';
    public const MSG_SUCESSO = 'Solicitação de exclusão registrada. O acesso foi encerrado.';
    public const MSG_PRAZO_MINIMO = 'O prazo mínimo de purga é 30 dias.';

    private PDO $pdo;

    private AccountDeletionRepository $repo;

    public function __construct(?PDO $pdo = null, ?AccountDeletionRepository $repo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
        $this->repo = $repo ?? new AccountDeletionRepository($this->pdo);
    }

    /**
     * Valida a confirmação por senha com rate limit atômico.
     *
     * A senha nunca é registrada; o limite é por usuário (nunca por e-mail).
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,retry_after?:int}
     */
    public function validarConfirmacao(Usuario $usuario, mixed $senhaInput, mixed $confirmacaoInput): array
    {
        $rate = $this->repo->registrarTentativa(
            'conta-exclusao:usuario:' . $usuario->id,
            self::TENTATIVAS_POR_HORA,
            self::JANELA_SEGUNDOS
        );

        if (!$rate['allowed']) {
            Logger::security('Rate limit de exclusão de conta atingido.', [
                'usuario_id' => $usuario->id,
                'conta_id' => $usuario->contaId,
            ]);

            return $this->falha('rate_limited', self::MSG_RATE, [], (int) $rate['retry_after']);
        }

        $senha = is_string($senhaInput) ? $senhaInput : '';
        $confirmacao = is_string($confirmacaoInput) ? $confirmacaoInput : '';
        $errors = [];

        if ($senha === '') {
            $errors['senha'] = self::MSG_SENHA_OBRIGATORIA;
        } elseif ($usuario->senhaHash() === '' || !password_verify($senha, $usuario->senhaHash())) {
            $errors['senha'] = self::MSG_SENHA_INCORRETA;
        }

        if (trim($confirmacao) === '') {
            $errors['confirmacao'] = self::MSG_CONFIRMACAO_OBRIGATORIA;
        } elseif (trim($confirmacao) !== 'EXCLUIR') {
            $errors['confirmacao'] = self::MSG_CONFIRMACAO_INVALIDA;
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => '',
            'errors' => [],
        ];
    }

    /**
     * Solicita a exclusão da conta do administrador autenticado.
     *
     * Efeitos na mesma transação: status bloqueado, data original preservada,
     * sessões invalidadas e senha antiga substituída por hash aleatório.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function solicitar(
        Usuario $usuario,
        mixed $senhaInput,
        mixed $confirmacaoInput,
        string $ip = '0.0.0.0'
    ): array {
        if (!$usuario->isAdmin()) {
            return $this->falha('forbidden', self::MSG_ADMIN);
        }

        $validacao = $this->validarConfirmacao($usuario, $senhaInput, $confirmacaoInput);

        if (($validacao['ok'] ?? false) !== true) {
            return $validacao;
        }

        $this->pdo->beginTransaction();

        try {
            $conta = $this->repo->findContaForUpdate($usuario->contaId);

            if ($conta === null) {
                $this->pdo->rollBack();

                return $this->falha('not_found', self::MSG_CONTA);
            }

            if ($conta->exclusaoSolicitadaEm !== null || !$this->repo->marcarSolicitada($conta->id)) {
                $this->pdo->rollBack();

                return $this->falha('conflict', self::MSG_JA_SOLICITADA);
            }

            $senhaHash = $this->senhaAleatoria();

            $this->repo->incrementarSessionVersion($conta->id);
            $this->repo->trocarSenhas($conta->id, $senhaHash);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao solicitar exclusão de conta.', [
                'conta_id' => $usuario->contaId,
                'usuario_id' => $usuario->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_ERRO);
        }

        Logger::security('conta.exclusao_solicitada', [
            'acao' => 'conta.exclusao_solicitada',
            'usuario_id' => $usuario->id,
            'conta_id' => $usuario->contaId,
            'ip' => $ip,
        ]);

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => self::MSG_SUCESSO,
            'errors' => [],
        ];
    }

    /**
     * Processa a purga em lotes de até 100 contas.
     *
     * @return array<int, array{conta_id:int,elegivel:bool,resumo:?AccountDeletionSummary,purgada:bool,erro?:bool}>
     */
    public function purgar(int $dias, bool $dryRun = false, ?int $contaId = null): array
    {
        if ($dias < self::DIAS_RETENCAO) {
            throw new RuntimeException(self::MSG_PRAZO_MINIMO);
        }

        if ($contaId !== null) {
            $conta = $this->repo->find($contaId);

            if ($conta === null || !$this->elegivel($conta, $dias)) {
                $resultado = [
                    'conta_id' => $contaId,
                    'elegivel' => false,
                    'resumo' => null,
                    'purgada' => false,
                ];
            } elseif ($dryRun) {
                $resultado = [
                    'conta_id' => $contaId,
                    'elegivel' => true,
                    'resumo' => $this->repo->contarDados($contaId),
                    'purgada' => false,
                ];
            } else {
                $resumo = $this->purgarConta($contaId, $dias);
                $resultado = [
                    'conta_id' => $contaId,
                    'elegivel' => $resumo !== null,
                    'resumo' => $resumo,
                    'purgada' => $resumo !== null,
                ];
            }

            if (!$dryRun) {
                // Repete a limpeza se a remoção de arquivos falhou na primeira tentativa.
                $this->limparArquivosOrfaos($contaId);
            }

            return [$resultado];
        }

        $resultados = [];

        foreach ($this->repo->contasElegiveis($dias, self::LOTE_PURGA) as $conta) {
            if ($dryRun) {
                $resultados[] = [
                    'conta_id' => $conta->id,
                    'elegivel' => true,
                    'resumo' => $this->repo->contarDados($conta->id),
                    'purgada' => false,
                ];
                continue;
            }

            try {
                $resumo = $this->purgarConta($conta->id, $dias);
                $resultados[] = [
                    'conta_id' => $conta->id,
                    'elegivel' => $resumo !== null,
                    'resumo' => $resumo,
                    'purgada' => $resumo !== null,
                ];
            } catch (Throwable $e) {
                Logger::app('Falha ao purgar conta.', [
                    'conta_id' => $conta->id,
                    'erro' => $e->getMessage(),
                ]);

                $resultados[] = [
                    'conta_id' => $conta->id,
                    'elegivel' => true,
                    'resumo' => null,
                    'purgada' => false,
                    'erro' => true,
                ];
            }
        }

        if (!$dryRun) {
            // Diretórios de contas já excluídas por uma execução anterior.
            $this->limparArquivosOrfaos();
        }

        return $resultados;
    }

    /**
     * Purga uma conta em transação própria. A elegibilidade é reconferida com
     * FOR UPDATE para evitar duas purgas concorrentes.
     */
    private function purgarConta(int $contaId, int $dias): ?AccountDeletionSummary
    {
        $this->pdo->beginTransaction();

        try {
            $conta = $this->repo->findContaForUpdate($contaId);

            if ($conta === null || !$this->elegivel($conta, $dias)) {
                $this->pdo->rollBack();

                return null;
            }

            $resumo = $this->repo->contarDados($contaId);
            $cnpjSintetico = $this->repo->cnpjSintetico($contaId);
            $senhaHash = $this->senhaAleatoria();

            $this->repo->anonimizarClientes($contaId);
            $this->repo->anonimizarPessoas($contaId);
            $this->repo->anonimizarInteracoes($contaId);
            $this->repo->anonimizarNegocios($contaId);
            $this->repo->anonimizarHistorico($contaId);
            $this->repo->anonimizarExecucoes($contaId);
            $this->repo->removerDocumentos($contaId);
            $this->repo->removerConvites($contaId);
            $this->repo->removerConfirmacoesEmail($contaId);
            $this->repo->removerRecuperacoesSenha($contaId);
            $this->repo->anonimizarUsuarios($contaId, $senhaHash);
            $this->repo->anonimizarConta($contaId, $cnpjSintetico);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

        Logger::security('conta.exclusao_purgada', [
            'acao' => 'conta.exclusao_purgada',
            'conta_id' => $contaId,
            'dias_retencao' => $dias,
            'resumo' => $resumo->toArray(),
        ]);

        // Depois do commit: falha de arquivo não desfaz a anonimização.
        $this->removerArquivos($contaId);

        return $resumo;
    }

    private function elegivel(Conta $conta, int $dias): bool
    {
        if (!$conta->statusConta->isBloqueado() || $conta->exclusaoSolicitadaEm === null) {
            return false;
        }

        $limite = (new DateTimeImmutable())->modify('-' . max(self::DIAS_RETENCAO, $dias) . ' days');

        return $conta->exclusaoSolicitadaEm <= $limite;
    }

    private function senhaAleatoria(): string
    {
        $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        if (!is_string($hash) || $hash === '') {
            throw new RuntimeException('Não foi possível gerar o hash aleatório.');
        }

        return $hash;
    }

    /**
     * Remove storage/uploads/{conta_id} sem seguir symlink para fora da pasta.
     */
    private function removerArquivos(int $contaId): void
    {
        $uploads = BASE_PATH . '/storage/uploads';
        $diretorio = $uploads . '/' . $contaId;

        if (!is_dir($diretorio)) {
            return;
        }

        $baseReal = realpath($uploads);
        $dirReal = realpath($diretorio);

        if ($baseReal === false || $dirReal === false) {
            Logger::app('Purga não conseguiu resolver o diretório de arquivos.', [
                'conta_id' => $contaId,
            ]);

            return;
        }

        $baseNormalizada = rtrim(str_replace('\\', '/', $baseReal), '/');
        $dirNormalizada = rtrim(str_replace('\\', '/', $dirReal), '/');

        if ($dirNormalizada !== $baseNormalizada . '/' . $contaId) {
            Logger::app('Purga recusou caminho fora de storage/uploads da conta.', [
                'conta_id' => $contaId,
            ]);

            return;
        }

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(
                    $dirReal,
                    \FilesystemIterator::SKIP_DOTS
                ),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($iterator as $arquivo) {
                if (!$arquivo instanceof \SplFileInfo) {
                    continue;
                }

                if ($arquivo->isLink() || $arquivo->isFile()) {
                    @unlink($arquivo->getPathname());
                    continue;
                }

                if ($arquivo->isDir()) {
                    @rmdir($arquivo->getPathname());
                }
            }

            @rmdir($dirReal);
        } catch (Throwable $e) {
            // O diretório restante será removido na próxima execução.
            Logger::app('Falha ao remover arquivos da conta purgada.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Remove arquivos que restaram de contas já excluídas em execuções anteriores.
     */
    private function limparArquivosOrfaos(?int $contaId = null): void
    {
        $uploads = BASE_PATH . '/storage/uploads';

        if (!is_dir($uploads)) {
            return;
        }

        $entradas = $contaId !== null
            ? [(string) $contaId]
            : (scandir($uploads) ?: []);

        foreach ($entradas as $entrada) {
            if (!is_string($entrada) || preg_match('/^\d+$/', $entrada) !== 1) {
                continue;
            }

            $id = (int) $entrada;

            if ($id <= 0 || !$this->repo->estaExcluida($id)) {
                continue;
            }

            $this->removerArquivos($id);
        }
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,retry_after?:int}
     */
    private function falha(string $code, string $message, array $errors = [], ?int $retryAfter = null): array
    {
        $result = [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
        ];

        if ($retryAfter !== null) {
            $result['retry_after'] = $retryAfter;
        }

        return $result;
    }
}
