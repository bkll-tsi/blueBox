<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Tarefa;
use App\Models\Usuario;
use App\Repositories\NegocioRepository;
use App\Repositories\TarefaRepository;
use App\Support\History;
use App\Support\Logger;
use App\Support\Str;
use App\Validation\Validator;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Regras de caso de uso das tarefas do negócio.
 *
 * Toda consulta é escopada por conta e negócio. A edição/cancelamento exige
 * vínculo (criador ou administrador); a conclusão também aceita o responsável.
 * As transições de status e a edição gravam histórico na mesma transação.
 */
final class TaskService
{
    public const MSG_TITULO = 'Informe o título da tarefa.';
    public const MSG_DESCRICAO = 'Descrição muito longa.';
    public const MSG_PRAZO = 'Informe um prazo válido.';
    public const MSG_RESPONSAVEL = 'Selecione um responsável válido.';
    public const MSG_STATUS = 'Status inválido.';
    public const MSG_NAO_ENCONTRADO = 'Tarefa não encontrada.';
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_VINCULO = 'Você só pode alterar tarefas que criou.';
    public const MSG_CRIADA = 'Tarefa criada.';
    public const MSG_ATUALIZADA = 'Tarefa atualizada.';
    public const MSG_CONCLUIDA = 'Tarefa concluída.';
    public const MSG_REABERTA = 'Tarefa reaberta.';
    public const MSG_CANCELADA = 'Tarefa cancelada.';
    public const MSG_EXCLUIDA = 'Tarefa excluída.';

    private PDO $pdo;

    private TarefaRepository $tarefas;

    private NegocioRepository $negocios;

    public function __construct(
        ?PDO $pdo = null,
        ?TarefaRepository $tarefas = null,
        ?NegocioRepository $negocios = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->tarefas = $tarefas ?? new TarefaRepository($this->pdo);
        $this->negocios = $negocios ?? new NegocioRepository($this->pdo);
    }

    public function negocioPertenceConta(int $negocioId, int $contaId): bool
    {
        if ($negocioId <= 0 || $contaId <= 0) {
            return false;
        }

        return $this->negocios->find($negocioId, $contaId, false, false) !== null;
    }

    /**
     * @return array{tarefas:array<int, Tarefa>,pendentes:int,atrasadas:int}
     */
    public function listar(int $negocioId, int $contaId): array
    {
        $tarefas = $this->tarefas->listByNegocio($negocioId, $contaId);
        $agora = new DateTimeImmutable();
        $pendentes = 0;
        $atrasadas = 0;

        foreach ($tarefas as $tarefa) {
            if ($tarefa->estaPendente()) {
                $pendentes++;
            }

            if ($tarefa->estaAtrasada($agora)) {
                $atrasadas++;
            }
        }

        return [
            'tarefas' => $tarefas,
            'pendentes' => $pendentes,
            'atrasadas' => $atrasadas,
        ];
    }

    /**
     * @return array<int, Usuario>
     */
    public function opcoes(int $contaId): array
    {
        return $this->negocios->responsaveisAtivos($contaId);
    }

    public function buscar(int $id, int $negocioId, int $contaId): ?Tarefa
    {
        return $this->tarefas->find($id, $negocioId, $contaId);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    public function criar(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $titulo,
        mixed $descricao,
        mixed $prazo,
        mixed $responsavelId,
        mixed $status = Tarefa::STATUS_PENDENTE
    ): array {
        if (!PermissionService::can($ator, 'tarefa.criar')) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        if (!$this->negocioPertenceConta($negocioId, $contaId)) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $statusNormalizado = is_string($status) ? trim($status) : Tarefa::STATUS_PENDENTE;
        $preparado = $this->prepararDados(
            $contaId,
            $ator,
            $titulo,
            $descricao,
            $prazo,
            $responsavelId,
            $statusNormalizado
        );

        if ($preparado['errors'] !== []) {
            return $this->falha('validacao', (string) reset($preparado['errors']), $preparado['errors']);
        }

        $dados = $preparado['dados'];
        $tarefa = null;

        $this->pdo->beginTransaction();

        try {
            $id = $this->tarefas->create(
                $contaId,
                $negocioId,
                $dados['titulo'],
                $dados['descricao'],
                $dados['prazo']?->format('Y-m-d H:i:s'),
                $dados['status'],
                $dados['responsavel_id'],
                $ator->id
            );

            if ($dados['status'] === Tarefa::STATUS_CONCLUIDA) {
                $this->tarefas->updateStatus(
                    $id,
                    $negocioId,
                    $contaId,
                    Tarefa::STATUS_CONCLUIDA,
                    (new DateTimeImmutable())->format('Y-m-d H:i:s')
                );
            }

            $tarefa = $this->tarefas->find($id, $negocioId, $contaId);

            if ($tarefa === null) {
                throw new \RuntimeException('Tarefa criada não encontrada.');
            }

            History::log(
                $negocioId,
                'tarefa',
                'Tarefa criada: ' . $dados['titulo'],
                ['tarefa_id' => $tarefa->id]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao criar tarefa.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível criar a tarefa. Tente novamente.');
        }

        Logger::app('Tarefa criada.', [
            'tarefa_id' => $tarefa->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'criada',
            'message' => self::MSG_CRIADA,
            'errors' => [],
            'tarefa' => $tarefa,
        ];
    }

    /**
     * Edição de título, descrição, prazo e responsável.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    public function atualizar(
        int $id,
        int $negocioId,
        int $contaId,
        Usuario $ator,
        mixed $titulo,
        mixed $descricao,
        mixed $prazo,
        mixed $responsavelId,
        mixed $status = null
    ): array {
        $tarefa = null;

        $this->pdo->beginTransaction();

        try {
            $travada = $this->tarefas->find($id, $negocioId, $contaId, true);

            if ($travada === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$this->podeEditar($travada, $ator)) {
                return $this->abortar('forbidden', self::MSG_VINCULO);
            }

            $statusFinal = $travada->status;
            if (is_string($status) && trim($status) !== '') {
                $statusFinal = trim($status);
            }

            $preparado = $this->prepararDados(
                $contaId,
                $ator,
                $titulo,
                $descricao,
                $prazo,
                $responsavelId,
                $statusFinal
            );

            if ($preparado['errors'] !== []) {
                return $this->abortar(
                    'validacao',
                    (string) reset($preparado['errors']),
                    $preparado['errors']
                );
            }

            $dados = $preparado['dados'];

            $this->tarefas->update(
                $id,
                $negocioId,
                $contaId,
                $dados['titulo'],
                $dados['descricao'],
                $dados['prazo']?->format('Y-m-d H:i:s'),
                $dados['responsavel_id']
            );

            $transicao = $this->aplicarTransicaoStatus(
                $travada,
                $dados['status'],
                $id,
                $negocioId,
                $contaId
            );

            if ($transicao === null) {
                return $this->abortar('validacao', self::MSG_STATUS, ['status' => self::MSG_STATUS]);
            }

            History::log(
                $negocioId,
                'tarefa',
                'Tarefa atualizada: ' . $dados['titulo'],
                ['tarefa_id' => $id]
            );

            if ($transicao !== '') {
                History::log(
                    $negocioId,
                    'tarefa',
                    $transicao . ': ' . $dados['titulo'],
                    ['tarefa_id' => $id]
                );
            }

            $tarefa = $this->tarefas->find($id, $negocioId, $contaId);

            if ($tarefa === null) {
                throw new \RuntimeException('Tarefa atualizada não encontrada.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao atualizar tarefa.', [
                'tarefa_id' => $id,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível atualizar a tarefa. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => 'atualizada',
            'message' => self::MSG_ATUALIZADA,
            'errors' => [],
            'tarefa' => $tarefa,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    public function concluir(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        return $this->transicionar(
            $id,
            $negocioId,
            $contaId,
            $ator,
            Tarefa::STATUS_CONCLUIDA,
            self::MSG_CONCLUIDA,
            true
        );
    }

    /**
     * Reabrir é uma edição: criador ou administrador.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    public function reabrir(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        return $this->transicionar(
            $id,
            $negocioId,
            $contaId,
            $ator,
            Tarefa::STATUS_PENDENTE,
            self::MSG_REABERTA,
            false
        );
    }

    /**
     * Cancelamento lógico (a tarefa permanece listada).
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    public function cancelar(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        if (!PermissionService::can($ator, 'tarefa.excluir')) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        return $this->transicionar(
            $id,
            $negocioId,
            $contaId,
            $ator,
            Tarefa::STATUS_CANCELADA,
            self::MSG_CANCELADA,
            false
        );
    }

    /**
     * Exclusão física: remove a tarefa do banco e os eventos dela no histórico.
     *
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function excluir(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        if (!PermissionService::can($ator, 'tarefa.excluir')) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        $this->pdo->beginTransaction();

        try {
            $travada = $this->tarefas->find($id, $negocioId, $contaId, true);

            if ($travada === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$this->podeEditar($travada, $ator)) {
                return $this->abortar('forbidden', self::MSG_VINCULO);
            }

            // O histórico da tarefa deixa de existir junto com o registro.
            History::deleteTask($negocioId, $contaId, $id);

            if (!$this->tarefas->delete($id, $negocioId, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir tarefa.', [
                'tarefa_id' => $id,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível excluir a tarefa. Tente novamente.');
        }

        Logger::app('Tarefa excluída.', [
            'tarefa_id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'excluida',
            'message' => self::MSG_EXCLUIDA,
            'errors' => [],
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    private function transicionar(
        int $id,
        int $negocioId,
        int $contaId,
        Usuario $ator,
        string $status,
        string $mensagem,
        bool $permiteResponsavel
    ): array {
        $tarefa = null;

        $this->pdo->beginTransaction();

        try {
            $travada = $this->tarefas->find($id, $negocioId, $contaId, true);

            if ($travada === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            $permitido = $this->podeEditar($travada, $ator)
                || ($permiteResponsavel && $travada->responsavelId === $ator->id);

            if (!$permitido) {
                return $this->abortar('forbidden', self::MSG_VINCULO);
            }

            $concluidoEm = $status === Tarefa::STATUS_CONCLUIDA
                ? (new DateTimeImmutable())->format('Y-m-d H:i:s')
                : null;

            $this->tarefas->updateStatus($id, $negocioId, $contaId, $status, $concluidoEm);

            History::log(
                $negocioId,
                'tarefa',
                $mensagem . ': ' . $travada->titulo,
                ['tarefa_id' => $id]
            );

            $tarefa = $this->tarefas->find($id, $negocioId, $contaId);

            if ($tarefa === null) {
                throw new \RuntimeException('Tarefa atualizada não encontrada.');
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao alterar status da tarefa.', [
                'tarefa_id' => $id,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'status' => $status,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', 'Não foi possível alterar a tarefa. Tente novamente.');
        }

        return [
            'ok' => true,
            'code' => $status,
            'message' => $mensagem,
            'errors' => [],
            'tarefa' => $tarefa,
        ];
    }

    /**
     * Aplica conclusão/reabertura/cancelamento quando o status editado muda.
     * Retorna a descrição do evento de histórico ou '' quando não muda, e null
     * quando o status está fora da lista permitida.
     */
    private function aplicarTransicaoStatus(
        Tarefa $atual,
        string $status,
        int $id,
        int $negocioId,
        int $contaId
    ): ?string {
        if (!in_array($status, Tarefa::STATUS_VALIDOS, true)) {
            return null;
        }

        if ($status === $atual->status) {
            return '';
        }

        if ($status === Tarefa::STATUS_CONCLUIDA) {
            $this->tarefas->updateStatus(
                $id,
                $negocioId,
                $contaId,
                $status,
                (new DateTimeImmutable())->format('Y-m-d H:i:s')
            );

            return 'Tarefa concluída';
        }

        if ($status === Tarefa::STATUS_CANCELADA) {
            $this->tarefas->cancel($id, $negocioId, $contaId);

            return 'Tarefa cancelada';
        }

        $this->tarefas->updateStatus($id, $negocioId, $contaId, $status, null);

        return 'Tarefa reaberta';
    }

    private function podeEditar(Tarefa $tarefa, Usuario $ator): bool
    {
        if (!PermissionService::can($ator, 'tarefa.editar')) {
            return false;
        }

        return $ator->isAdmin() || $tarefa->criadoPor === $ator->id;
    }

    /**
     * @return array{dados:array{titulo:string,descricao:?string,prazo:?DateTimeImmutable,status:string,responsavel_id:int},errors:array<string,string>}
     */
    private function prepararDados(
        int $contaId,
        Usuario $ator,
        mixed $titulo,
        mixed $descricao,
        mixed $prazo,
        mixed $responsavelId,
        string $status
    ): array {
        $titulo = Str::collapseSpaces(is_string($titulo) ? $titulo : '');
        $errors = Validator::validate(
            ['titulo' => $titulo],
            ['titulo' => 'required|min:3|max:160'],
            [
                'titulo.required' => self::MSG_TITULO,
                'titulo.min' => self::MSG_TITULO,
                'titulo.max' => self::MSG_TITULO,
            ]
        );

        $descricao = $this->textOrNull($descricao);
        if ($descricao !== null && mb_strlen($descricao, 'UTF-8') > 2000) {
            $errors['descricao'] = self::MSG_DESCRICAO;
        }

        $prazoNormalizado = $this->parsePrazo($prazo);
        if ($prazoNormalizado === false) {
            $errors['prazo'] = self::MSG_PRAZO;
            $prazoNormalizado = null;
        }

        $responsavel = $this->intId($responsavelId);
        if ($responsavel <= 0) {
            $responsavel = $ator->id;
        }

        if (!$this->negocios->responsavelAtivo($responsavel, $contaId)
            || (!$ator->isAdmin() && $responsavel !== $ator->id)) {
            $errors['responsavel_id'] = self::MSG_RESPONSAVEL;
        }

        if (!in_array($status, Tarefa::STATUS_VALIDOS, true)) {
            $errors['status'] = self::MSG_STATUS;
        }

        return [
            'dados' => [
                'titulo' => $titulo,
                'descricao' => $descricao,
                'prazo' => $prazoNormalizado instanceof DateTimeImmutable ? $prazoNormalizado : null,
                'status' => $status,
                'responsavel_id' => $responsavel,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @return DateTimeImmutable|false|null false = valor inválido, null = vazio
     */
    private function parsePrazo(mixed $valor): DateTimeImmutable|false|null
    {
        if ($valor instanceof DateTimeImmutable) {
            return $valor;
        }

        if (!is_string($valor)) {
            return null;
        }

        $texto = trim($valor);

        if ($texto === '') {
            return null;
        }

        foreach (['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d H:i:s', 'd/m/Y H:i'] as $formato) {
            $data = DateTimeImmutable::createFromFormat('!' . $formato, $texto);

            if ($data instanceof DateTimeImmutable && $data->format($formato) === $texto) {
                return $data;
            }
        }

        return false;
    }

    private function intId(mixed $valor): int
    {
        if (is_int($valor)) {
            return $valor > 0 ? $valor : 0;
        }

        if (!is_string($valor)) {
            return 0;
        }

        $id = filter_var(trim($valor), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $id === false ? 0 : (int) $id;
    }

    private function textOrNull(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }

        $texto = trim($valor);

        return $texto === '' ? null : $texto;
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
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

    /**
     * @param array<string, string> $errors
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,tarefa?:Tarefa}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
