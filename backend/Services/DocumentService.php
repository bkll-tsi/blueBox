<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Documento;
use App\Models\Usuario;
use App\Repositories\DocumentoRepository;
use App\Repositories\NegocioRepository;
use App\Support\History;
use App\Support\Logger;
use App\Validation\UploadValidator;
use PDO;
use Throwable;

/**
 * Casos de uso dos documentos do negócio (TASK-14).
 *
 * O arquivo só é movido para `storage/uploads/{conta}/{negocio}` depois de
 * validado. Se o INSERT dos metadados falhar, o arquivo é removido. O caminho
 * absoluto nunca sai deste service nem é gravado em log.
 */
final class DocumentService
{
    public const MSG_NEGOCIO_NAO_ENCONTRADO = 'Negócio não encontrado.';
    public const MSG_NAO_ENCONTRADO = 'Documento não encontrado.';
    public const MSG_ARQUIVO_INDISPONIVEL = 'Arquivo indisponível.';
    public const MSG_VINCULO = 'Você só pode excluir arquivos que enviou.';
    public const MSG_ENVIADO = 'Documento enviado.';
    public const MSG_EXCLUIDO = 'Documento excluído.';
    public const MSG_FALHA_ENVIO = 'Não foi possível enviar o documento. Tente novamente.';
    public const MSG_FALHA_EXCLUSAO = 'Não foi possível excluir o documento. Tente novamente.';
    public const MSG_MAXIMO = 'Arquivo acima de 5 MB.';
    public const MSG_LINK = 'Informe um link válido.';

    private PDO $pdo;

    private DocumentoRepository $documentos;

    private NegocioRepository $negocios;

    public function __construct(
        ?PDO $pdo = null,
        ?DocumentoRepository $documentos = null,
        ?NegocioRepository $negocios = null
    ) {
        $this->pdo = $pdo ?? Database::pdo();
        $this->documentos = $documentos ?? new DocumentoRepository($this->pdo);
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
     * @return array<int, Documento>
     */
    public function listar(int $negocioId, int $contaId): array
    {
        return $this->documentos->listByNegocio($negocioId, $contaId);
    }

    public function buscar(int $id, int $negocioId, int $contaId): ?Documento
    {
        return $this->documentos->find($id, $negocioId, $contaId);
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,documento?:Documento}
     */
    public function upload(
        int $contaId,
        int $negocioId,
        Usuario $ator,
        mixed $arquivo,
        mixed $link = null,
        mixed $nomeExibicao = null,
        mixed $tipoDocumento = null,
        mixed $tipoDocumentoNome = null
    ): array {
        if (!PermissionService::can($ator, 'documento.enviar')) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        if (!$this->negocioPertenceConta($negocioId, $contaId)) {
            return $this->falha('not_found', self::MSG_NEGOCIO_NAO_ENCONTRADO);
        }

        $tipo = is_string($tipoDocumento)
            ? mb_strtolower(trim($tipoDocumento), 'UTF-8')
            : 'outro';

        if (!isset(Documento::TIPOS[$tipo])) {
            $tipo = 'outro';
        }

        $tipoNome = $tipo === 'outro' ? $this->texto($tipoDocumentoNome, 80) : null;
        $nomeExibicao = $this->texto($nomeExibicao, 255);
        $link = $this->texto($link, 2048);
        $linkValido = $link !== null && $this->linkValido($link);

        if ($link !== null && !$linkValido) {
            return $this->falha('validacao', self::MSG_LINK, ['link' => self::MSG_LINK]);
        }

        $validacao = UploadValidator::validate($arquivo);
        $usarLink = $linkValido && $validacao['ok'] !== true;

        if ($validacao['ok'] !== true && !$usarLink) {
            return $this->falha(
                'validacao',
                $validacao['message'],
                ['arquivo' => $validacao['message']]
            );
        }

        if ($validacao['ok'] !== true && $validacao['code'] !== 'ausente') {
            return $this->falha(
                'validacao',
                $validacao['message'],
                ['arquivo' => $validacao['message']]
            );
        }

        $destino = null;
        $nomeArmazenado = '';
        $caminho = '';
        $mime = 'text/uri-list';
        $extensao = '';
        $tamanho = 0;
        $nomeOriginal = 'Link';

        if ($usarLink) {
            $nomeArmazenado = bin2hex(random_bytes(16)) . '.link';
            $nomeOriginal = mb_substr($nomeExibicao ?? 'Link', 0, 255, 'UTF-8');
        } else {
            $extensao = (string) $validacao['extensao'];
            $nomeArmazenado = bin2hex(random_bytes(16)) . '.' . $extensao;
            $diretorio = $this->diretorioDocumento($contaId, $negocioId);

            if (!is_dir($diretorio) && !mkdir($diretorio, 0775, true) && !is_dir($diretorio)) {
                Logger::app('Falha ao criar diretório de documentos.', [
                    'conta_id' => $contaId,
                    'negocio_id' => $negocioId,
                ]);

                return $this->falha('erro', self::MSG_FALHA_ENVIO);
            }

            $destino = $diretorio . DIRECTORY_SEPARATOR . $nomeArmazenado;
            $tmpName = (string) $validacao['tmp_name'];

            if (!move_uploaded_file($tmpName, $destino)) {
                Logger::app('Falha ao mover upload de documento.', [
                    'conta_id' => $contaId,
                    'negocio_id' => $negocioId,
                    'usuario_id' => $ator->id,
                ]);

                return $this->falha('upload', UploadValidator::MSG_FALHA, [
                    'arquivo' => UploadValidator::MSG_FALHA,
                ]);
            }

            $caminho = 'uploads/' . $contaId . '/' . $negocioId . '/' . $nomeArmazenado;
            $mime = (string) $validacao['mime'];
            $tamanho = (int) $validacao['tamanho'];
            $nomeOriginal = (string) $validacao['nome_original'];
        }

        $documento = null;

        try {
            $this->pdo->beginTransaction();

            $id = $this->documentos->create(
                $contaId,
                $negocioId,
                $nomeOriginal,
                $nomeExibicao,
                $nomeArmazenado,
                $caminho,
                $mime,
                $extensao,
                $tipo,
                $tipoNome,
                $usarLink ? $link : null,
                $tamanho,
                $ator->id
            );

            $documento = $this->documentos->find($id, $negocioId, $contaId);

            if ($documento === null) {
                throw new \RuntimeException('Documento criado não encontrado.');
            }

            History::log(
                $negocioId,
                'documento',
                'Documento enviado: ' . $documento->titulo(),
                ['documento_id' => $documento->id]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($destino !== null && is_file($destino)) {
                @unlink($destino);
            }

            Logger::app('Falha ao registrar documento.', [
                'conta_id' => $contaId,
                'negocio_id' => $negocioId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_ENVIO);
        }

        Logger::app('Documento enviado.', [
            'documento_id' => $documento->id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'enviado',
            'message' => self::MSG_ENVIADO,
            'errors' => [],
            'documento' => $documento,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>,documento?:Documento,path?:string}
     */
    public function download(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        if (!PermissionService::can($ator, 'documento.baixar')) {
            return $this->falha('forbidden', PermissionService::MSG_NEGADA);
        }

        $documento = $this->documentos->find($id, $negocioId, $contaId);

        if ($documento === null) {
            return $this->falha('not_found', self::MSG_ARQUIVO_INDISPONIVEL);
        }

        $caminho = $this->caminhoAbsoluto($documento);

        if ($caminho === null) {
            Logger::security('Arquivo de documento indisponível ou fora da base.', [
                'documento_id' => $id,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
            ]);

            return $this->falha('not_found', self::MSG_ARQUIVO_INDISPONIVEL);
        }

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => '',
            'errors' => [],
            'documento' => $documento,
            'path' => $caminho,
        ];
    }

    /**
     * @return array{ok:bool,code:string,message:string,errors:array<string,string>}
     */
    public function destroy(int $id, int $negocioId, int $contaId, Usuario $ator): array
    {
        $documento = null;

        $this->pdo->beginTransaction();

        try {
            $travado = $this->documentos->find($id, $negocioId, $contaId, false, true);

            if ($travado === null) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            if (!$ator->isAdmin() && $travado->enviadoPor !== $ator->id) {
                return $this->abortar('forbidden', self::MSG_VINCULO);
            }

            if (!$this->documentos->softDelete($id, $negocioId, $contaId)) {
                return $this->abortar('not_found', self::MSG_NAO_ENCONTRADO);
            }

            History::log(
                $negocioId,
                'documento',
                'Documento excluído: ' . $travado->nomeOriginal,
                ['documento_id' => $id]
            );

            $documento = $travado;

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            Logger::app('Falha ao excluir documento.', [
                'documento_id' => $id,
                'negocio_id' => $negocioId,
                'conta_id' => $contaId,
                'usuario_id' => $ator->id,
                'erro' => $e->getMessage(),
            ]);

            return $this->falha('erro', self::MSG_FALHA_EXCLUSAO);
        }

        if ($documento !== null) {
            $caminho = $this->caminhoAbsoluto($documento);

            if ($caminho !== null && !@unlink($caminho)) {
                // O metadado soft-deleted permanece para auditoria.
                Logger::app('Falha ao remover arquivo físico de documento.', [
                    'documento_id' => $documento->id,
                    'negocio_id' => $negocioId,
                    'conta_id' => $contaId,
                ]);
            }
        }

        Logger::app('Documento excluído.', [
            'documento_id' => $id,
            'negocio_id' => $negocioId,
            'conta_id' => $contaId,
            'usuario_id' => $ator->id,
        ]);

        return [
            'ok' => true,
            'code' => 'excluido',
            'message' => self::MSG_EXCLUIDO,
            'errors' => [],
        ];
    }

    private function diretorioDocumento(int $contaId, int $negocioId): string
    {
        return BASE_PATH . '/storage/uploads/' . $contaId . '/' . $negocioId;
    }

    private function caminhoAbsoluto(Documento $documento): ?string
    {
        $diretorio = $this->diretorioDocumento($documento->contaId, $documento->negocioId);
        $base = realpath($diretorio);

        if ($base === false || !is_dir($base)) {
            return null;
        }

        $candidato = BASE_PATH . '/storage/' . ltrim($documento->caminho, '/\\');
        $arquivo = realpath($candidato);

        if ($arquivo === false || !is_file($arquivo)) {
            return null;
        }

        $baseNormalizada = rtrim(str_replace('\\', '/', $base), '/') . '/';
        $arquivoNormalizado = str_replace('\\', '/', $arquivo);

        if (!str_starts_with($arquivoNormalizado, $baseNormalizada)) {
            return null;
        }

        if (basename($arquivoNormalizado) !== $documento->nomeArmazenado) {
            return null;
        }

        return $arquivo;
    }

    private function texto(mixed $valor, int $limite): ?string
    {
        if (!is_string($valor)) {
            return null;
        }

        $texto = trim($valor);

        if ($texto === '') {
            return null;
        }

        return mb_substr($texto, 0, $limite, 'UTF-8');
    }

    private function linkValido(string $link): bool
    {
        if (filter_var($link, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $partes = parse_url($link);

        if (!is_array($partes)) {
            return false;
        }

        $esquema = mb_strtolower((string) ($partes['scheme'] ?? ''), 'UTF-8');

        return in_array($esquema, ['http', 'https'], true)
            && is_string($partes['host'] ?? null)
            && $partes['host'] !== '';
    }

    /**
     * @param array<string, string> $errors
     * @return array{ok:false,code:string,message:string,errors:array<string,string>}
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
     * @return array{ok:false,code:string,message:string,errors:array<string,string>}
     */
    private function abortar(string $code, string $message, array $errors = []): array
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return $this->falha($code, $message, $errors);
    }
}
