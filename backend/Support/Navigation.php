<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Navegação principal da área autenticada.
 *
 * A disponibilidade de cada módulo é derivada da existência do arquivo de
 * rotas da tarefa dona (backend/routes/<arquivo>). Assim a sidebar funciona
 * durante o desenvolvimento incremental: o item nasce como "em breve" e passa
 * a ser clicável quando a tarefa correspondente registra suas rotas.
 *
 * O painel mínimo é semeado pela Etapa 0.2 em backend/routes/dashboard.php,
 * por isso aparece disponível desde já.
 */
final class Navigation
{
    /**
     * @return array<int, array{key:string,label:string,path:string,icon:string,route:string}>
     */
    public static function items(): array
    {
        return [
            ['key' => 'painel', 'label' => 'Painel de gestão', 'path' => '/painel', 'icon' => 'nav-painel', 'route' => 'dashboard.php'],
            ['key' => 'funil', 'label' => 'Funil de vendas', 'path' => '/funil', 'icon' => 'nav-funil', 'route' => 'funnel.php'],
            ['key' => 'clientes', 'label' => 'Clientes', 'path' => '/clientes', 'icon' => 'nav-clientes', 'route' => 'clients.php'],
            ['key' => 'execucoes', 'label' => 'Serviços em execução', 'path' => '/servicos/execucao', 'icon' => 'nav-execucoes', 'route' => 'executions.php'],
            ['key' => 'relatorios', 'label' => 'Relatórios', 'path' => '/relatorios', 'icon' => 'nav-relatorios', 'route' => 'reports.php'],
        ];
    }

    /**
     * Itens do menu do usuário (configurações).
     *
     * @return array<int, array{key:string,label:string,path:string,icon:string,route:string}>
     */
    public static function settings(): array
    {
        return [
            ['key' => 'equipe', 'label' => 'Equipe e permissões', 'path' => '/configuracoes/equipe', 'icon' => 'users', 'route' => 'team.php'],
            ['key' => 'conta', 'label' => 'Dados da conta', 'path' => '/configuracoes/conta', 'icon' => 'settings', 'route' => 'account.php'],
        ];
    }

    /**
     * O módulo já registrou as rotas da tarefa dona?
     */
    public static function routeExists(string $routeFile): bool
    {
        if ($routeFile === '') {
            return false;
        }

        return is_file(BASE_PATH . '/backend/routes/' . $routeFile);
    }

    /**
     * @param array{route:string} $item
     */
    public static function isAvailable(array $item): bool
    {
        return self::routeExists((string) ($item['route'] ?? ''));
    }

    /**
     * @param array{path:string} $item
     */
    public static function isActive(array $item, string $currentPath): bool
    {
        $path = rtrim((string) ($item['path'] ?? ''), '/');

        if ($path === '') {
            return false;
        }

        return $currentPath === $path || str_starts_with($currentPath, $path . '/');
    }

    /**
     * Rótulo curto do status da conta para o cabeçalho.
     */
    public static function contaStatusLabel(string $status): string
    {
        return match ($status) {
            'trial' => 'Período de teste',
            'ativo' => 'Plano ativo',
            'bloqueado' => 'Conta bloqueada',
            default => 'Conta',
        };
    }
}
