<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\ReportData;
use App\Models\Cliente;
use App\Models\Enums\OrigemNegocio;
use App\Models\Usuario;
use App\Repositories\ClienteRepository;
use App\Repositories\NegocioRepository;
use App\Repositories\ReportRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Caso de uso dos relatórios (TASK-21).
 *
 * Converte os filtros da query string em um intervalo semiaberto validado,
 * aplica o escopo do papel e delega as agregações ao ReportRepository. Para
 * colaborador, nenhuma consulta financeira é chamada.
 */
final class ReportService
{
    public const PERIODOS = ['mes', 'trimestre', 'semestre', 'ano', 'personalizado'];

    private const MESES = [
        1 => 'janeiro',
        2 => 'fevereiro',
        3 => 'março',
        4 => 'abril',
        5 => 'maio',
        6 => 'junho',
        7 => 'julho',
        8 => 'agosto',
        9 => 'setembro',
        10 => 'outubro',
        11 => 'novembro',
        12 => 'dezembro',
    ];

    private ReportRepository $repository;

    private NegocioRepository $negocios;

    private ClienteRepository $clientes;

    public function __construct(
        ?ReportRepository $repository = null,
        ?NegocioRepository $negocios = null,
        ?ClienteRepository $clientes = null
    ) {
        $this->repository = $repository ?? new ReportRepository();
        $this->negocios = $negocios ?? new NegocioRepository();
        $this->clientes = $clientes ?? new ClienteRepository();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *   dados:ReportData,
     *   filtros:array{periodo:string,ano:int,mes:int,trimestre:int,semestre:int,de:string,ate:string,responsavel_id:?int,cliente_id:?int,origem:?string,personalizado:bool,label:string},
     *   errors:array<string,string>,
     *   opcoes:array{responsaveis:array<int,array{value:string,label:string}>,clientes:array<int,array{value:string,label:string}>,origens:array<int,array{value:string,label:string}>,anos:array<int,int>,periodos:array<int,array{value:string,label:string}>,meses:array<int,array{value:string,label:string}>,trimestres:array<int,array{value:string,label:string}>,semestres:array<int,array{value:string,label:string}>}
     * }
     */
    public function montar(Usuario $usuario, array $input, ?DateTimeImmutable $agora = null): array
    {
        $fuso = new DateTimeZone('America/Sao_Paulo');
        $agora = ($agora ?? new DateTimeImmutable('now', $fuso))->setTimezone($fuso);
        $admin = $usuario->isAdmin();
        $contaId = $usuario->contaId;
        $anoAtual = (int) $agora->format('Y');

        $errors = [];

        $periodo = $this->texto($input['periodo'] ?? '');
        if ($periodo === '') {
            $periodo = 'mes';
        } elseif (!in_array($periodo, self::PERIODOS, true)) {
            $errors['periodo'] = 'Período inválido.';
            $periodo = 'mes';
        }

        $ano = $anoAtual;
        $anoRaw = $this->texto($input['ano'] ?? '');
        if ($anoRaw !== '') {
            if (preg_match('/^\d{4}$/', $anoRaw) !== 1
                || (int) $anoRaw < 2000
                || (int) $anoRaw > $anoAtual) {
                $errors['ano'] = 'Ano inválido.';
            } else {
                $ano = (int) $anoRaw;
            }
        }

        $mesAtual = (int) $agora->format('n');
        $mes = $mesAtual;
        if ($periodo === 'mes') {
            $mesRaw = $this->texto($input['mes'] ?? '');
            if ($mesRaw !== '') {
                if (preg_match('/^\d{1,2}$/', $mesRaw) !== 1
                    || (int) $mesRaw < 1
                    || (int) $mesRaw > 12) {
                    $errors['mes'] = 'Mês inválido.';
                } else {
                    $mes = (int) $mesRaw;
                }
            }
        }

        $trimestreAtual = intdiv($mesAtual - 1, 3) + 1;
        $trimestre = $trimestreAtual;
        if ($periodo === 'trimestre') {
            $trimestreRaw = $this->texto($input['trimestre'] ?? '');
            if ($trimestreRaw !== '') {
                if (preg_match('/^\d$/', $trimestreRaw) !== 1
                    || (int) $trimestreRaw < 1
                    || (int) $trimestreRaw > 4) {
                    $errors['trimestre'] = 'Trimestre inválido.';
                } else {
                    $trimestre = (int) $trimestreRaw;
                }
            }
        }

        $semestreAtual = $mesAtual <= 6 ? 1 : 2;
        $semestre = $semestreAtual;
        if ($periodo === 'semestre') {
            $semestreRaw = $this->texto($input['semestre'] ?? '');
            if ($semestreRaw !== '') {
                if (preg_match('/^\d$/', $semestreRaw) !== 1
                    || (int) $semestreRaw < 1
                    || (int) $semestreRaw > 2) {
                    $errors['semestre'] = 'Semestre inválido.';
                } else {
                    $semestre = (int) $semestreRaw;
                }
            }
        }

        [$de, $deInvalida] = $this->data($input['de'] ?? null, $fuso);
        [$ate, $ateInvalida] = $this->data($input['ate'] ?? null, $fuso);

        if ($periodo === 'personalizado') {
            $intervaloInvalido = $de === null
                || $ate === null
                || $deInvalida
                || $ateInvalida
                || $de > $ate
                || $ate > $de->modify('+5 years');

            if ($intervaloInvalido) {
                $errors['de'] = 'Intervalo de datas inválido.';
                $errors['ate'] = 'Intervalo de datas inválido.';
                $periodo = 'mes';
            }
        } elseif ($deInvalida || $ateInvalida) {
            $de = null;
            $ate = null;
        }

        $responsavelId = null;
        if ($admin) {
            $responsavelRaw = $this->texto($input['responsavel_id'] ?? '');
            if ($responsavelRaw !== '') {
                if (preg_match('/^\d+$/', $responsavelRaw) !== 1
                    || !$this->negocios->responsavelAtivo((int) $responsavelRaw, $contaId)) {
                    $errors['responsavel_id'] = 'Filtro inválido.';
                } else {
                    $responsavelId = (int) $responsavelRaw;
                }
            }
        }

        $clienteId = null;
        $clienteRaw = $this->texto($input['cliente_id'] ?? '');
        if ($clienteRaw !== '') {
            if (preg_match('/^\d+$/', $clienteRaw) !== 1
                || !$this->negocios->clientePertenceConta((int) $clienteRaw, $contaId)) {
                $errors['cliente_id'] = 'Filtro inválido.';
            } else {
                $clienteId = (int) $clienteRaw;
            }
        }

        $origem = null;
        $origemRaw = $this->texto($input['origem'] ?? '');
        if ($origemRaw !== '') {
            $origemEnum = OrigemNegocio::normalizar($origemRaw);
            if ($origemEnum === null) {
                $errors['origem'] = 'Origem inválida.';
            } else {
                $origem = $origemEnum->value;
            }
        }

        [$inicio, $fim, $label] = $this->resolverPeriodo(
            $periodo,
            $ano,
            $de,
            $ate,
            $agora,
            $mes,
            $trimestre,
            $semestre
        );

        $periodoSql = [
            'inicio_sql' => $inicio->format('Y-m-d H:i:s'),
            'fim_sql' => $fim->format('Y-m-d H:i:s'),
            'inicio_iso' => $inicio->format('Y-m-d'),
            'fim_iso' => $fim->format('Y-m-d'),
            'label' => $label,
            'ano' => $ano,
        ];

        $dados = $this->repository->gerar(
            $contaId,
            $admin,
            $usuario->id,
            [
                'responsavel_id' => $responsavelId,
                'cliente_id' => $clienteId,
                'origem' => $origem,
            ],
            $periodoSql,
            $agora
        );

        $responsaveis = [];
        if ($admin) {
            foreach ($this->negocios->responsaveisAtivos($contaId) as $responsavel) {
                $responsaveis[] = [
                    'value' => (string) $responsavel->id,
                    'label' => trim($responsavel->nome . ' ' . $responsavel->sobrenome),
                ];
            }
        }

        $clientes = [];
        foreach ($this->clientes->list($contaId, [], 100, 0, 'nome', 'asc') as $cliente) {
            $clientes[] = [
                'value' => (string) $cliente->id,
                'label' => $cliente->nome,
            ];
        }

        if ($clienteId !== null
            && !in_array((string) $clienteId, array_column($clientes, 'value'), true)) {
            $clienteSelecionado = $this->clientes->find($clienteId, $contaId);
            if ($clienteSelecionado instanceof Cliente) {
                $clientes[] = [
                    'value' => (string) $clienteSelecionado->id,
                    'label' => $clienteSelecionado->nome,
                ];
            }
        }

        return [
            'dados' => $dados,
            'filtros' => [
                'periodo' => $periodo,
                'ano' => $ano,
                'mes' => $mes,
                'trimestre' => $trimestre,
                'semestre' => $semestre,
                'de' => $de?->format('Y-m-d') ?? '',
                'ate' => $ate?->format('Y-m-d') ?? '',
                'responsavel_id' => $responsavelId,
                'cliente_id' => $clienteId,
                'origem' => $origem,
                'personalizado' => $periodo === 'personalizado',
                'label' => $label,
            ],
            'errors' => $errors,
            'opcoes' => [
                'responsaveis' => $responsaveis,
                'clientes' => $clientes,
                'origens' => OrigemNegocio::opcoes(),
                'anos' => range($anoAtual, 2000),
                'periodos' => [
                    ['value' => 'mes', 'label' => 'Mês'],
                    ['value' => 'trimestre', 'label' => 'Trimestre'],
                    ['value' => 'semestre', 'label' => 'Semestre'],
                    ['value' => 'ano', 'label' => 'Ano'],
                    ['value' => 'personalizado', 'label' => 'Personalizado'],
                ],
                'meses' => $this->opcoesMeses(),
                'trimestres' => $this->opcoesTrimestres(),
                'semestres' => $this->opcoesSemestres(),
            ],
        ];
    }

    /**
     * Converte o período selecionado em um intervalo semiaberto validado.
     *
     * @return array{inicio:DateTimeImmutable,fim:DateTimeImmutable,label:string}
     */
    public function periodo(
        string $periodo = 'mes',
        int $ano = 0,
        ?DateTimeImmutable $de = null,
        ?DateTimeImmutable $ate = null,
        ?DateTimeImmutable $agora = null,
        int $mes = 0,
        int $trimestre = 0,
        int $semestre = 0
    ): array {
        $fuso = new DateTimeZone('America/Sao_Paulo');
        $agora = ($agora ?? new DateTimeImmutable('now', $fuso))->setTimezone($fuso);

        if ($ano <= 0) {
            $ano = (int) $agora->format('Y');
        }

        $mes = $mes >= 1 && $mes <= 12 ? $mes : (int) $agora->format('n');
        $trimestre = $trimestre >= 1 && $trimestre <= 4
            ? $trimestre
            : intdiv((int) $agora->format('n') - 1, 3) + 1;
        $semestre = $semestre >= 1 && $semestre <= 2
            ? $semestre
            : ((int) $agora->format('n') <= 6 ? 1 : 2);

        [$inicio, $fim, $label] = $this->resolverPeriodo(
            $periodo,
            $ano,
            $de,
            $ate,
            $agora,
            $mes,
            $trimestre,
            $semestre
        );

        return [
            'inicio' => $inicio,
            'fim' => $fim,
            'label' => $label,
        ];
    }

    /**
     * @return array{0:DateTimeImmutable,1:DateTimeImmutable,2:string}
     */
    private function resolverPeriodo(
        string $periodo,
        int $ano,
        ?DateTimeImmutable $de,
        ?DateTimeImmutable $ate,
        DateTimeImmutable $agora,
        int $mes,
        int $trimestre,
        int $semestre
    ): array {
        $fuso = $agora->getTimezone();

        switch ($periodo) {
            case 'trimestre':
                $mesInicio = (($trimestre - 1) * 3) + 1;
                $inicio = new DateTimeImmutable(
                    sprintf('%04d-%02d-01 00:00:00', $ano, $mesInicio),
                    $fuso
                );

                return [
                    $inicio,
                    $inicio->modify('+3 months'),
                    $trimestre . 'º trimestre de ' . $ano,
                ];

            case 'semestre':
                $mesInicio = $semestre === 1 ? 1 : 7;
                $inicio = new DateTimeImmutable(
                    sprintf('%04d-%02d-01 00:00:00', $ano, $mesInicio),
                    $fuso
                );

                return [
                    $inicio,
                    $inicio->modify('+6 months'),
                    $semestre . 'º semestre de ' . $ano,
                ];

            case 'ano':
                $inicio = new DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $ano), $fuso);

                return [$inicio, $inicio->modify('+1 year'), (string) $ano];

            case 'personalizado':
                if ($de === null || $ate === null) {
                    break;
                }

                $inicio = $de->setTime(0, 0, 0);
                $fim = $ate->setTime(0, 0, 0)->modify('+1 day');

                return [
                    $inicio,
                    $fim,
                    $de->format('d/m/Y') . ' a ' . $ate->format('d/m/Y'),
                ];
        }

        $inicio = new DateTimeImmutable(
            sprintf('%04d-%02d-01 00:00:00', $ano, $mes),
            $fuso
        );

        return [
            $inicio,
            $inicio->modify('+1 month'),
            self::MESES[$mes] . ' de ' . $ano,
        ];
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function opcoesMeses(): array
    {
        $opcoes = [];

        foreach (self::MESES as $numero => $nome) {
            $opcoes[] = [
                'value' => (string) $numero,
                'label' => ucfirst($nome),
            ];
        }

        return $opcoes;
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function opcoesTrimestres(): array
    {
        $opcoes = [];

        for ($numero = 1; $numero <= 4; $numero++) {
            $opcoes[] = [
                'value' => (string) $numero,
                'label' => $numero . 'º trimestre',
            ];
        }

        return $opcoes;
    }

    /**
     * @return array<int, array{value:string,label:string}>
     */
    private function opcoesSemestres(): array
    {
        return [
            ['value' => '1', 'label' => '1º semestre'],
            ['value' => '2', 'label' => '2º semestre'],
        ];
    }

    /**
     * @return array{0:?DateTimeImmutable,1:bool}
     */
    private function data(mixed $value, DateTimeZone $fuso): array
    {
        if (!is_string($value) || trim($value) === '') {
            return [null, false];
        }

        $texto = trim($value);

        foreach (['Y-m-d', 'd/m/Y'] as $formato) {
            $data = DateTimeImmutable::createFromFormat('!' . $formato, $texto, $fuso);

            if ($data instanceof DateTimeImmutable && $data->format($formato) === $texto) {
                return [$data->setTime(0, 0, 0), false];
            }
        }

        return [null, true];
    }

    private function texto(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
