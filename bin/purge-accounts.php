<?php

declare(strict_types=1);

use App\DTO\AccountDeletionSummary;
use App\Services\AccountDeletionService;

/**
 * Purga de contas cuja exclusão foi solicitada há pelo menos 30 dias.
 *
 * Uso:
 *   php bin/purge-accounts.php --dry-run
 *   php bin/purge-accounts.php --days=30
 *   php bin/purge-accounts.php --conta=12
 *
 * Nunca imprime dados pessoais: apenas IDs de conta e contagens.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/backend/bootstrap.php';

/**
 * @param resource $stream
 */
function purge_usage($stream): void
{
    fwrite($stream, <<<'TXT'
Uso: php bin/purge-accounts.php [opções]

Opções:
  --dry-run      Lista as contas elegíveis e as contagens, sem alterar nada.
  --days=N       Prazo mínimo de retenção em dias (inteiro, mínimo 30).
  --conta=ID     Processa somente a conta informada.
  --help         Exibe esta ajuda.

A purga é bloqueada quando APP_ENV=production.
TXT
    );
    fwrite($stream, PHP_EOL);
}

function purge_summary_line(AccountDeletionSummary $resumo): string
{
    return sprintf(
        'usuários=%d clientes=%d negócios=%d pessoas=%d interações=%d histórico=%d execuções=%d documentos=%d convites=%d',
        $resumo->usuarios,
        $resumo->clientes,
        $resumo->negocios,
        $resumo->pessoas,
        $resumo->interacoes,
        $resumo->historico,
        $resumo->execucoes,
        $resumo->documentos,
        $resumo->convites
    );
}

$options = getopt('', ['dry-run', 'days:', 'conta:', 'help']);

if ($options === false) {
    fwrite(STDERR, 'Opções inválidas.' . PHP_EOL);
    purge_usage(STDERR);
    exit(1);
}

if (isset($options['help'])) {
    purge_usage(STDOUT);
    exit(0);
}

$days = 30;

if (array_key_exists('days', $options)) {
    $rawDays = is_array($options['days']) ? (string) end($options['days']) : (string) $options['days'];

    if (preg_match('/^\d+$/', $rawDays) !== 1) {
        fwrite(STDERR, 'O prazo mínimo de purga é 30 dias.' . PHP_EOL);
        exit(1);
    }

    $days = (int) $rawDays;
}

if ($days < AccountDeletionService::DIAS_RETENCAO) {
    fwrite(STDERR, 'O prazo mínimo de purga é 30 dias.' . PHP_EOL);
    exit(1);
}

$contaId = null;

if (array_key_exists('conta', $options)) {
    $rawConta = is_array($options['conta']) ? (string) end($options['conta']) : (string) $options['conta'];
    $validada = filter_var($rawConta, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($validada === false) {
        fwrite(STDERR, 'A conta informada é inválida.' . PHP_EOL);
        exit(1);
    }

    $contaId = (int) $validada;
}

if ((string) config('app.env', 'local') === 'production' || getenv('APP_ENV') === 'production') {
    fwrite(STDERR, 'Purga bloqueada em produção.' . PHP_EOL);
    exit(1);
}

$dryRun = isset($options['dry-run']);

try {
    $resultados = (new AccountDeletionService())->purgar($days, $dryRun, $contaId);
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro ao executar a purga: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$elegiveis = 0;
$purgadas = 0;

foreach ($resultados as $resultado) {
    $id = (int) ($resultado['conta_id'] ?? 0);

    if (($resultado['elegivel'] ?? false) !== true) {
        fwrite(STDOUT, sprintf('Conta #%d: não elegível.%s', $id, PHP_EOL));
        continue;
    }

    $elegiveis++;
    $resumo = $resultado['resumo'] ?? null;
    $linha = $resumo instanceof AccountDeletionSummary ? purge_summary_line($resumo) : 'contagens indisponíveis';

    if ($dryRun) {
        fwrite(STDOUT, sprintf('Conta #%d (dry-run): %s%s', $id, $linha, PHP_EOL));
        continue;
    }

    if (($resultado['purgada'] ?? false) === true) {
        $purgadas++;
        fwrite(STDOUT, sprintf('Conta #%d: anonimizada. %s%s', $id, $linha, PHP_EOL));
        continue;
    }

    fwrite(STDOUT, sprintf('Conta #%d: não foi purgada (consulte o log).%s', $id, PHP_EOL));
}

fwrite(STDOUT, sprintf(
    '%s: %d conta(s) elegível(is), %d purgada(s).%s',
    $dryRun ? 'Simulação' : 'Purga',
    $elegiveis,
    $purgadas,
    PHP_EOL
));

exit(0);
