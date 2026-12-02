<?php

declare(strict_types=1);

use App\Services\TrialLifecycleService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/backend/bootstrap.php';

try {
    $total = (new TrialLifecycleService())->expirarVencidos('cli:expirar_trials.php');
} catch (Throwable $e) {
    fwrite(STDERR, 'Erro ao expirar trials: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, sprintf("Contas bloqueadas: %d\n", $total));
exit(0);
