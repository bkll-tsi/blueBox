<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Saúde e resumo determinísticos do negócio.
 *
 * Não há IA, modelo estatístico ou previsão automática: todas as saídas vêm
 * de regras fixas sobre os dados recebidos. O valor financeiro nunca é
 * consultado, portanto o score é idêntico para administrador e colaborador.
 */
final class DealInsightService
{
    /** @var array<string, int> */
    private const PONTOS_ETAPA = [
        'prospeccao' => 5,
        'qualificacao' => 10,
        'envio_proposta' => 15,
        'reuniao_agendada' => 20,
        'negociacao' => 25,
        'fechamento' => 30,
    ];

    /** @var array<string, string> */
    private const LABEL_ETAPA = [
        'prospeccao' => 'Prospecção',
        'qualificacao' => 'Qualificação',
        'envio_proposta' => 'Envio de proposta',
        'reuniao_agendada' => 'Reunião agendada',
        'negociacao' => 'Negociação',
        'fechamento' => 'Fechamento',
    ];

    /**
     * Score 0–100.
     *
     * @param array<string, mixed> $negocio
     * @param array<string, mixed> $sinais
     */
    public function score(array $negocio, array $sinais): int
    {
        if (!$this->dadosSuficientes($negocio)) {
            return 0;
        }

        $hoje = $this->hoje($sinais);
        $pontos = 0;

        $dias = $this->diasAtividade($negocio, $sinais, $hoje);
        if ($dias !== null) {
            if ($dias <= 7) {
                $pontos += 25;
            } elseif ($dias <= 15) {
                $pontos += 15;
            }
        }

        $tarefa = $this->proximaTarefa($negocio, $sinais, $hoje);
        if ($tarefa !== null && $tarefa['prazo'] !== null) {
            $pontos += $tarefa['prazo'] < $hoje ? 5 : 20;
        }

        $etapa = (string) ($negocio['etapa'] ?? '');
        $pontos += self::PONTOS_ETAPA[$etapa] ?? 0;

        $previsao = $this->parseDate($negocio['previsao_fechamento'] ?? $sinais['previsao_fechamento'] ?? null);
        if ($previsao !== null && $previsao >= $hoje) {
            $pontos += 15;
        }

        $pontos += $this->pontosComplementares($negocio, $sinais);

        return max(0, min(100, $pontos));
    }

    /**
     * @return array{label:string,tom:string}
     */
    public function saude(int $score): array
    {
        if ($score >= 70) {
            return ['label' => 'Saudável', 'tom' => 'verde'];
        }

        if ($score >= 40) {
            return ['label' => 'Atenção', 'tom' => 'ambar'];
        }

        return ['label' => 'Em risco', 'tom' => 'roxo'];
    }

    /**
     * Resumo em linguagem natural gerado por template fixo.
     *
     * @param array<string, mixed> $negocio
     * @param array<string, mixed> $sinais
     */
    public function resumir(array $negocio, array $sinais, ?int $score = null): string
    {
        $score = $score ?? $this->score($negocio, $sinais);

        if (!$this->dadosSuficientes($negocio)) {
            $faltantes = $this->dadosFaltantes($negocio);
            $lista = $faltantes === [] ? 'dados do negócio' : implode(', ', $faltantes);

            return 'Ainda faltam dados para calcular a saúde: ' . $lista . '.';
        }

        $hoje = $this->hoje($sinais);
        $titulo = trim((string) ($negocio['titulo'] ?? 'Negócio'));
        $etapa = $this->etapaLabel((string) ($negocio['etapa'] ?? ''));
        $dias = $this->diasAtividade($negocio, $sinais, $hoje)
            ?? max(0, (int) ($sinais['dias_etapa'] ?? $negocio['dias_etapa'] ?? 0));
        $previsao = $this->parseDate($negocio['previsao_fechamento'] ?? $sinais['previsao_fechamento'] ?? null);
        $data = $previsao !== null ? $previsao->format('d/m/Y') : 'data não definida';

        $partes = [
            $titulo . ' está em ' . $etapa . ' há ' . $this->rotuloDias($dias)
                . ', com previsão para ' . $data . '.',
        ];

        $tarefa = $this->proximaTarefa($negocio, $sinais, $hoje);
        if ($tarefa !== null) {
            $prazo = $tarefa['prazo'] !== null ? $tarefa['prazo']->format('d/m/Y') : 'sem prazo definido';
            $sufixo = $tarefa['atrasada'] ? ' (atrasada)' : '';
            $partes[] = 'Próxima tarefa: ' . $tarefa['titulo'] . ' em ' . $prazo . $sufixo . '.';
        } else {
            $partes[] = 'Sem tarefa agendada.';
        }

        if ($previsao !== null && $previsao < $hoje) {
            $partes[] = 'A previsão de fechamento já passou.';
        }

        if ($score < 40) {
            $partes[] = 'Priorize um contato para reativar o negócio.';
        }

        return implode("\n", $partes);
    }

    /**
     * @param array<string, mixed> $negocio
     */
    private function dadosSuficientes(array $negocio): bool
    {
        $titulo = trim((string) ($negocio['titulo'] ?? ''));
        $etapa = (string) ($negocio['etapa'] ?? '');

        return $titulo !== '' && isset(self::PONTOS_ETAPA[$etapa]);
    }

    /**
     * @param array<string, mixed> $negocio
     * @return array<int, string>
     */
    private function dadosFaltantes(array $negocio): array
    {
        $faltantes = [];

        if (trim((string) ($negocio['titulo'] ?? '')) === '') {
            $faltantes[] = 'título';
        }

        $etapa = (string) ($negocio['etapa'] ?? '');
        if (!isset(self::PONTOS_ETAPA[$etapa])) {
            $faltantes[] = 'etapa';
        }

        if (($negocio['previsao_fechamento'] ?? null) === null || ($negocio['previsao_fechamento'] ?? '') === '') {
            $faltantes[] = 'previsão de fechamento';
        }

        if ((int) ($negocio['responsavel_id'] ?? 0) <= 0) {
            $faltantes[] = 'responsável';
        }

        return $faltantes;
    }

    /**
     * @param array<string, mixed> $negocio
     * @param array<string, mixed> $sinais
     */
    private function diasAtividade(array $negocio, array $sinais, DateTimeImmutable $hoje): ?int
    {
        $numericos = [];

        foreach ([
            'dias_ultima_atividade',
            'dias_sem_atividade',
            'dias_desde_interacao',
            'dias_desde_etapa',
            'dias_etapa',
        ] as $chave) {
            $valor = $sinais[$chave] ?? $negocio[$chave] ?? null;

            if (is_int($valor) || (is_string($valor) && preg_match('/^\d+$/', $valor) === 1)) {
                $numericos[] = max(0, (int) $valor);
            }
        }

        if ($numericos !== []) {
            return min($numericos);
        }

        $datas = [];

        foreach ([
            $sinais['ultima_interacao'] ?? null,
            $sinais['ultima_etapa'] ?? null,
            $sinais['ultima_atividade'] ?? null,
        ] as $valor) {
            $data = $this->parseDate($valor);

            if ($data !== null) {
                $datas[] = $data;
            }
        }

        if ($datas !== []) {
            $maisRecente = $datas[0];
            foreach ($datas as $data) {
                if ($data > $maisRecente) {
                    $maisRecente = $data;
                }
            }

            return max(0, (int) $maisRecente->diff($hoje)->format('%a'));
        }

        $criadoEm = $this->parseDate($negocio['criado_em'] ?? null);

        if ($criadoEm !== null) {
            return max(0, (int) $criadoEm->diff($hoje)->format('%a'));
        }

        return null;
    }

    /**
     * @param array<string, mixed> $negocio
     * @param array<string, mixed> $sinais
     * @return array{titulo:string,prazo:?DateTimeImmutable,atrasada:bool}|null
     */
    private function proximaTarefa(array $negocio, array $sinais, DateTimeImmutable $hoje): ?array
    {
        $valor = $sinais['proxima_tarefa'] ?? $negocio['proxima_tarefa'] ?? null;

        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_array($valor)) {
            $status = (string) ($valor['status'] ?? 'pendente');
            if (!in_array($status, ['pendente', 'aberta', 'aberto'], true)) {
                return null;
            }

            $prazo = $this->parseDate($valor['prazo'] ?? null);
            $titulo = trim((string) ($valor['titulo'] ?? 'Tarefa'));
            $atrasada = (bool) ($valor['atrasada'] ?? false)
                || ($prazo !== null && $prazo < $hoje);

            return [
                'titulo' => $titulo !== '' ? $titulo : 'Tarefa',
                'prazo' => $prazo,
                'atrasada' => $atrasada,
            ];
        }

        $prazo = $this->parseDate($valor);

        return $prazo !== null
            ? [
                'titulo' => 'Tarefa',
                'prazo' => $prazo,
                'atrasada' => $prazo < $hoje,
            ]
            : null;
    }

    /**
     * @param array<string, mixed> $negocio
     * @param array<string, mixed> $sinais
     */
    private function pontosComplementares(array $negocio, array $sinais): int
    {
        $preenchidos = 0;

        $servico = $negocio['servico_id'] ?? $negocio['servico_nome'] ?? $sinais['servico_id'] ?? $sinais['servico_nome'] ?? null;
        if ($servico !== null && $servico !== '' && $servico !== 0) {
            $preenchidos++;
        }

        $condicao = $negocio['condicao_pagamento'] ?? $sinais['condicao_pagamento'] ?? null;
        if (is_string($condicao) && trim($condicao) !== '') {
            $preenchidos++;
        }

        $pessoaPrincipal = $sinais['pessoa_principal']
            ?? $sinais['pessoas']['principal']
            ?? $sinais['pessoa_principal_nome']
            ?? null;
        $pessoasTotal = (int) ($sinais['pessoas_total'] ?? 0);

        if (($pessoaPrincipal !== null && $pessoaPrincipal !== false && $pessoaPrincipal !== '')
            || $pessoasTotal > 0) {
            $preenchidos++;
        }

        return (int) round($preenchidos * 10 / 3);
    }

    private function etapaLabel(string $etapa): string
    {
        return self::LABEL_ETAPA[$etapa] ?? ucfirst(str_replace('_', ' ', $etapa));
    }

    private function rotuloDias(int $dias): string
    {
        if ($dias <= 0) {
            return '0 dias';
        }

        return $dias === 1 ? '1 dia' : $dias . ' dias';
    }

    /**
     * @param array<string, mixed> $sinais
     */
    private function hoje(array $sinais): DateTimeImmutable
    {
        $data = $this->parseDate($sinais['hoje'] ?? null);

        return $data ?? new DateTimeImmutable('today');
    }

    private function parseDate(mixed $valor): ?DateTimeImmutable
    {
        if ($valor instanceof DateTimeImmutable) {
            return $valor->setTime(0, 0, 0);
        }

        if ($valor instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($valor)->setTime(0, 0, 0);
        }

        if (!is_string($valor) || trim($valor) === '') {
            return null;
        }

        try {
            return (new DateTimeImmutable(trim($valor)))->setTime(0, 0, 0);
        } catch (\Exception) {
            return null;
        }
    }
}
