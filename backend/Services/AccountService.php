<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\DTO\SeatUsage;
use App\Models\Conta;
use App\Models\PorteHistorico;
use App\Repositories\ContaRepository;
use App\Support\Cnpj;
use App\Support\Enums;
use App\Support\Logger;
use App\Support\Str;
use DateTimeImmutable;
use PDO;
use PDOException;
use Throwable;

/**
 * Dados cadastrais, status e alteração de porte da conta autenticada.
 *
 * Toda operação é escopada pela conta recebida do controller (nunca do
 * request) e a alteração de porte roda em transação com o histórico.
 */
final class AccountService
{
    public const MSG_CONTA = 'Conta não encontrada.';
    public const MSG_DADOS_ATUALIZADOS = 'Dados da conta atualizados.';
    public const MSG_PORTE_INVALIDO = 'Selecione um porte válido.';
    public const MSG_REVALIDACAO = 'Confirme as três revalidações para alterar o porte.';
    public const MSG_ERRO = 'Não foi possível concluir a alteração. Tente novamente.';

    private PDO $pdo;

    private ContaRepository $contas;

    private SeatService $seats;

    public function __construct(
        ?PDO $pdo = null,
        ?ContaRepository $contas = null,
        ?SeatService $seats = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->contas = $contas ?? new ContaRepository($this->pdo);
        $this->seats = $seats ?? new SeatService($this->pdo, null, $this->contas);
    }

    public function conta(int $contaId): ?Conta
    {
        return $this->contas->find($contaId);
    }

    public function uso(int $contaId): SeatUsage
    {
        return $this->seats->uso($contaId);
    }

    /**
     * @return array<int, PorteHistorico>
     */
    public function historico(int $contaId): array
    {
        return $this->contas->historicoRecente($contaId);
    }

    /**
     * Atualiza apenas os dados cadastrais editáveis.
     *
     * @param array<string, mixed> $input
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,conta?:Conta}
     */
    public function atualizarDados(
        int $contaId,
        array $input,
        int $usuarioId = 0,
        string $ip = '0.0.0.0'
    ): array {
        $antes = $this->contas->find($contaId);

        if ($antes === null) {
            return $this->falha('not_found', self::MSG_CONTA);
        }

        $data = $this->normalizarDados($input);
        $errors = $this->validarDados($data, $contaId);

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        try {
            $this->contas->updateDados(
                $contaId,
                $data['nome_empresa'],
                $data['cnpj'],
                $data['segmento'],
                $data['cidade'],
                $data['uf'],
            );
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                $mensagem = 'Este CNPJ já está cadastrado.';

                return $this->falha('validacao', $mensagem, ['cnpj' => $mensagem]);
            }

            Logger::app('Falha ao atualizar dados da conta.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_ERRO);
        } catch (Throwable $e) {
            Logger::app('Falha ao atualizar dados da conta.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_ERRO);
        }

        $depois = $this->contas->find($contaId) ?? $antes;

        Logger::security('Dados da conta atualizados.', [
            'conta_id' => $contaId,
            'usuario_id' => $usuarioId,
            'antes' => $this->dadosAuditaveis($antes),
            'depois' => $this->dadosAuditaveis($depois),
            'campos_alterados' => $this->camposAlterados($antes, $depois),
            'ip' => $ip,
        ]);

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => self::MSG_DADOS_ATUALIZADOS,
            'errors' => [],
            'conta' => $depois,
        ];
    }

    /**
     * Altera o porte somente com as três revalidações e equipe dentro do novo limite.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,conta?:Conta,uso?:SeatUsage,limite?:int,remover?:int}
     */
    public function alterarPorte(
        int $contaId,
        mixed $porteInput,
        bool $revalidaDados,
        bool $revalidaFiscal,
        bool $revalidaFaturamento,
        int $usuarioId = 0,
        string $ip = '0.0.0.0'
    ): array {
        $novoPorte = strtoupper(trim(is_string($porteInput) ? $porteInput : ''));
        $errors = [];

        if (!in_array($novoPorte, Enums::portes(), true)) {
            $errors['porte'] = self::MSG_PORTE_INVALIDO;
        }

        if (!($revalidaDados && $revalidaFiscal && $revalidaFaturamento)) {
            $errors['revalidacao'] = self::MSG_REVALIDACAO;
        }

        if ($errors !== []) {
            return $this->falha('validacao', (string) reset($errors), $errors);
        }

        $this->pdo->beginTransaction();

        try {
            $conta = $this->contas->findForUpdate($contaId);

            if ($conta === null) {
                $this->pdo->rollBack();
                return $this->falha('not_found', self::MSG_CONTA);
            }

            if ($conta->porte === $novoPorte) {
                $this->pdo->rollBack();
                return $this->falha('validacao', self::MSG_PORTE_INVALIDO, ['porte' => self::MSG_PORTE_INVALIDO]);
            }

            $uso = $this->seats->uso($contaId);
            $novoLimite = SeatService::limitePorPorte($novoPorte, $conta->ramoAtividade);

            if ($novoLimite < 1) {
                $this->pdo->rollBack();
                return $this->falha('validacao', self::MSG_PORTE_INVALIDO, ['porte' => self::MSG_PORTE_INVALIDO]);
            }

            if ($uso->total > $novoLimite) {
                $remover = $uso->total - $novoLimite;
                $this->pdo->rollBack();

                $mensagem = 'Remova ' . $remover . ' colaborador(es) antes de reduzir o porte.';

                return [
                    'ok' => false,
                    'code' => 'limite',
                    'message' => $mensagem,
                    'errors' => ['limite' => $mensagem],
                    'remover' => $remover,
                    'uso' => $uso,
                    'limite' => $novoLimite,
                ];
            }

            $planoCodigo = match (true) {
                $conta->statusConta->isAtivo() => strtolower($novoPorte),
                $conta->statusConta->isTrial() => null,
                default => $conta->planoCodigo,
            };

            $this->contas->updatePorte($contaId, $novoPorte, $planoCodigo);
            $this->contas->registrarPorteHistorico(
                $contaId,
                $conta->porte,
                $novoPorte,
                $conta->ramoAtividade,
                $conta->ramoAtividade,
                $uso->ativos,
                $uso->pendentes,
                (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                $usuarioId > 0 ? $usuarioId : null,
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao alterar porte da conta.', [
                'conta_id' => $contaId,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_ERRO);
        }

        $depois = $this->contas->find($contaId) ?? $conta;

        Logger::security('Porte da conta alterado.', [
            'conta_id' => $contaId,
            'usuario_id' => $usuarioId,
            'porte_anterior' => $conta->porte,
            'porte_novo' => $novoPorte,
            'ramo' => $conta->ramoAtividade,
            'plano_anterior' => $conta->planoCodigo,
            'plano_novo' => $planoCodigo,
            'limite_anterior' => $uso->limite,
            'limite_novo' => $novoLimite,
            'usuarios_ativos' => $uso->ativos,
            'convites_pendentes' => $uso->pendentes,
            'ip' => $ip,
        ]);

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => 'Porte atualizado para ' . $novoPorte . ' (limite ' . $novoLimite . ').',
            'errors' => [],
            'conta' => $depois,
            'uso' => $uso,
            'limite' => $novoLimite,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{nome_empresa:string,cnpj:string,segmento:string,cidade:string,uf:string}
     */
    private function normalizarDados(array $input): array
    {
        return [
            'nome_empresa' => Str::collapseSpaces((string) ($input['nome_empresa'] ?? '')),
            'cnpj' => Cnpj::onlyDigits((string) ($input['cnpj'] ?? '')),
            'segmento' => Str::collapseSpaces((string) ($input['segmento'] ?? '')),
            'cidade' => Str::collapseSpaces((string) ($input['cidade'] ?? '')),
            'uf' => strtoupper(trim((string) ($input['uf'] ?? ''))),
        ];
    }

    /**
     * @param array{nome_empresa:string,cnpj:string,segmento:string,cidade:string,uf:string} $data
     * @return array<string, string>
     */
    private function validarDados(array $data, int $contaId): array
    {
        $errors = [];

        $nome = mb_strlen($data['nome_empresa'], 'UTF-8');
        if ($nome < 2 || $nome > 160) {
            $errors['nome_empresa'] = 'Informe o nome da empresa.';
        }

        if (!Cnpj::validate($data['cnpj'])) {
            $errors['cnpj'] = 'CNPJ inválido.';
        } elseif ($this->contas->cnpjExists($data['cnpj'], $contaId)) {
            $errors['cnpj'] = 'Este CNPJ já está cadastrado.';
        }

        $segmento = mb_strlen($data['segmento'], 'UTF-8');
        if ($segmento < 2 || $segmento > 80) {
            $errors['segmento'] = 'Informe o segmento.';
        }

        $cidade = mb_strlen($data['cidade'], 'UTF-8');
        if ($cidade < 2 || $cidade > 120) {
            $errors['cidade'] = 'Informe a cidade.';
        }

        if (!Enums::isUf($data['uf'])) {
            $errors['uf'] = 'Selecione a UF.';
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private function dadosAuditaveis(Conta $conta): array
    {
        return [
            'nome_empresa' => $conta->nomeEmpresa,
            'cnpj' => $this->mascararCnpj($conta->cnpj),
            'segmento' => $conta->segmento,
            'cidade' => $conta->cidade,
            'uf' => $conta->uf,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function camposAlterados(Conta $antes, Conta $depois): array
    {
        $campos = [
            'nome_empresa' => [$antes->nomeEmpresa, $depois->nomeEmpresa],
            'cnpj' => [$antes->cnpj, $depois->cnpj],
            'segmento' => [$antes->segmento, $depois->segmento],
            'cidade' => [$antes->cidade, $depois->cidade],
            'uf' => [$antes->uf, $depois->uf],
        ];

        $alterados = [];
        foreach ($campos as $campo => [$valorAntes, $valorDepois]) {
            if ($valorAntes !== $valorDepois) {
                $alterados[] = $campo;
            }
        }

        return $alterados;
    }

    private function mascararCnpj(string $cnpj): string
    {
        $digits = Cnpj::onlyDigits($cnpj);

        if (strlen($digits) !== 14) {
            return '—';
        }

        return substr($digits, 0, 2) . '.***.***/****-' . substr($digits, 12, 2);
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    private function falha(string $code, string $message, array $errors = []): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
