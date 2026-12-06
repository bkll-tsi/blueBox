<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Support\LandingContent;

/**
 * Página pública de apresentação do produto.
 */
final class LandingController
{
    public function show(): void
    {
        View::render('public.landing', LandingContent::data(), 'landing');
    }
}
