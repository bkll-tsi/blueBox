<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Etapas fixas do funil de vendas (D-20).
 *
 * A ordem dos cases é a ordem de exibição das colunas. A probabilidade é
 * usada apenas em indicadores/relatórios; o funil não exibe previsão
 * ponderada para colaborador.
 */
enum EtapaNegocio: string
{
    case Prospeccao = 'prospeccao';
    case Qualificacao = 'qualificacao';
    case EnvioProposta = 'envio_proposta';
    case ReuniaoAgendada = 'reuniao_agendada';
    case Negociacao = 'negociacao';
    case Fechamento = 'fechamento';

    public function label(): string
    {
        return match ($this) {
            self::Prospeccao => 'Prospecção',
            self::Qualificacao => 'Qualificação',
            self::EnvioProposta => 'Envio de proposta',
            self::ReuniaoAgendada => 'Reunião agendada',
            self::Negociacao => 'Negociação',
            self::Fechamento => 'Fechamento',
        };
    }

    public function probabilidade(): int
    {
        return match ($this) {
            self::Prospeccao => 10,
            self::Qualificacao => 25,
            self::EnvioProposta => 40,
            self::ReuniaoAgendada => 60,
            self::Negociacao => 80,
            self::Fechamento => 90,
        };
    }

    /**
     * Lista pronta para selects e navegação.
     *
     * @return array<int, array{value:string,label:string,probabilidade:int}>
     */
    public static function opcoes(): array
    {
        return array_map(
            static fn (self $etapa): array => [
                'value' => $etapa->value,
                'label' => $etapa->label(),
                'probabilidade' => $etapa->probabilidade(),
            ],
            self::cases()
        );
    }

    /** @return array<int, string> */
    public static function valores(): array
    {
        return array_map(static fn (self $etapa): string => $etapa->value, self::cases());
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $etapa) {
            $labels[$etapa->value] = $etapa->label();
        }

        return $labels;
    }
}
