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
                    'text' => 'Visualize cada negócio por etapa e aja no que está travando.',
                    'image' => 'images/landing/print-funil.png',
                    'alt' => 'Tela do funil de vendas do BlueBox com negócios distribuídos por etapa.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => 'Atividades e agenda',
                    'text' => 'Ligações, reuniões e follow-ups organizados por dia.',
                    'image' => 'images/landing/print-atividades.png',
                    'alt' => 'Tela de atividades e agenda do BlueBox com tarefas do dia.',
                ],
                [
                    'icon' => 'file',
                    'title' => 'Propostas e contratos',
                    'text' => 'Envie, acompanhe a abertura e feche com assinatura.',
                    'image' => 'images/landing/print-propostas.png',
                    'alt' => 'Tela de propostas do BlueBox com itens, valores e status.',
                ],
                [
                    'icon' => 'briefcase',
                    'title' => 'Serviços em execução',
                    'text' => 'Prazos, responsáveis e status de cada entrega em tempo real.',
                    'image' => 'images/landing/print-servicos.png',
                    'alt' => 'Tela de serviços em execução do BlueBox com prazos e responsáveis.',
                ],
                [
                    'icon' => 'chart',
                    'title' => 'Relatórios e metas',
                    'text' => 'Faturamento, previsão e ranking do time em poucos cliques.',
                    'image' => 'images/landing/print-relatorios.png',
                    'alt' => 'Tela de relatórios do BlueBox com KPIs, gráficos e ranking.',
                ],
                [
                    'icon' => 'trend',
                    'title' => 'Inteligência comercial',
                    'text' => 'Conversão, ciclo de venda e motivos de perda.',
                    'image' => 'images/landing/print-inteligencia.png',
                    'alt' => 'Tela de inteligência comercial do BlueBox com previsão ponderada e conversão.',
                ],
            ],
            'steps' => [
                [
                    'number' => '01',
                    'title' => 'Importe seus clientes',
                    'text' => 'Traga sua planilha em CSV ou conecte suas ferramentas.',
                ],
                [
                    'number' => '02',
                    'title' => 'Configure o funil',
                    'text' => 'Ajuste as etapas ao seu processo de venda.',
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
                    'question' => 'Consigo importar meus clientes de uma planilha?',
                    'answer' => 'Sim. Importe contatos e negócios em CSV do Excel ou Google Sheets, associando as colunas aos campos do CRM. Em poucos minutos sua base está no BlueBox, com histórico e responsáveis.',
                    'open' => false,
                ],
                [
                    'question' => 'Tem aplicativo no celular?',
                    'answer' => 'O BlueBox funciona no navegador do celular e do computador, com a mesma experiência. Você registra atividades, consulta negócios e acompanha o funil de onde estiver, sem instalar nada.',
                    'open' => false,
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
                            ['label' => 'Contato', 'href' => '#comecar'],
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
