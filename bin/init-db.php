<?php

declare(strict_types=1);

use App\Support\Logger;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require_once dirname(__DIR__) . '/backend/bootstrap.php';

define('INIT_DB_BASE', BASE_PATH . '/database/database.sql');
define('INIT_DB_MIGRATIONS_DIR', BASE_PATH . '/database/migrations');
define('INIT_DB_SEED_PAINEL', BASE_PATH . '/database/seeds/task-20-painel-testes.sql');

function init_db_producao(): bool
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

function init_db_uso(int $exitCode): void
{
    $stream = $exitCode === 0 ? STDOUT : STDERR;

    fwrite($stream, "Uso: php bin/init-db.php [opções]\n\n");
    fwrite($stream, "Ações:\n");
    fwrite($stream, "  (sem opções)     Cria o schema base se necessário e aplica migrations pendentes.\n");
    fwrite($stream, "  --fresh          Recria o banco do zero e aplica schema + migrations.\n");
    fwrite($stream, "  --baseline       Marca as migrations atuais como aplicadas sem executá-las.\n");
    fwrite($stream, "  --with-demo      Executa o seed de demonstração (contas 1–3 + arquivos).\n");
    fwrite($stream, "  --with-painel    Executa a massa do painel (contas 9001–9006).\n");
    fwrite($stream, "  --with-all       Executa os dois seeds.\n");
    fwrite($stream, "  --dry-run        Mostra o que seria feito, sem alterar o banco.\n");
    fwrite($stream, "  --force          Confirma --fresh sem prompt e sobrescreve arquivos do seed-demo.\n");
    fwrite($stream, "  --help           Mostra esta ajuda.\n\n");
    fwrite($stream, "Atenção: --fresh apaga o banco configurado. Os seeds são destrutivos para as contas de teste.\n");

    exit($exitCode);
}

/**
 * @return array<string, mixed>
 */
function init_db_config(): array
{
    $config = (array) config('db');
    $database = (string) ($config['database'] ?? 'bluebox');

    if (preg_match('/^[A-Za-z0-9_]+$/', $database) !== 1) {
        fwrite(STDERR, "Nome de banco inválido na configuração.\n");
        exit(1);
    }

    $config['database'] = $database;

    return $config;
}

/**
 * @param array<string, mixed> $config
 */
function init_db_pdo(array $config, bool $comBanco): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;charset=%s',
        (string) ($config['host'] ?? '127.0.0.1'),
        (int) ($config['port'] ?? 3306),
        (string) ($config['charset'] ?? 'utf8mb4')
    );

    if ($comBanco) {
        $dsn .= ';dbname=' . (string) $config['database'];
    }

    if (!defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        fwrite(STDERR, "Falha ao abrir conexão.\n");
        exit(2);
    }

    try {
        $pdo = new PDO(
            $dsn,
            (string) ($config['username'] ?? 'root'),
            (string) ($config['password'] ?? ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
            ]
        );
        $pdo->exec("SET time_zone = '-03:00'");
        $pdo->exec('SET NAMES utf8mb4');

        return $pdo;
    } catch (PDOException $e) {
        Logger::app('Falha ao abrir conexão do init-db.', [
            'erro' => $e->getMessage(),
        ]);
        fwrite(STDERR, "Falha ao abrir conexão.\n");
        exit(2);
    }
}

function init_db_banco_existe(PDO $server, string $database): bool
{
    $stmt = $server->prepare(
        'SELECT COUNT(*)
         FROM information_schema.SCHEMATA
         WHERE SCHEMA_NAME = :database'
    );
    $stmt->execute([':database' => $database]);

    return (int) $stmt->fetchColumn() > 0;
}

function init_db_tabela_existe(PDO $pdo, string $database, string $tabela): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM information_schema.tables
         WHERE table_schema = :database
           AND table_name = :tabela'
    );
    $stmt->execute([
        ':database' => $database,
        ':tabela' => $tabela,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function init_db_ler_arquivo(string $caminho, string $mensagem): string
{
    if (!is_file($caminho) || (int) filesize($caminho) <= 0) {
        fwrite(STDERR, $mensagem . PHP_EOL);
        exit(1);
    }

    $conteudo = file_get_contents($caminho);

    if ($conteudo === false || trim($conteudo) === '') {
        fwrite(STDERR, $mensagem . PHP_EOL);
        exit(1);
    }

    return $conteudo;
}

function init_db_sql_para_pdo(string $sql): string
{
    $sql = preg_replace('/^\s*DELIMITER\s+\S+\s*$/mi', '', $sql) ?? $sql;
    $sql = preg_replace('/\bEND\s*\$\$\s*$/mi', 'END;', $sql) ?? $sql;
    $sql = preg_replace('/\bEND\s*\/\/\s*$/mi', 'END;', $sql) ?? $sql;

    return $sql;
}

function init_db_executar_base(PDO $server, string $database): void
{
    $sql = init_db_ler_arquivo(INIT_DB_BASE, 'Schema base não encontrado.');
    $sql = str_replace('bluebox', $database, $sql);

    echo "Executando schema base...\n";
    $server->exec($sql);
}

/**
 * @return array<int, string>
 */
function init_db_migracoes(): array
{
    $arquivos = glob(INIT_DB_MIGRATIONS_DIR . '/*.sql') ?: [];
    sort($arquivos, SORT_STRING);

    return $arquivos;
}

function init_db_criar_tabela_migracoes(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            nome VARCHAR(255) NOT NULL,
            aplicada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (nome)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/**
 * @return array<int, string>
 */
function init_db_migracoes_aplicadas(PDO $pdo, string $database): array
{
    if (!init_db_tabela_existe($pdo, $database, 'schema_migrations')) {
        return [];
    }

    $stmt = $pdo->query('SELECT nome FROM schema_migrations ORDER BY nome');
    $nomes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return is_array($nomes) ? array_map('strval', $nomes) : [];
}

/**
 * @return array<int, string>
 */
function init_db_migracoes_pendentes(PDO $pdo, string $database): array
{
    $aplicadas = init_db_migracoes_aplicadas($pdo, $database);
    $pendentes = [];

    foreach (init_db_migracoes() as $arquivo) {
        $nome = basename($arquivo);

        if (!in_array($nome, $aplicadas, true)) {
            $pendentes[] = $arquivo;
        }
    }

    return $pendentes;
}

function init_db_aplicar_migracoes(PDO $pdo, string $database): void
{
    init_db_criar_tabela_migracoes($pdo);
    $pendentes = init_db_migracoes_pendentes($pdo, $database);

    if ($pendentes === []) {
        echo "Migrations: nenhuma pendente.\n";

        return;
    }

    $stmt = $pdo->prepare('INSERT INTO schema_migrations (nome) VALUES (:nome)');

    foreach ($pendentes as $arquivo) {
        $nome = basename($arquivo);
        echo 'Aplicando migration: ' . $nome . "...\n";

        $sql = init_db_ler_arquivo($arquivo, 'Migration vazia ou ausente: ' . $nome);
        $pdo->exec(init_db_sql_para_pdo($sql));
        $stmt->execute([':nome' => $nome]);
    }

    echo 'Migrations aplicadas: ' . count($pendentes) . "\n";
}

function init_db_baseline(PDO $pdo): void
{
    init_db_criar_tabela_migracoes($pdo);
    $stmt = $pdo->prepare('INSERT IGNORE INTO schema_migrations (nome) VALUES (:nome)');
    $arquivos = init_db_migracoes();

    foreach ($arquivos as $arquivo) {
        $stmt->execute([':nome' => basename($arquivo)]);
    }

    echo 'Migrations marcadas como aplicadas (baseline): ' . count($arquivos) . "\n";
}

function init_db_executar_seed_painel(PDO $pdo): void
{
    $sql = init_db_ler_arquivo(INIT_DB_SEED_PAINEL, 'Seed do painel não encontrado.');

    echo "Executando seed do painel (task-20)...\n";
    $pdo->exec(init_db_sql_para_pdo($sql));
    echo "Seed do painel concluído.\n";
}

function init_db_executar_seed_demo(bool $force): void
{
    $script = BASE_PATH . '/bin/seed-demo.php';

    if (!is_file($script)) {
        fwrite(STDERR, "Runner do seed-demo não encontrado.\n");
        exit(1);
    }

    echo "Executando seed de demonstração...\n";
    $comando = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);

    if ($force) {
        $comando .= ' --force';
    }

    passthru($comando, $codigo);

    if ($codigo !== 0) {
        fwrite(STDERR, 'seed-demo falhou (exit ' . $codigo . ").\n");
        exit(2);
    }
}

function init_db_confirmar(string $database): bool
{
    fwrite(STDOUT, 'Isso apagará o banco `' . $database . '`. Digite SIM para continuar: ');
    $linha = fgets(STDIN);

    return is_string($linha) && strtoupper(trim($linha)) === 'SIM';
}

if (init_db_producao()) {
    fwrite(STDERR, "Init-db bloqueado em produção.\n");
    exit(1);
}

$fresh = false;
$baseline = false;
$withDemo = false;
$withPainel = false;
$dryRun = false;
$force = false;

foreach (array_slice($argv, 1) as $argumento) {
    if ($argumento === '--fresh') {
        $fresh = true;
        continue;
    }

    if ($argumento === '--baseline') {
        $baseline = true;
        continue;
    }

    if ($argumento === '--with-demo') {
        $withDemo = true;
        continue;
    }

    if ($argumento === '--with-painel') {
        $withPainel = true;
        continue;
    }

    if ($argumento === '--with-all') {
        $withDemo = true;
        $withPainel = true;
        continue;
    }

    if ($argumento === '--dry-run') {
        $dryRun = true;
        continue;
    }

    if ($argumento === '--force') {
        $force = true;
        continue;
    }

    if ($argumento === '--help' || $argumento === '-h') {
        init_db_uso(0);
    }

    fwrite(STDERR, 'Argumento inválido: ' . $argumento . "\n");
    init_db_uso(1);
}

if ($fresh && $baseline) {
    fwrite(STDERR, "Use --fresh ou --baseline, não os dois juntos.\n");
    exit(1);
}

try {
    $config = init_db_config();
    $database = (string) $config['database'];
    $server = init_db_pdo($config, false);

    $existe = init_db_banco_existe($server, $database);
    $temContas = $existe && init_db_tabela_existe($server, $database, 'contas');
    $temNegocios = $existe && init_db_tabela_existe($server, $database, 'negocios');
    $temTracking = $existe && init_db_tabela_existe($server, $database, 'schema_migrations');

    if ($existe && !$temContas && $temNegocios) {
        fwrite(STDERR, "Banco inconsistente (negocios existe sem contas). Use --fresh.\n");
        exit(1);
    }

    if ($baseline && (!$existe || !$temContas || !$temNegocios)) {
        fwrite(STDERR, "--baseline exige um banco já migrado.\n");
        exit(1);
    }

    if ($baseline && $temTracking) {
        fwrite(STDERR, "schema_migrations já existe; --baseline não é necessário.\n");
        exit(1);
    }

    if ($dryRun) {
        echo 'Banco: ' . $database . "\n";

        if ($fresh) {
            echo "- apagar e recriar o banco\n";
        }

        if ($fresh || !$existe || !$temContas) {
            echo "- executar database/database.sql\n";
        }

        if ($baseline) {
            echo '- marcar ' . count(init_db_migracoes()) . " migrations como aplicadas\n";
        } elseif ($temNegocios && !$temTracking && !$fresh) {
            echo "- ATENÇÃO: banco existente sem schema_migrations; use --baseline ou --fresh.\n";
            echo "- nenhuma migration será aplicada até resolver isso\n";
        } else {
            if ($existe && $temContas) {
                $pdoPlano = init_db_pdo($config, true);
                $pendentes = init_db_migracoes_pendentes($pdoPlano, $database);
            } else {
                $pendentes = init_db_migracoes();
            }

            echo '- aplicar ' . count($pendentes) . " migrations pendentes:\n";

            foreach ($pendentes as $pendente) {
                echo '  - ' . basename($pendente) . "\n";
            }
        }

        if ($withDemo) {
            echo "- executar seed de demonstração\n";
        }

        if ($withPainel) {
            echo "- executar seed do painel (task-20)\n";
        }

        exit(0);
    }

    if ($fresh) {
        if (!$force && !init_db_confirmar($database)) {
            fwrite(STDERR, "Operação cancelada.\n");
            exit(1);
        }

        echo 'Apagando banco `' . $database . "`...\n";
        $server->exec('DROP DATABASE IF EXISTS `' . $database . '`');
        $existe = false;
        $temContas = false;
        $temNegocios = false;
        $temTracking = false;
    }

    if (!$existe || !$temContas) {
        init_db_executar_base($server, $database);
    }

    $pdo = init_db_pdo($config, true);

    if ($baseline) {
        init_db_baseline($pdo);
    } else {
        if ($temNegocios && !$temTracking) {
            fwrite(
                STDERR,
                "Banco existente sem schema_migrations. Use --baseline (marcar migrations atuais) "
                . "ou --fresh (recriar).\n"
            );
            exit(1);
        }

        init_db_aplicar_migracoes($pdo, $database);
    }

    if ($withDemo) {
        init_db_executar_seed_demo($force);
    }

    if ($withPainel) {
        init_db_executar_seed_painel($pdo);
    }

    Logger::app('init-db executado.', [
        'banco' => $database,
        'fresh' => $fresh,
        'baseline' => $baseline,
        'with_demo' => $withDemo,
        'with_painel' => $withPainel,
    ]);

    echo "Concluído.\n";
    exit(0);
} catch (PDOException $e) {
    Logger::app('Falha de banco no init-db.', [
        'erro' => $e->getMessage(),
    ]);
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(2);
} catch (Throwable $e) {
    Logger::app('Falha no init-db.', [
        'erro' => $e->getMessage(),
    ]);
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
