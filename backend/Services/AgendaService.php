<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\AgendaEvento;
use App\Models\Usuario;
use App\Repositories\AgendaRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Caso de uso da Agenda (TASK-22 — tela Could / D-13).
 *
 * A Agenda é derivada de tarefas, previsões de fechamento e execuções. Não
 * cria tabela, não grava nada e não expõe valores financeiros. O service
 * normaliza o mês no fuso de São Paulo, aplica o escopo do papel, calcula
 * atraso, ordena e limita os eventos.
 */
final class AgendaService
{
    public const FUSO = 'America/Sao_Paulo';
    public const LIMITE_EVENTOS = 500;

    public const MESES = [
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

    private AgendaRepository $repository;

    public function __construct(?AgendaRepository $repository = null)
    {
        $this->repository = $repository ?? new AgendaRepository();
    }

    /**
     * Monta todo o payload da página e do endpoint JSON.
     *
     * @param array<string, mixed> $input
     * @return array{
     *   mes:string,inicio:string,fim:string,hoje:string,label:string,
     *   anterior:?string,proximo:?string,atual:bool,
     *   eventos:array<int,AgendaEvento>,por_dia:array<string,int>,
     *   truncado:bool,total:int,semanas:array<int,array{label:string,dias:array<int,array<string,mixed>>}>,
     *   dia:string,dia_label:string,
     *   filtros:array{responsavel:?int},
     *   opcoes:array{responsaveis:array<int,array{value:string,label:string}>},
     *   errors:array<string,string>
     * }
     */
    public function montar(Usuario $usuario, array $input, ?DateTimeImmutable $agora = null): array
    {
        $fuso = new DateTimeZone(self::FUSO);
        $agora = ($agora ?? new DateTimeImmutable('now', $fuso))->setTimezone($fuso);
        $errors = [];
        $mes = $this->mesSolicitado($input['mes'] ?? null, $agora, $errors);
        $periodo = $this->periodo($mes, $agora);
        $responsavelId = $this->resolverResponsavel($usuario, $input);
        $contaId = $usuario->contaId;

        $tarefas = $this->repository->tarefas(
            $contaId,
            $periodo['inicio_sql'],
            $periodo['fim_sql'],
            $responsavelId
        );
        $previsoes = $this->repository->previsoes(
            $contaId,
            $periodo['inicio_sql'],
            $periodo['fim_sql'],
            $responsavelId
        );
        $execucoes = $this->repository->execucoes(
            $contaId,
            $periodo['inicio_sql'],
            $periodo['fim_sql'],
            $responsavelId
        );

        $mesclado = $this->mesclar($tarefas, $previsoes, $execucoes, $periodo['hoje']);
        $calendario = $this->calendario(
            $periodo['mes'],
            $periodo['hoje'],
            $mesclado['eventos']
        );
        $dia = $this->resolverDia(
            $input['dia'] ?? null,
            $periodo,
            $mesclado['eventos']
        );

        $responsaveis = [];

        if ($usuario->isAdmin()) {
            foreach ($this->repository->responsaveis($contaId) as $responsavel) {
                $nome = trim($responsavel->nome . ' ' . $responsavel->sobrenome);

                $responsaveis[] = [
                    'value' => (string) $responsavel->id,
                    'label' => $nome !== '' ? $nome : $responsavel->email,
                ];
            }
        }

        return [
            'mes' => $periodo['mes'],
            'inicio' => $periodo['inicio'],
            'fim' => $periodo['fim'],
            'hoje' => $periodo['hoje'],
            'label' => $periodo['label'],
            'anterior' => $periodo['anterior'],
            'proximo' => $periodo['proximo'],
            'atual' => $periodo['atual'],
            'eventos' => $mesclado['eventos'],
            'por_dia' => $calendario['por_dia'],
            'truncado' => $mesclado['truncado'],
            'total' => $mesclado['total'],
            'semanas' => $calendario['semanas'],
            'dia' => $dia,
            'dia_label' => $this->labelDia($dia),
            'filtros' => [
                'responsavel' => $responsavelId,
            ],
            'opcoes' => [
                'responsaveis' => $responsaveis,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * Normaliza o mês (`YYYY-MM`) e calcula os limites no fuso local.
     *
     * @return array{
     *   mes:string,inicio:string,fim:string,inicio_sql:string,fim_sql:string,
     *   hoje:string,label:string,anterior:?string,proximo:?string,atual:bool,mes_atual:string
     * }
     */
    public function periodo(string $mes, ?DateTimeImmutable $agora = null): array
    {
        $fuso = new DateTimeZone(self::FUSO);
        $agora = ($agora ?? new DateTimeImmutable('now', $fuso))->setTimezone($fuso);

        if (!$this->mesPermitido($mes, $agora)) {
            $mes = $agora->format('Y-m');
        }

        $inicio = new DateTimeImmutable($mes . '-01 00:00:00', $fuso);
        $fimSeguinte = $inicio->modify('+1 month');
        $fimDia = $fimSeguinte->modify('-1 day');
        $anterior = $inicio->modify('-1 month');
        $maxAno = (int) $agora->format('Y') + 1;

        return [
            'mes' => $mes,
            'inicio' => $inicio->format('Y-m-d'),
            'fim' => $fimDia->format('Y-m-d'),
            'inicio_sql' => $inicio->format('Y-m-d H:i:s'),
            'fim_sql' => $fimSeguinte->format('Y-m-d H:i:s'),
            'hoje' => $agora->format('Y-m-d'),
            'label' => $this->labelMes($mes),
            'anterior' => (int) $anterior->format('Y') >= 2000
                ? $anterior->format('Y-m')
                : null,
            'proximo' => (int) $fimSeguinte->format('Y') <= $maxAno
                ? $fimSeguinte->format('Y-m')
                : null,
            'atual' => $mes === $agora->format('Y-m'),
            'mes_atual' => $agora->format('Y-m'),
        ];
    }

    /**
     * Mescla as três fontes, calcula atraso, ordena e aplica o teto de 500.
     *
     * @param array<int, AgendaEvento> $tarefas
     * @param array<int, AgendaEvento> $previsoes
     * @param array<int, AgendaEvento> $execucoes
     * @return array{eventos:array<int,AgendaEvento>,por_dia:array<string,int>,truncado:bool,total:int}
     */
    public function mesclar(
        array $tarefas,
        array $previsoes,
        array $execucoes,
        string $hoje
    ): array {
        $eventos = [];

        foreach (array_merge($tarefas, $previsoes, $execucoes) as $evento) {
            $atrasado = $evento->estaPendente()
                && $evento->data !== ''
                && $evento->data < $hoje;

            $eventos[] = $evento->comAtraso($atrasado);
        }

        usort($eventos, static function (AgendaEvento $a, AgendaEvento $b): int {
            $ordemTipo = [
                AgendaEvento::TIPO_TAREFA => 0,
                AgendaEvento::TIPO_PREVISAO => 1,
                AgendaEvento::TIPO_EXECUCAO => 2,
            ];

            return ($a->data <=> $b->data)
                ?: (($a->hora ?? '') <=> ($b->hora ?? ''))
                ?: (($ordemTipo[$a->tipo] ?? 9) <=> ($ordemTipo[$b->tipo] ?? 9))
                ?: strcasecmp($a->titulo, $b->titulo)
                ?: strcmp($a->id, $b->id);
        });

        $total = count($eventos);
        $truncado = $total > self::LIMITE_EVENTOS;
        $eventos = array_slice($eventos, 0, self::LIMITE_EVENTOS);
        $porDia = [];

        foreach ($eventos as $evento) {
            $porDia[$evento->data] = ($porDia[$evento->data] ?? 0) + 1;
        }

        ksort($porDia);

        return [
            'eventos' => $eventos,
            'por_dia' => $porDia,
            'truncado' => $truncado,
            'total' => $total,
        ];
    }

    /**
     * Monta as semanas de segunda a domingo, com as células fora do mês.
     *
     * @param array<int, AgendaEvento> $eventos
     * @return array{
     *   semanas:array<int,array{label:string,dias:array<int,array<string,mixed>>}>,
     *   por_dia:array<string,int>
     * }
     */
    public function calendario(string $mes, string $hoje, array $eventos = []): array
    {
        $fuso = new DateTimeZone(self::FUSO);
        $primeiro = DateTimeImmutable::createFromFormat('!Y-m-d', $mes . '-01', $fuso);

        if (!$primeiro instanceof DateTimeImmutable) {
            $primeiro = new DateTimeImmutable('first day of this month 00:00:00', $fuso);
        }

        $primeiro = $primeiro->setTime(0, 0, 0);
        $ultimo = $primeiro->modify('last day of this month');
        $deslocamentoInicio = (int) $primeiro->format('N') - 1;
        $deslocamentoFim = 7 - (int) $ultimo->format('N');
        $inicioGrade = $primeiro->modify('-' . $deslocamentoInicio . ' days');
        $fimGrade = $ultimo->modify('+' . $deslocamentoFim . ' days');

        $porDia = [];

        foreach ($eventos as $evento) {
            $porDia[$evento->data][] = $evento;
        }

        $semanas = [];
        $cursor = $inicioGrade;

        while ($cursor <= $fimGrade) {
            $dias = [];

            for ($i = 0; $i < 7; $i++) {
                $data = $cursor->format('Y-m-d');
                $foraMes = $cursor->format('Y-m') !== $mes;
                $doDia = $foraMes ? [] : ($porDia[$data] ?? []);
                $total = count($doDia);
                $rotulo = ($data === $hoje ? 'Hoje, ' : '')
                    . (int) $cursor->format('j')
                    . ' de '
                    . self::MESES[(int) $cursor->format('n')]
                    . ($foraMes ? ' (fora do mês)' : '')
                    . ', '
                    . $total
                    . ' '
                    . ($total === 1 ? 'compromisso' : 'compromissos');

                $dias[] = [
                    'data' => $data,
                    'dia' => (int) $cursor->format('j'),
                    'fora_mes' => $foraMes,
                    'hoje' => $data === $hoje,
                    'total' => $total,
                    'eventos' => $doDia,
                    'aria_label' => $rotulo,
                ];

                $cursor = $cursor->modify('+1 day');
            }

            $semanas[] = [
                'label' => 'Semana de '
                    . (new DateTimeImmutable($dias[0]['data'] . ' 00:00:00', $fuso))->format('d/m')
                    . ' a '
                    . (new DateTimeImmutable($dias[6]['data'] . ' 00:00:00', $fuso))->format('d/m'),
                'dias' => $dias,
            ];
        }

        $contagens = [];

        foreach ($porDia as $data => $lista) {
            $contagens[$data] = count($lista);
        }

        ksort($contagens);

        return [
            'semanas' => $semanas,
            'por_dia' => $contagens,
        ];
    }

    /**
     * Resolve o parâmetro `responsavel` conforme o papel.
     *
     * Colaborador sempre recebe o próprio id e não pode forjar o filtro.
     * Administrador tem o id validado contra os usuários ativos da conta;
     * qualquer valor inválido é ignorado (mostra todos).
     *
     * @param array<string, mixed> $input
     */
    private function resolverResponsavel(Usuario $usuario, array $input): ?int
    {
        if (!$usuario->isAdmin()) {
            return $usuario->id;
        }

        $raw = $input['responsavel'] ?? null;

        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);

        if (preg_match('/^\d+$/', $raw) !== 1) {
            return null;
        }

        $id = (int) $raw;

        return $this->repository->responsavelAtivo($id, $usuario->contaId)
            ? $id
            : null;
    }

    /**
     * @param array<string, string> $errors
     */
    private function mesSolicitado(
        mixed $raw,
        DateTimeImmutable $agora,
        array &$errors
    ): string {
        $atual = $agora->format('Y-m');

        if ($raw === null || $raw === '') {
            return $atual;
        }

        if (!is_string($raw)) {
            $errors['mes'] = 'Mês inválido.';

            return $atual;
        }

        $mes = trim($raw);

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) !== 1) {
            $errors['mes'] = 'Mês inválido.';

            return $atual;
        }

        $ano = (int) substr($mes, 0, 4);

        if ($ano < 2000 || $ano > ((int) $agora->format('Y') + 1)) {
            $errors['mes'] = 'Mês fora do intervalo permitido.';

            return $atual;
        }

        return $mes;
    }

    private function mesPermitido(string $mes, DateTimeImmutable $agora): bool
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) !== 1) {
            return false;
        }

        $ano = (int) substr($mes, 0, 4);

        return $ano >= 2000 && $ano <= ((int) $agora->format('Y') + 1);
    }

    /**
     * @param array{mes:string,inicio:string,fim:string,hoje:string} $periodo
     * @param array<int, AgendaEvento> $eventos
     */
    private function resolverDia(mixed $raw, array $periodo, array $eventos): string
    {
        $fuso = new DateTimeZone(self::FUSO);

        if (is_string($raw) && trim($raw) !== '') {
            $dia = trim($raw);
            $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dia, $fuso);

            if ($data instanceof DateTimeImmutable
                && $data->format('Y-m-d') === $dia
                && $data->format('Y-m') === $periodo['mes']) {
                return $dia;
            }
        }

        if ($periodo['mes'] === substr($periodo['hoje'], 0, 7)) {
            return $periodo['hoje'];
        }

        foreach ($eventos as $evento) {
            if ($evento->data !== '' && str_starts_with($evento->data, $periodo['mes'])) {
                return $evento->data;
            }
        }

        return $periodo['inicio'];
    }

    private function labelMes(string $mes): string
    {
        $data = new DateTimeImmutable($mes . '-01 00:00:00', new DateTimeZone(self::FUSO));

        return ucfirst(self::MESES[(int) $data->format('n')])
            . ' de '
            . $data->format('Y');
    }

    private function labelDia(string $dia): string
    {
        $data = new DateTimeImmutable($dia . ' 00:00:00', new DateTimeZone(self::FUSO));

        return (int) $data->format('j')
            . ' de '
            . self::MESES[(int) $data->format('n')]
            . ' de '
            . $data->format('Y');
    }
}
