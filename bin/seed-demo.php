<?php

declare(strict_types=1);

use App\Support\Cnpj;
use App\Support\Logger;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require_once dirname(__DIR__) . '/backend/bootstrap.php';

function seed_demo_producao(): bool
{
    $valores = [
        getenv('APP_ENV'),
        getenv('BLUEBOX_ENV'),
        $_ENV['APP_ENV'] ?? null,
        $_SERVER['APP_ENV'] ?? null,
        $_ENV['BLUEBOX_ENV'] ?? null,
        $_SERVER['BLUEBOX_ENV'] ?? null,
        config('app.env'),
    ];

    foreach ($valores as $valor) {
        if (is_string($valor) && strtolower(trim($valor)) === 'production') {
            return true;
        }
    }

    return false;
}

function seed_demo_uso(int $exitCode): void
{
    $stream = $exitCode === 0 ? STDOUT : STDERR;

    fwrite($stream, "Uso: php bin/seed-demo.php [--sql-only|--files-only] [--force] [--help]\n\n");
    fwrite($stream, "  --sql-only    Executa apenas o SQL, sem gerar os arquivos.\n");
    fwrite($stream, "  --files-only  Gera apenas os arquivos, sem executar o SQL.\n");
    fwrite($stream, "  --force       Sobrescreve os arquivos existentes.\n");
    fwrite($stream, "  --help        Mostra esta ajuda.\n\n");
    fwrite($stream, "Atenção: o seed é destrutivo para os dados das contas 1, 2 e 3.\n");
    fwrite($stream, "Ele não cria nem apaga tabelas e deve ser executado apenas em desenvolvimento.\n");
    fwrite($stream, "Pode ser executado novamente para recarregar as contas 1, 2 e 3 sem duplicar.\n");

    exit($exitCode);
}

function seed_demo_sanitizar_mensagem(string $mensagem): string
{
    $mensagem = preg_replace('/\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{53}/', '[REDACTED]', $mensagem) ?? $mensagem;

    return str_replace(
        [
            '927882fcc28cd5d918e018e6eb0e858cf26fc82b352f370dae00d03b96a3c23c',
            'BlueBox@2026!',
            'demo-maria-2026',
        ],
        '[REDACTED]',
        $mensagem
    );
}

function seed_demo_conectar(): PDO
{
    $config = (array) config('db');
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) ($config['host'] ?? '127.0.0.1'),
        (int) ($config['port'] ?? 3306),
        (string) ($config['database'] ?? 'bluebox'),
        (string) ($config['charset'] ?? 'utf8mb4')
    );

    $opcoes = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if (!defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        fwrite(STDERR, "Falha ao abrir conexão.\n");
        exit(2);
    }

    $opcoes[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;

    try {
        $pdo = new PDO(
            $dsn,
            (string) ($config['username'] ?? 'root'),
            (string) ($config['password'] ?? ''),
            $opcoes
        );
        $pdo->exec("SET time_zone = '-03:00'");
        $pdo->exec('SET NAMES utf8mb4');
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

        return $pdo;
    } catch (PDOException $e) {
        Logger::app('Falha ao abrir conexão do seed de demonstração.', [
            'erro' => seed_demo_sanitizar_mensagem($e->getMessage()),
        ]);
        fwrite(STDERR, "Falha ao abrir conexão.\n");
        exit(2);
    }
}

function seed_demo_tabela_existe(PDO $pdo, string $tabela): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = :tabela'
    );
    $stmt->execute([':tabela' => $tabela]);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * @return array<string, string>
 */
function seed_demo_tabelas(): array
{
    return [
        'contas' => 'id',
        'usuarios' => 'conta_id',
        'convites' => 'conta_id',
        'clientes' => 'conta_id',
        'servicos' => 'conta_id',
        'negocios' => 'conta_id',
        'negocio_historico' => 'conta_id',
        'negocio_comentarios' => 'conta_id',
        'notificacoes' => 'conta_id',
        'motivos_perda' => 'conta_id',
        'tarefas' => 'conta_id',
        'documentos' => 'conta_id',
        'propostas' => 'conta_id',
        'interacoes' => 'conta_id',
        'negocio_pessoas' => 'conta_id',
        'execucoes_servico' => 'conta_id',
        'porte_historico' => 'conta_id',
    ];
}

/**
 * @return array<string, int>
 */
function seed_demo_contagens(PDO $pdo): array
{
    $contagens = [];

    foreach (seed_demo_tabelas() as $tabela => $coluna) {
        $stmt = $pdo->query(
            'SELECT COUNT(*) FROM `' . $tabela . '` WHERE `' . $coluna . '` IN (1, 2, 3)'
        );
        $contagens[$tabela] = (int) $stmt->fetchColumn();
    }

    return $contagens;
}

/**
 * @return array<string, int>
 */
function seed_demo_volumes_esperados(): array
{
    return [
        'contas' => 3,
        'usuarios' => 5,
        'convites' => 1,
        'clientes' => 9,
        'servicos' => 6,
        'negocios' => 13,
        'negocio_historico' => 25,
        'negocio_comentarios' => 0,
        'notificacoes' => 0,
        'motivos_perda' => 0,
        'tarefas' => 4,
        'documentos' => 2,
        'propostas' => 2,
        'interacoes' => 4,
        'negocio_pessoas' => 2,
        'execucoes_servico' => 2,
        'porte_historico' => 1,
    ];
}

/**
 * @param array<string, int> $contagens
 */
function seed_demo_imprimir_resumo(array $contagens): bool
{
    $esperados = seed_demo_volumes_esperados();
    $divergentes = [];

    fwrite(STDOUT, "Seed de demonstração — resumo\n");

    foreach ($esperados as $tabela => $esperado) {
        $atual = $contagens[$tabela] ?? 0;
        fwrite(STDOUT, sprintf("%s: %d\n", $tabela, $atual));

        if ($atual !== $esperado) {
            $divergentes[] = $tabela;
        }
    }

    fwrite(STDOUT, "Convite: /convite/demo-maria-2026\n");

    if ($divergentes !== []) {
        fwrite(STDERR, 'ERRO: volumes divergentes em: ' . implode(', ', $divergentes) . "\n");

        return false;
    }

    fwrite(STDOUT, "OK\n");

    return true;
}

function seed_demo_validar_cnpjs(string $sql): void
{
    if (preg_match('/INSERT\s+INTO\s+contas\b(.*?);/is', $sql, $match) !== 1) {
        throw new RuntimeException('Seed contém CNPJ inválido.');
    }

    preg_match_all("/'(\d{14})'/", $match[1], $encontrados);
    $cnpjs = $encontrados[1] ?? [];

    if (count($cnpjs) !== 3) {
        throw new RuntimeException('Seed contém CNPJ inválido.');
    }

    foreach ($cnpjs as $cnpj) {
        if (!Cnpj::validate($cnpj)) {
            throw new RuntimeException('Seed contém CNPJ inválido.');
        }
    }
}

function seed_demo_erro_banco(Throwable $e, string $contexto): never
{
    $mensagem = seed_demo_sanitizar_mensagem($e->getMessage());

    Logger::app($contexto, [
        'erro' => $mensagem,
    ]);
    fwrite(STDERR, $mensagem . PHP_EOL);
    exit(2);
}

if (seed_demo_producao()) {
    fwrite(STDERR, "Seed bloqueado em produção.\n");
    exit(1);
}

$sqlOnly = false;
$filesOnly = false;
$force = false;

foreach (array_slice($argv, 1) as $argumento) {
    if ($argumento === '--sql-only') {
        $sqlOnly = true;
        continue;
    }

    if ($argumento === '--files-only') {
        $filesOnly = true;
        continue;
    }

    if ($argumento === '--force') {
        $force = true;
        continue;
    }

    if ($argumento === '--help' || $argumento === '-h') {
        seed_demo_uso(0);
    }

    fwrite(STDERR, "Argumento inválido: {$argumento}\n");
    seed_demo_uso(1);
}

if ($sqlOnly && $filesOnly) {
    fwrite(STDERR, "Use apenas uma opção entre --sql-only e --files-only.\n");
    seed_demo_uso(1);
}

$sqlPath = dirname(__DIR__) . '/database/seeds/seed-demo.sql';
$sql = '';

if (!$filesOnly) {
    if (!is_file($sqlPath) || (int) filesize($sqlPath) <= 0) {
        fwrite(STDERR, "Seed SQL não encontrado.\n");
        exit(1);
    }

    $conteudo = file_get_contents($sqlPath);

    if ($conteudo === false || trim($conteudo) === '') {
        fwrite(STDERR, "Seed SQL não encontrado.\n");
        exit(1);
    }

    $sql = $conteudo;

    try {
        seed_demo_validar_cnpjs($sql);
    } catch (RuntimeException $e) {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

$pdo = seed_demo_conectar();

try {
    if (!seed_demo_tabela_existe($pdo, 'contas') || !seed_demo_tabela_existe($pdo, 'negocios')) {
        fwrite(STDERR, "Importe database/database.sql antes do seed.\n");
        exit(1);
    }
} catch (Throwable $e) {
    seed_demo_erro_banco($e, 'Falha ao verificar o schema do seed de demonstração.');
}

if (!$filesOnly) {
    try {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        } catch (Throwable) {
            // Preserva a mensagem original do erro de banco.
        }

        seed_demo_erro_banco($e, 'Falha ao executar o seed SQL de demonstração.');
    }
}

if (!$filesOnly) {
    try {
        $contagens = seed_demo_contagens($pdo);
    } catch (Throwable $e) {
        seed_demo_erro_banco($e, 'Falha ao contar os dados do seed de demonstração.');
    }

    if (!seed_demo_imprimir_resumo($contagens)) {
        exit(1);
    }
}

if (!$sqlOnly) {
    require_once __DIR__ . '/seed-files.php';

    try {
        $arquivos = seed_demo_files($pdo, $force);
    } catch (Throwable $e) {
        Logger::app('Falha ao gerar arquivos do seed de demonstração.', [
            'erro' => $e->getMessage(),
        ]);
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }

    foreach ($arquivos as $arquivo) {
        fwrite(STDOUT, 'Arquivo: ' . $arquivo['path'] . ' (' . $arquivo['status'] . ")\n");

        if ($arquivo['status'] === 'existente') {
            fwrite(STDOUT, "Arquivo existente; use --force.\n");
        }
    }
}

Logger::app('Seed de demonstração executado.', [
    'sql' => !$filesOnly,
    'arquivos' => !$sqlOnly,
    'contagens' => $filesOnly ? null : ($contagens ?? []),
]);

exit(0);
