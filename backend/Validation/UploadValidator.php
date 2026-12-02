<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Validação de upload de documentos (TASK-14).
 *
 * A extensão é apenas a primeira barreira: o MIME real é lido pelo `finfo` no
 * arquivo temporário. DOCX é um pacote ZIP e pode chegar como
 * `application/zip`; nesse caso a assinatura `PK` é conferida antes de aceitar.
 */
final class UploadValidator
{
    public const MAX_BYTES = 5_242_880;

    public const MSG_ARQUIVO_AUSENTE = 'Selecione um arquivo.';
    public const MSG_TAMANHO = 'Arquivo acima de 5 MB.';
    public const MSG_EXTENSAO = 'Tipo de arquivo não permitido.';
    public const MSG_MIME = 'Arquivo inválido.';
    public const MSG_FALHA = 'Falha no upload. Tente novamente.';

    public const MIME_DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** @var array<string, array<int, string>> */
    private const WHITELIST = [
        'pdf' => ['application/pdf'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'docx' => [self::MIME_DOCX],
    ];

    /**
     * @return array{
     *     ok:bool,
     *     code:string,
     *     message:string,
     *     nome_original?:string,
     *     extensao?:string,
     *     mime?:string,
     *     tamanho?:int,
     *     tmp_name?:string
     * }
     */
    public static function validate(mixed $file): array
    {
        if (!is_array($file)) {
            return self::falha('ausente', self::MSG_ARQUIVO_AUSENTE);
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return self::falha('ausente', self::MSG_ARQUIVO_AUSENTE);
        }

        if (!is_int($error) || $error !== UPLOAD_ERR_OK) {
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                return self::falha('tamanho', self::MSG_TAMANHO);
            }

            return self::falha('upload', self::MSG_FALHA);
        }

        $tamanho = $file['size'] ?? null;

        if (!is_int($tamanho) || $tamanho <= 0) {
            return self::falha('upload', self::MSG_FALHA);
        }

        if ($tamanho > self::MAX_BYTES) {
            return self::falha('tamanho', self::MSG_TAMANHO);
        }

        $tmpName = $file['tmp_name'] ?? null;
        $nomeOriginal = $file['name'] ?? null;

        if (!is_string($tmpName) || $tmpName === '' || !is_string($nomeOriginal) || $nomeOriginal === '') {
            return self::falha('upload', self::MSG_FALHA);
        }

        if (!is_uploaded_file($tmpName)) {
            return self::falha('upload', self::MSG_FALHA);
        }

        $nomeOriginal = basename(str_replace('\\', '/', trim($nomeOriginal)));
        $nomeOriginal = mb_substr($nomeOriginal, 0, 255, 'UTF-8');

        if ($nomeOriginal === '') {
            return self::falha('ausente', self::MSG_ARQUIVO_AUSENTE);
        }

        $extensao = mb_strtolower((string) pathinfo($nomeOriginal, PATHINFO_EXTENSION), 'UTF-8');

        if ($extensao === '' || !isset(self::WHITELIST[$extensao])) {
            return self::falha('extensao', self::MSG_EXTENSAO);
        }

        $mime = self::mimeReal($tmpName);

        if ($mime === null || !self::mimeAceito($extensao, $mime, $tmpName)) {
            return self::falha('mime', self::MSG_MIME);
        }

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => '',
            'nome_original' => $nomeOriginal,
            'extensao' => $extensao,
            'mime' => match ($extensao) {
                'jpg', 'jpeg' => 'image/jpeg',
                'docx' => self::MIME_DOCX,
                default => $mime,
            },
            'tamanho' => $tamanho,
            'tmp_name' => $tmpName,
        ];
    }

    private static function mimeReal(string $tmpName): ?string
    {
        if (!function_exists('finfo_open')) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return null;
        }

        $mime = finfo_file($finfo, $tmpName);
        finfo_close($finfo);

        return is_string($mime) && $mime !== '' ? mb_strtolower($mime, 'UTF-8') : null;
    }

    private static function mimeAceito(string $extensao, string $mime, string $tmpName): bool
    {
        if (in_array($mime, self::WHITELIST[$extensao], true)) {
            $mime = $extensao === 'docx' ? self::MIME_DOCX : $mime;

            return $mime === self::MIME_DOCX ? self::assinaturaZip($tmpName) : true;
        }

        // Alguns ambientes classificam o DOCX apenas como ZIP. A assinatura PK
        // garante que o pacote é um ZIP; a extensão já foi validada.
        return $extensao === 'docx'
            && $mime === 'application/zip'
            && self::assinaturaZip($tmpName);
    }

    private static function assinaturaZip(string $tmpName): bool
    {
        $handle = @fopen($tmpName, 'rb');

        if ($handle === false) {
            return false;
        }

        $assinatura = fread($handle, 2);
        fclose($handle);

        return $assinatura === 'PK';
    }

    /**
     * @return array{ok:false,code:string,message:string}
     */
    private static function falha(string $code, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
        ];
    }
}
