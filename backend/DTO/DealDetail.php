<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\Negocio;
use DateTimeImmutable;

/**
 * Leitura consolidada do detalhe do negócio.
 *
 * O DTO reutiliza `NegocioOperacional`, que aplica a whitelist por papel e
 * mantém as chaves financeiras fora do colaborador. O score e o resumo são
 * determinísticos e não recebem nem usam o valor do negócio.
 */
final readonly class DealDetail
{
    /**
     * @param array{titulo:string,prazo:?DateTimeImmutable,atrasada:bool}|null $proximaTarefa
     */
    public function __construct(
        public NegocioOperacional $negocio,
        public ?string $clienteEmail,
        public ?string $clienteTelefone,
        public int $score,
        public string $saudeLabel,
        public string $saudeTom,
        public string $resumo,
        public ?DateTimeImmutable $ultimaInteracao,
        public ?array $proximaTarefa,
        public int $pessoasTotal,
        public ?string $pessoaPrincipal,
        public bool $podeEditar,
    ) {}

    /**
     * @param array{titulo:string,prazo:?DateTimeImmutable,atrasada:bool}|null $proximaTarefa
     * @param array{email:?string,telefone:?string} $contato
     */
    public static function fromNegocio(
        Negocio $negocio,
        bool $admin,
        int $score,
        string $saudeLabel,
        string $saudeTom,
        string $resumo,
        ?DateTimeImmutable $ultimaInteracao,
        ?array $proximaTarefa,
        int $pessoasTotal,
        ?string $pessoaPrincipal,
        bool $podeEditar,
        array $contato
    ): self {
        return new self(
            negocio: NegocioOperacional::fromNegocio($negocio, $admin),
            clienteEmail: $contato['email'] ?? null,
            clienteTelefone: $contato['telefone'] ?? null,
            score: max(0, min(100, $score)),
            saudeLabel: $saudeLabel,
            saudeTom: $saudeTom,
            resumo: $resumo,
            ultimaInteracao: $ultimaInteracao,
            proximaTarefa: $proximaTarefa,
            pessoasTotal: max(0, $pessoasTotal),
            pessoaPrincipal: $pessoaPrincipal,
            podeEditar: $podeEditar,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $incluirValor = false): array
    {
        $data = $this->negocio->toArray($incluirValor);
        $data['cliente_email'] = $this->clienteEmail;
        $data['cliente_telefone'] = $this->clienteTelefone;
        $data['score'] = $this->score;
        $data['saude_label'] = $this->saudeLabel;
        $data['saude_tom'] = $this->saudeTom;
        $data['resumo'] = $this->resumo;
        $data['ultima_interacao'] = $this->ultimaInteracao?->format('Y-m-d H:i:s');
        $data['proxima_tarefa'] = $this->proximaTarefa !== null
            ? [
                'titulo' => $this->proximaTarefa['titulo'] ?? '',
                'prazo' => isset($this->proximaTarefa['prazo']) && $this->proximaTarefa['prazo'] instanceof DateTimeImmutable
                    ? $this->proximaTarefa['prazo']->format('Y-m-d H:i:s')
                    : null,
                'atrasada' => (bool) ($this->proximaTarefa['atrasada'] ?? false),
            ]
            : null;
        $data['pessoas_total'] = $this->pessoasTotal;
        $data['pessoa_principal'] = $this->pessoaPrincipal;
        $data['pode_editar'] = $this->podeEditar;

        return $data;
    }
}
