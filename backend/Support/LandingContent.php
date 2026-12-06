<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Conteúdo editorial da landing page.
 *
 * Mantém textos, ícones e destinos de links em um único lugar para que a
 * página continue sendo PHP puro, sem banco de dados e sem CMS.
 */
final class LandingContent
{
    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        return [
            'pageTitle' => 'BlueBox — CRM para gestão de serviços',
            'metaDescription' => 'Organize clientes, serviços e faturamento em um só lugar. Do primeiro contato ao pagamento, com clareza total. 14 dias grátis, sem cartão de crédito.',
            'nav' => [
                ['label' => 'Recursos', 'href' => '#recursos'],
                ['label' => 'Como funciona', 'href' => '#como-funciona'],
                ['label' => 'Números', 'href' => '#numeros'],
                ['label' => 'FAQ', 'href' => '#faq'],
            ],
            'highlights' => [
                [
                    'icon' => 'grid',
                    'title' => 'Painel de gestão',
                    'text' => 'KPIs, metas e previsão de faturamento em tempo real',
                ],
                [
                    'icon' => 'funnel',
                    'title' => 'Funil e inteligência comercial',
                    'text' => 'Prospecção, propostas e fechamento em um só fluxo',
                ],
                [
                    'icon' => 'chart',
                    'title' => 'Serviços e relatórios',
                    'text' => 'Execuções, prazos e ticket médio sempre à vista',
                ],
            ],
            'proof' => [
                'label' => 'Equipes que já organizam as vendas no BlueBox',
                'brands' => ['Luis Felipe Design', 'Kaique Projetos', 'Leonardo Interiores'],
            ],
            'features' => [
                [
                    'icon' => 'funnel',
                    'title' => 'Funil de vendas',
                    'text' => 'Arraste os negócios entre as etapas e veja o andamento de cada oportunidade.',
                    'image' => 'images/landing/print-funil.png',
                    'alt' => 'Tela do funil de vendas do BlueBox com negócios distribuídos por etapa.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => 'Agenda e tarefas',
                    'text' => 'Compromissos, tarefas e follow-ups organizados por dia e por negócio.',
                    'image' => 'images/landing/print-atividades.png',
                    'alt' => 'Tela da agenda do BlueBox com compromissos e tarefas do dia.',
                ],
                [
                    'icon' => 'file',
                    'title' => 'Propostas',
                    'text' => 'Registre versões, itens e totais e acompanhe a aprovação de cada proposta.',
                    'image' => 'images/landing/print-propostas.png',
                    'alt' => 'Tela de propostas do BlueBox com itens, valores e status de aprovação.',
                ],
                [
                    'icon' => 'briefcase',
                    'title' => 'Serviços em execução',
                    'text' => 'Acompanhe status, prazos e responsáveis de cada serviço contratado.',
                    'image' => 'images/landing/print-servicos.png',
                    'alt' => 'Tela de serviços em execução do BlueBox com status, prazos e responsáveis.',
                ],
                [
                    'icon' => 'chart',
                    'title' => 'Relatórios',
                    'text' => 'Negócios por etapa, evolução do funil e comparativo de faturamento.',
                    'image' => 'images/landing/print-relatorios.png',
                    'alt' => 'Tela de relatórios do BlueBox com negócios por etapa e evolução do funil.',
                ],
                [
                    'icon' => 'trend',
                    'title' => 'Inteligência comercial',
                    'text' => 'Previsão ponderada, taxa de conversão e ranking do time.',
                    'image' => 'images/landing/print-inteligencia.png',
                    'alt' => 'Painel de inteligência comercial do BlueBox com previsão ponderada e ranking.',
                ],
            ],
            'steps' => [
                [
                    'number' => '01',
                    'title' => 'Cadastre clientes e serviços',
                    'text' => 'Registre sua carteira de clientes e o catálogo de serviços que você oferece.',
                ],
                [
                    'number' => '02',
                    'title' => 'Organize os negócios no funil',
                    'text' => 'Crie negócios e arraste cada um pelas etapas conforme a venda avança.',
                ],
                [
                    'number' => '03',
                    'title' => 'Venda com previsibilidade',
                    'text' => 'Acompanhe metas e saiba onde agir primeiro.',
                ],
            ],
            'stats' => [
                [
                    'value' => '32%',
                    'label' => 'taxa de conversão',
                    'count' => 32,
                    'prefix' => '',
                    'suffix' => '%',
                    'decimals' => 0,
                ],
                [
                    'value' => '24 dias',
                    'label' => 'ciclo médio de venda',
                    'count' => 24,
                    'prefix' => '',
                    'suffix' => ' dias',
                    'decimals' => 0,
                ],
                [
                    'value' => 'R$44,8k',
                    'label' => 'ticket médio',
                    'count' => 44.8,
                    'prefix' => 'R$',
                    'suffix' => 'k',
                    'decimals' => 1,
                ],
                [
                    'value' => '+2.400',
                    'label' => 'equipes ativas',
                    'count' => 2400,
                    'prefix' => '+',
                    'suffix' => '',
                    'decimals' => 0,
                ],
            ],
            'testimonial' => [
                'quote' => 'Antes a gente perdia negócio por falta de follow-up. Hoje o BlueBox avisa o que fazer e o time inteiro vê o mesmo número.',
                'name' => 'Sérgio Gomes',
                'role' => 'Sócio na Lima Arquitetura',
                'initials' => 'SG',
            ],
            'faq' => [
                [
                    'question' => 'O BlueBox serve para equipes pequenas?',
                    'answer' => 'Sim. O BlueBox foi feito para times enxutos: comece sozinho ou com poucos vendedores e cresça sem trocar de ferramenta. Cada pessoa vê os negócios em que atua e o gestor acompanha tudo no painel.',
                    'open' => true,
                ],
                [
                    'question' => 'Como funcionam os relatórios e as metas do mês?',
                    'answer' => 'Defina metas por vendedor ou para o time e acompanhe faturamento, previsão de fechamento, conversão e ranking em tempo real. Os relatórios mostram onde agir primeiro, não só o que já aconteceu.',
                    'open' => false,
                ],
                [
                    'question' => 'Posso cancelar quando quiser?',
                    'answer' => 'Sim. O teste é de 14 dias, sem cartão de crédito, e a assinatura pode ser cancelada a qualquer momento nas configurações. Seus dados continuam disponíveis para exportar.',
                    'open' => false,
                ],
            ],
            'footer' => [
                'tagline' => 'CRM para quem vende serviços.',
                'columns' => [
                    [
                        'title' => 'Produto',
                        'links' => [
                            ['label' => 'Painel de gestão', 'href' => '/login'],
                            ['label' => 'Funil de vendas', 'href' => '/login'],
                            ['label' => 'Relatórios', 'href' => '/login'],
                        ],
                    ],
                    [
                        'title' => 'Empresa',
                        'links' => [
                            ['label' => 'Sobre nós', 'href' => '#depoimento'],
                            ['label' => 'Blog', 'href' => '#', 'soon' => true],
                            ['label' => 'Contato', 'href' => '#rodape'],
                        ],
                    ],
                    [
                        'title' => 'Legal',
                        'links' => [
                            ['label' => 'Privacidade', 'href' => '#', 'soon' => true],
                            ['label' => 'Termos de uso', 'href' => '#', 'soon' => true],
                            ['label' => 'Segurança', 'href' => '#', 'soon' => true],
                        ],
                    ],
                    [
                        'title' => 'Suporte',
                        'links' => [
                            ['label' => 'Central de ajuda', 'href' => '#faq'],
                            ['label' => 'Falar com vendas', 'href' => '#', 'soon' => true],
                            ['label' => 'Status', 'href' => '#', 'soon' => true],
                        ],
                    ],
                ],
            ],
        ];
    }
}
