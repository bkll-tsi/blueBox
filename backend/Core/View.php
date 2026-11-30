<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Renderização de páginas com layout.
 */
final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $page, array $data = [], string $layout = 'app'): void
    {
        $pagePath = BASE_PATH . '/frontend/pages/' . str_replace('.', '/', $page) . '.php';
        $layoutPath = BASE_PATH . '/frontend/components/layout/' . $layout . '.php';

        if (!is_file($pagePath)) {
            throw new RuntimeException('Página não encontrada: ' . $page);
        }

        if (!is_file($layoutPath)) {
            throw new RuntimeException('Layout não encontrado: ' . $layout);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $pagePath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }
}
