<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Catálogo de planos por porte da empresa.
 *
 * Não existe checkout: o plano é apenas a referência comercial exibida na
 * tela de bloqueio e gravada manualmente pela rotina de ativação.
 */
final class PlanCatalog
{
    public const MSG_PLANO_INVALIDO = 'Plano inválido. Use mei, me ou epp.';
    public const MSG_PORTE_INVALIDO = 'Porte inválido.';

    /** @var array<string, array{porte:string,nome:string}> */
    private const PLANOS = [
        'mei' => ['porte' => 'MEI', 'nome' => 'Plano MEI'],
        'me' => ['porte' => 'ME', 'nome' => 'Plano ME'],
        'epp' => ['porte' => 'EPP', 'nome' => 'Plano EPP'],
    ];

    /**
     * Plano derivado do porte: MEI -> mei, ME -> me, EPP -> epp.
     */
    public function codigo(string $porte): string
    {
        return $this->dadosPorPorte($porte)['codigo'];
    }

    /**
     * Dados completos do plano indicado para o porte e o ramo da conta.
     *
     * @return array{porte:string,codigo:string,nome:string,limite:int}
     */
    public function porPorte(string $porte, string $ramo): array
    {
        $dados = $this->dadosPorPorte($porte);

        return [
            'porte' => $dados['porte'],
            'codigo' => $dados['codigo'],
            'nome' => $dados['nome'],
            'limite' => SeatService::limitePorPorte($dados['porte'], $ramo),
        ];
    }

    /**
     * Valida e normaliza o código do plano informado na ativação manual.
     *
     * @return array{porte:string,codigo:string,nome:string}
     */
    public function porCodigo(string $plano): array
    {
        $plano = strtolower(trim($plano));

        if (!isset(self::PLANOS[$plano])) {
            throw new InvalidArgumentException(self::MSG_PLANO_INVALIDO);
        }

        return [
            'porte' => self::PLANOS[$plano]['porte'],
            'codigo' => $plano,
            'nome' => self::PLANOS[$plano]['nome'],
        ];
    }

    /**
     * @return array{porte:string,codigo:string,nome:string}
     */
    private function dadosPorPorte(string $porte): array
    {
        $porte = strtoupper(trim($porte));

        foreach (self::PLANOS as $codigo => $plano) {
            if ($plano['porte'] === $porte) {
                return [
                    'porte' => $plano['porte'],
                    'codigo' => $codigo,
                    'nome' => $plano['nome'],
                ];
            }
        }

        throw new InvalidArgumentException(self::MSG_PORTE_INVALIDO);
    }
}
