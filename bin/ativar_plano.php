<?php

declare(strict_types=1);

use App\Repositories\ContaRepository;
use App\Repositories\UsuarioRepository;
use App\Services\PlanCatalog;
use App\Services\TrialLifecycleService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/backend/bootstrap.php';

/**
 * @param array{email:?string,conta:?int,plano:?string,force:bool} $options
 */
function ativar_plano_exibir_resumo(array $options, int $contaId): void
{
    $contas = new ContaRepository();
    $conta = $contas->find($contaId);
    $plano = (new PlanCatalog())->porCodigo((string) $options['plano']);

    fwrite(STDOUT, "Plano ativado.\n");
    fwrite(STDOUT, sprintf("Conta: #%d%s\n", $contaId, $conta !== null ? ' — ' . $conta->nomeEmpresa : ''));
    fwrite(STDOUT, sprintf("Plano: %s (%s)\n", $plano['nome'], $plano['codigo']));
    fwrite(STDOUT, "Status: ativo\n");

    if ($conta?->ativoDesde !== null) {
        fwrite(STDOUT, 'Ativado em: ' . $conta->ativoDesde->format('d/m/Y H:i') . "\n");
    }

    if ($options['force']) {
        fwrite(STDOUT, "Reativação forçada registrada na auditoria.\n");
    }
}

function ativar_plano_uso(int $exitCode): void
{
    $stream = $exitCode === 0 ? STDOUT : STDERR;

    fwrite($stream, "Uso:\n");
    fwrite($stream, "  php bin/ativar_plano.php --email=rafael@aurora.test --plano=me\n");
    fwrite($stream, "  php bin/ativar_plano.php --conta=1 --plano=epp --force\n\n");
    fwrite($stream, "Planos: mei, me, epp\n");
    fwrite($stream, "--force reativa uma conta que já está ativa (apenas via CLI).\n");

    exit($exitCode);
}

/** @var array{email:?string,conta:?int,plano:?string,force:bool} $options */
$options = [
    'email' => null,
    'conta' => null,
    'plano' => null,
    'force' => false,
];

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--force') {
        $options['force'] = true;
        continue;
    }

    if ($argument === '--help' || $argument === '-h') {
        ativar_plano_uso(0);
    }

    if (str_starts_with($argument, '--email=')) {
        $options['email'] = substr($argument, strlen('--email='));
        continue;
    }

    if (str_starts_with($argument, '--conta=')) {
        $conta = substr($argument, strlen('--conta='));
        $options['conta'] = ctype_digit($conta) ? (int) $conta : 0;
        continue;
    }

    if (str_starts_with($argument, '--plano=')) {
        $options['plano'] = substr($argument, strlen('--plano='));
        continue;
    }

    fwrite(STDERR, "Argumento inválido: {$argument}\n");
    ativar_plano_uso(1);
}

if ($options['plano'] === null || trim($options['plano']) === '') {
    fwrite(STDERR, PlanCatalog::MSG_PLANO_INVALIDO . PHP_EOL);
    exit(1);
}

try {
    $options['plano'] = (new PlanCatalog())->porCodigo($options['plano'])['codigo'];
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

$informouEmail = $options['email'] !== null && trim($options['email']) !== '';
$informouConta = $options['conta'] !== null;

if (!$informouEmail && !$informouConta) {
    fwrite(STDERR, "Informe --email ou --conta.\n");
    ativar_plano_uso(1);
}

if ($informouEmail && $informouConta) {
    fwrite(STDERR, "Informe apenas --email ou --conta.\n");
    ativar_plano_uso(1);
}

$contaId = 0;

if ($informouEmail) {
    $usuario = (new UsuarioRepository())->findByEmail((string) $options['email']);

    if ($usuario === null) {
        fwrite(STDERR, TrialLifecycleService::MSG_CONTA . PHP_EOL);
        exit(1);
    }

    $contaId = $usuario->contaId;
} else {
    $contaId = (int) $options['conta'];

    if ($contaId <= 0 || (new ContaRepository())->find($contaId) === null) {
        fwrite(STDERR, TrialLifecycleService::MSG_CONTA . PHP_EOL);
        exit(1);
    }
}

try {
    (new TrialLifecycleService())->ativar(
        $contaId,
        (string) $options['plano'],
        $options['force'],
        'cli:ativar_plano.php'
    );
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

ativar_plano_exibir_resumo($options, $contaId);
exit(0);
