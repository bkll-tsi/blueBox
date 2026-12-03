<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Gráficos SVG gerados no servidor (TASK-21).
 *
 * Não há dependência de Chart.js. As funções recebem apenas dados já
 * agregados e devolvem uma string SVG com <title>/<desc> para leitores de
 * tela. A tabela alternativa é responsabilidade da view.
 *
 * Formatos aceitos:
 * - lista: [['label' => 'Prospecção', 'value' => 4, 'value_label' => '4'], ...]
 * - séries: ['labels' => [...], 'series' => [['label' => '2026', 'values' => [...]], ...]]
 */
final class Chart
{
    private const PALETA = [
        '#4E55B9', // Primary
        '#2F6FEB', // Info
        '#16855B', // Success
        '#B7791F', // Warning
        '#C0392B', // Error
        '#6B7099', // Muted
        '#4B0090', // Purple
        '#FCAE0D', // Amber
    ];

    private const GRADE = '#E6E8F2';
    private const TEXTO = '#6B7099';
    private const TITULO = '#192168';

    private static int $sequencia = 0;

    /**
     * @param array<int|string, mixed> $data
     * @param array<string, mixed> $options
     */
    public static function bar(array $data, array $options = []): string
    {
        [$labels, $series] = self::normalizar($data);

        $largura = (int) ($options['width'] ?? 720);
        $altura = (int) ($options['height'] ?? 280);
        $esquerda = (int) ($options['left'] ?? (isset($options['axis_format']) ? 116 : 56));
        $direita = 16;
        $topo = 18;
        $rodape = 44;
        $areaL = max(1, $largura - $esquerda - $direita);
        $areaA = max(1, $altura - $topo - $rodape);

        $id = self::id($options);
        $titulo = self::titulo($options, 'Gráfico de barras');
        $descricao = self::descricao($options, $labels, $series);
        $maximo = self::maximo($series);

        $svg = self::abrir($largura, $altura, $id, $titulo, $descricao, $options);
        $svg .= self::eixos($esquerda, $topo, $areaL, $areaA, $maximo, $options);

        $total = count($labels);

        if ($total === 0) {
            return $svg . self::semDados($largura, $altura) . '</svg>';
        }

        $grupoL = $areaL / $total;
        $quantidadeSeries = max(1, count($series));
        $totalBarras = $grupoL * ($quantidadeSeries > 1 ? 0.72 : 0.56);
        $barraL = $totalBarras / $quantidadeSeries;

        foreach ($labels as $indice => $rotulo) {
            $grupoX = $esquerda + ($grupoL * $indice);
            $centroX = $grupoX + ($grupoL / 2);

            foreach ($series as $serieIndice => $serie) {
                $valor = max(0.0, (float) ($serie['values'][$indice] ?? 0.0));
                $barraA = $maximo > 0 ? ($valor / $maximo) * $areaA : 0.0;
                $x = $centroX - ($totalBarras / 2) + ($barraL * $serieIndice);
                $y = $topo + $areaA - $barraA;
                $rotuloValor = self::valorLabel($valor, $serie, $indice, $options);
                $prefixoSerie = $serie['label'] !== '' ? $serie['label'] . ': ' : '';

                if ($barraA <= 0) {
                    $svg .= '<rect x="' . self::n($x) . '" y="' . self::n($topo + $areaA - 2)
                        . '" width="' . self::n(max(1, $barraL - 2)) . '" height="2" rx="1" fill="'
                        . e((string) $serie['color']) . '" opacity=".28"><title>'
                        . e($rotulo . ' — ' . $prefixoSerie . $rotuloValor) . '</title></rect>';
                    continue;
                }

                $svg .= '<rect x="' . self::n($x) . '" y="' . self::n($y)
                    . '" width="' . self::n(max(1, $barraL - 2)) . '" height="' . self::n($barraA)
                    . '" rx="3" fill="' . e((string) $serie['color']) . '"><title>'
                    . e($rotulo . ' — ' . $prefixoSerie . $rotuloValor) . '</title></rect>';
            }

            $svg .= '<text x="' . self::n($centroX) . '" y="' . self::n($altura - 14)
                . '" text-anchor="middle" font-size="10" fill="' . self::TEXTO . '">'
                . e(self::rotuloCurto($rotulo)) . '</text>';
        }

        return $svg . '</svg>';
    }

    /**
     * @param array<int|string, mixed> $data
     * @param array<string, mixed> $options
     */
    public static function line(array $data, array $options = []): string
    {
        [$labels, $series] = self::normalizar($data);

        $largura = (int) ($options['width'] ?? 720);
        $altura = (int) ($options['height'] ?? 300);
        $esquerda = (int) ($options['left'] ?? (isset($options['axis_format']) ? 116 : 56));
        $direita = 18;
        $topo = 18;
        $rodape = 44;
        $areaL = max(1, $largura - $esquerda - $direita);
        $areaA = max(1, $altura - $topo - $rodape);

        $id = self::id($options);
        $titulo = self::titulo($options, 'Gráfico de linha');
        $descricao = self::descricao($options, $labels, $series);
        $maximo = self::maximo($series);

        $svg = self::abrir($largura, $altura, $id, $titulo, $descricao, $options);
        $svg .= self::eixos($esquerda, $topo, $areaL, $areaA, $maximo, $options);

        $total = count($labels);

        if ($total === 0) {
            return $svg . self::semDados($largura, $altura) . '</svg>';
        }

        $passo = $total > 1 ? $areaL / ($total - 1) : 0.0;
        $baseY = $topo + $areaA;

        foreach ($series as $serie) {
            $pontos = [];

            foreach ($labels as $indice => $rotulo) {
                $valor = max(0.0, (float) ($serie['values'][$indice] ?? 0.0));
                $x = $esquerda + ($passo * $indice);
                $y = $baseY - (($maximo > 0 ? $valor / $maximo : 0.0) * $areaA);
                $pontos[] = ['x' => $x, 'y' => $y, 'valor' => $valor, 'rotulo' => $rotulo];
            }

            if ($pontos === []) {
                continue;
            }

            $area = 'M ' . self::n($pontos[0]['x']) . ' ' . self::n($baseY);
            foreach ($pontos as $ponto) {
                $area .= ' L ' . self::n($ponto['x']) . ' ' . self::n($ponto['y']);
            }
            $area .= ' L ' . self::n($pontos[count($pontos) - 1]['x']) . ' ' . self::n($baseY) . ' Z';

            $svg .= '<path d="' . $area . '" fill="' . e((string) $serie['color'])
                . '" opacity=".08" stroke="none"/>';

            $linha = 'M ' . self::n($pontos[0]['x']) . ' ' . self::n($pontos[0]['y']);
            foreach (array_slice($pontos, 1) as $ponto) {
                $linha .= ' L ' . self::n($ponto['x']) . ' ' . self::n($ponto['y']);
            }

            $svg .= '<path d="' . $linha . '" fill="none" stroke="' . e((string) $serie['color'])
                . '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>';

            foreach ($pontos as $indice => $ponto) {
                $prefixoSerie = $serie['label'] !== '' ? $serie['label'] . ': ' : '';
                $svg .= '<circle cx="' . self::n($ponto['x']) . '" cy="' . self::n($ponto['y'])
                    . '" r="3.2" fill="#FFFFFF" stroke="' . e((string) $serie['color'])
                    . '" stroke-width="2"><title>'
                    . e($ponto['rotulo'] . ' — ' . $prefixoSerie
                        . self::valorLabel($ponto['valor'], $serie, $indice, $options))
                    . '</title></circle>';
            }
        }

        foreach ($labels as $indice => $rotulo) {
            $x = $esquerda + ($passo * $indice);
            $svg .= '<text x="' . self::n($x) . '" y="' . self::n($altura - 14)
                . '" text-anchor="middle" font-size="9.5" fill="' . self::TEXTO . '">'
                . e(self::rotuloCurto($rotulo)) . '</text>';
        }

        return $svg . '</svg>';
    }

    /**
     * @param array<int|string, mixed> $data
     * @param array<string, mixed> $options
     */
    public static function donut(array $data, array $options = []): string
    {
        [$labels, $series] = self::normalizar($data);
        $valores = $series[0]['values'] ?? [];

        $largura = (int) ($options['width'] ?? 320);
        $altura = (int) ($options['height'] ?? 250);
        $centroX = $largura / 2;
        $centroY = ($altura / 2) - 2;
        $raio = (float) ($options['radius'] ?? min($largura, $altura) * 0.31);
        $espessura = (float) ($options['stroke'] ?? 28);

        $id = self::id($options);
        $titulo = self::titulo($options, 'Gráfico de rosca');
        $descricao = self::descricao($options, $labels, $series);

        $total = 0.0;
        foreach ($valores as $valor) {
            $total += max(0.0, (float) $valor);
        }

        $corpo = (2 * M_PI * $raio);

        $svg = self::abrir($largura, $altura, $id, $titulo, $descricao, $options);
        $svg .= '<circle cx="' . self::n($centroX) . '" cy="' . self::n($centroY)
            . '" r="' . self::n($raio) . '" fill="none" stroke="#CBE2FE" stroke-width="'
            . self::n($espessura) . '"/>';

        if ($total > 0) {
            $deslocamento = 0.0;

            foreach ($valores as $indice => $valor) {
                $valor = max(0.0, (float) $valor);

                if ($valor <= 0) {
                    continue;
                }

                $trecho = $corpo * ($valor / $total);
                $cor = (string) ($series[0]['colors'][$indice] ?? self::cor($indice));

                $svg .= '<circle cx="' . self::n($centroX) . '" cy="' . self::n($centroY)
                    . '" r="' . self::n($raio) . '" fill="none" stroke="' . e($cor)
                    . '" stroke-width="' . self::n($espessura) . '" stroke-dasharray="'
                    . self::n($trecho) . ' ' . self::n(max(0.0, $corpo - $trecho))
                    . '" stroke-dashoffset="' . self::n(-$deslocamento)
                    . '" transform="rotate(-90 ' . self::n($centroX) . ' ' . self::n($centroY)
                    . ')"><title>'
                    . e(($labels[$indice] ?? '') . ': ' . self::valorLabel($valor, $series[0], $indice, $options))
                    . '</title></circle>';

                $deslocamento += $trecho;
            }
        }

        $totalLabel = self::numero($total);

        $svg .= '<text x="' . self::n($centroX) . '" y="' . self::n($centroY + 2)
            . '" text-anchor="middle" font-size="24" font-weight="700" fill="' . self::TITULO . '">'
            . e($totalLabel) . '</text>';
        $svg .= '<text x="' . self::n($centroX) . '" y="' . self::n($centroY + 20)
            . '" text-anchor="middle" font-size="9.5" fill="' . self::TEXTO . '">total</text>';

        return $svg . '</svg>';
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array{label:string,color:string,values:array<int,float>,value_labels:array<int, ?string>}>}
     */
    private static function normalizar(array $data): array
    {
        $labels = [];
        $series = [];

        if (isset($data['labels'], $data['series']) && is_array($data['labels']) && is_array($data['series'])) {
            foreach (array_values($data['labels']) as $rotulo) {
                $labels[] = (string) $rotulo;
            }

            foreach (array_values($data['series']) as $indice => $serie) {
                if (!is_array($serie)) {
                    continue;
                }

                $values = [];
                foreach (array_values((array) ($serie['values'] ?? [])) as $valor) {
                    $values[] = (float) $valor;
                }

                $valueLabels = [];
                foreach (array_values((array) ($serie['value_labels'] ?? [])) as $rotulo) {
                    $valueLabels[] = $rotulo === null ? null : (string) $rotulo;
                }

                $series[] = [
                    'label' => (string) ($serie['label'] ?? ''),
                    'color' => (string) ($serie['color'] ?? self::cor($indice)),
                    'values' => $values,
                    'value_labels' => $valueLabels,
                ];
            }
        } else {
            $values = [];
            $valueLabels = [];
            $colors = [];

            foreach (array_values($data) as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $labels[] = (string) ($item['label'] ?? '');
                $values[] = (float) ($item['value'] ?? 0.0);
                $valueLabels[] = isset($item['value_label']) ? (string) $item['value_label'] : null;
                $colors[] = (string) ($item['color'] ?? self::cor(count($colors)));
            }

            $series[] = [
                'label' => '',
                'color' => $colors[0] ?? self::cor(0),
                'values' => $values,
                'value_labels' => $valueLabels,
                'colors' => $colors,
            ];
        }

        $quantidade = count($labels);

        foreach ($series as $indice => $serie) {
            $series[$indice]['values'] = array_pad(
                array_slice($serie['values'], 0, $quantidade),
                $quantidade,
                0.0
            );
            $series[$indice]['value_labels'] = array_pad(
                array_slice($serie['value_labels'], 0, $quantidade),
                $quantidade,
                null
            );
        }

        return [$labels, $series];
    }

    /**
     * @param array<int, array{label:string,color:string,values:array<int,float>,value_labels:array<int, ?string>}> $series
     */
    private static function maximo(array $series): float
    {
        $maximo = 0.0;

        foreach ($series as $serie) {
            foreach ($serie['values'] as $valor) {
                $maximo = max($maximo, (float) $valor);
            }
        }

        if ($maximo <= 0) {
            return 1.0;
        }

        $expoente = (int) floor(log10($maximo));
        $base = 10 ** $expoente;
        $normalizado = $maximo / $base;

        $arredondado = match (true) {
            $normalizado <= 1 => 1,
            $normalizado <= 2 => 2,
            $normalizado <= 4 => 4,
            $normalizado <= 5 => 5,
            default => 10,
        };

        return (float) ($arredondado * $base);
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function eixos(
        int $esquerda,
        int $topo,
        int $areaL,
        int $areaA,
        float $maximo,
        array $options
    ): string {
        $svg = '';
        $ticks = $maximo <= 5
            ? max(1, (int) round($maximo))
            : ($maximo <= 10 ? 5 : ($maximo <= 40 ? 4 : 5));

        for ($indice = 0; $indice <= $ticks; $indice++) {
            $fracao = $indice / $ticks;
            $y = $topo + $areaA - ($fracao * $areaA);
            $valor = $maximo * $fracao;

            $svg .= '<line x1="' . $esquerda . '" y1="' . self::n($y)
                . '" x2="' . ($esquerda + $areaL) . '" y2="' . self::n($y)
                . '" stroke="' . self::GRADE . '" stroke-width="1"/>';

            $svg .= '<text x="' . ($esquerda - 8) . '" y="' . self::n($y + 3.5)
                . '" text-anchor="end" font-size="10" fill="' . self::TEXTO . '">'
                . e(self::formatoEixo($valor, $options)) . '</text>';
        }

        $svg .= '<line x1="' . $esquerda . '" y1="' . $topo
            . '" x2="' . $esquerda . '" y2="' . ($topo + $areaA)
            . '" stroke="' . self::GRADE . '" stroke-width="1"/>';

        return $svg;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function abrir(
        int $largura,
        int $altura,
        string $id,
        string $titulo,
        string $descricao,
        array $options
    ): string {
        $classe = trim('chart-svg ' . (string) ($options['class'] ?? ''));

        return '<svg class="' . e($classe) . '" viewBox="0 0 ' . $largura . ' ' . $altura
            . '" role="img" aria-labelledby="' . e($id) . '-title ' . e($id) . '-desc"'
            . ' xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">'
            . '<title id="' . e($id) . '-title">' . e($titulo) . '</title>'
            . '<desc id="' . e($id) . '-desc">' . e($descricao) . '</desc>';
    }

    /**
     * @param array<int, string> $labels
     * @param array<int, array{label:string,color:string,values:array<int,float>,value_labels:array<int, ?string>}> $series
     */
    private static function descricao(array $options, array $labels, array $series): string
    {
        if (isset($options['desc']) && is_string($options['desc']) && trim($options['desc']) !== '') {
            return trim($options['desc']);
        }

        $partes = [];

        foreach ($series as $serie) {
            $prefixo = $serie['label'] !== '' ? $serie['label'] . ': ' : '';

            foreach ($labels as $indice => $rotulo) {
                $valor = (float) ($serie['values'][$indice] ?? 0.0);
                $rotuloValor = $serie['value_labels'][$indice] ?? self::numero($valor);
                $partes[] = $prefixo . $rotulo . ' ' . $rotuloValor;
            }
        }

        $texto = implode('; ', $partes);

        return mb_strlen($texto, 'UTF-8') > 480
            ? mb_substr($texto, 0, 477, 'UTF-8') . '...'
            : $texto;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function titulo(array $options, string $padrao): string
    {
        return isset($options['title']) && is_string($options['title']) && trim($options['title']) !== ''
            ? trim($options['title'])
            : $padrao;
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function id(array $options): string
    {
        self::$sequencia++;
        $base = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($options['id'] ?? 'chart')) ?? 'chart';

        return ($base !== '' ? $base : 'chart') . '-' . self::$sequencia;
    }

    /**
     * @param array{label:string,color:string,values:array<int,float>,value_labels:array<int, ?string>} $serie
     * @param array<string, mixed> $options
     */
    private static function valorLabel(float $valor, array $serie, int $indice, array $options): string
    {
        $rotulo = $serie['value_labels'][$indice] ?? null;

        if ($rotulo !== null && $rotulo !== '') {
            return $rotulo;
        }

        if (isset($options['value_format']) && is_callable($options['value_format'])) {
            return (string) ($options['value_format'])($valor);
        }

        return self::numero($valor);
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function formatoEixo(float $valor, array $options): string
    {
        if (isset($options['axis_format']) && is_callable($options['axis_format'])) {
            return (string) ($options['axis_format'])($valor);
        }

        return self::numero($valor);
    }

    private static function numero(float $valor): string
    {
        $inteiro = abs($valor - round($valor)) < 0.000001;

        return number_format($valor, $inteiro ? 0 : 1, ',', '.');
    }

    private static function rotuloCurto(string $rotulo): string
    {
        return mb_strlen($rotulo, 'UTF-8') > 18
            ? mb_substr($rotulo, 0, 17, 'UTF-8') . '…'
            : $rotulo;
    }

    private static function cor(int $indice): string
    {
        return self::PALETA[$indice % count(self::PALETA)];
    }

    private static function n(float|int $valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.');
    }

    private static function semDados(int $largura, int $altura): string
    {
        return '<text x="' . ($largura / 2) . '" y="' . ($altura / 2)
            . '" text-anchor="middle" font-size="12" fill="' . self::TEXTO . '">'
            . 'Sem dados no período.</text>';
    }
}
