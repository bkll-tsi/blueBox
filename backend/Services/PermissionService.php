<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Usuario;
use App\Support\Auth;

/**
 * Matriz única de permissões efetivas por papel.
 *
 * As flags de equipe são capacidades globais do colaborador: editar alcança
 * qualquer recurso de negócio que participe da edição (inclusive a proposta),
 * excluir alcança as ações de exclusão do negócio e fechar alcança o desfecho.
 * A tela apenas reflete a capacidade; a autorização é sempre refeita no servidor.
 */
final class PermissionService
{
    public const MSG_NEGADA = 'Você não tem permissão para esta ação.';

    public static function can(Usuario $usuario, string $acao): bool
    {
        if ($usuario->isAdmin()) {
            return true;
        }

        return match ($acao) {
            'negocio.criar',
            'negocio.mover',
            'cliente.ler',
            'servico.ler',
            'relatorio.operacional',
            'tarefa.criar',
            'tarefa.editar',
            'tarefa.excluir',
            'documento.enviar',
            'documento.baixar',
            'interacao.criar',
            'pessoa.criar' => true,
            'negocio.editar' => $usuario->podeEditarNegocio,
            'negocio.excluir' => $usuario->podeExcluirNegocio,
            'negocio.fechar' => $usuario->podeFecharNegocio,
            'proposta.gerenciar' => $usuario->podeEditarNegocio,
            default => false,
        };
    }

    public static function authorize(string $acao): void
    {
        $usuario = Auth::user();

        if ($usuario === null || !self::can($usuario, $acao)) {
            abort(403, self::MSG_NEGADA);
        }
    }
}
