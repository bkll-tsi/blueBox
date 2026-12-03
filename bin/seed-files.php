<?php

declare(strict_types=1);

use App\Support\Logger;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

/**
 * Destinos fixos dos arquivos de demonstração.
 *
 * @return array<int, array{relative:string, absolute:string, tipo:string, assinatura:string}>
 */
function seed_demo_file_definitions(): array
{
    $base = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__)) . '/storage/uploads';

    return [
        [
            'relative' => '1/6/demo_doc_0001.pdf',
            'absolute' => $base . '/1/6/demo_doc_0001.pdf',
            'tipo' => 'pdf',
            'assinatura' => '%PDF-',
        ],
        [
            'relative' => '1/9/demo_doc_0002.docx',
            'absolute' => $base . '/1/9/demo_doc_0002.docx',
            'tipo' => 'docx',
            'assinatura' => 'PK',
        ],
    ];
}

function seed_demo_ensure_directory(string $diretorio): void
{
    if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
        throw new RuntimeException('Sem permissão em storage/uploads.');
    }

    @chmod($diretorio, 0755);
}

/**
 * PDF 1.4 mínimo, com offsets de xref calculados a partir do conteúdo real.
 */
function seed_demo_pdf_bytes(): string
{
    $conteudo = "BT\n/F1 12 Tf\n72 770 Td\n(Briefing de demonstracao - Blue Box) Tj\nET\n";

    $objetos = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
            . '/Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => '<< /Length ' . strlen($conteudo) . " >>\nstream\n" . $conteudo . 'endstream',
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0 => 0];

    foreach ($objetos as $numero => $objeto) {
        $offsets[$numero] = strlen($pdf);
        $pdf .= $numero . " 0 obj\n" . $objeto . "\nendobj\n";
    }

    $xref = strlen($pdf);
    $total = count($objetos) + 1;

    $pdf .= "xref\n0 " . $total . "\n";
    $pdf .= "0000000000 65535 f \n";

    for ($i = 1; $i <= count($objetos); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }

    $pdf .= "trailer\n<< /Size " . $total . " /Root 1 0 R >>\n";
    $pdf .= "startxref\n" . $xref . "\n%%EOF\n";

    return $pdf;
}

/**
 * @return array<string, string>
 */
function seed_demo_docx_parts(): array
{
    $contentTypes = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML;

    $rels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;

    $document = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    <w:p>
      <w:r>
        <w:t>Briefing de demonstração — Blue Box</w:t>
      </w:r>
    </w:p>
    <w:sectPr>
      <w:pgSz w:w="11906" w:h="16838"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;

    return [
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $rels,
        'word/document.xml' => $document,
    ];
}

/**
 * ZIP sem compressão usado como fallback quando a extensão ZipArchive não está
 * carregada. Produz um pacote OPC válido para o DOCX mínimo.
 *
 * @param array<string, string> $arquivos
 */
function seed_demo_zip_bytes(array $arquivos): string
{
    $agora = getdate();
    $hora = (($agora['hours'] & 0x1F) << 11)
        | (($agora['minutes'] & 0x3F) << 5)
        | ((int) floor($agora['seconds'] / 2) & 0x1F);
    $data = ((max(1980, (int) $agora['year']) - 1980) << 9)
        | (($agora['mon'] & 0x0F) << 5)
        | ($agora['mday'] & 0x1F);

    $locais = '';
    $central = '';

    foreach ($arquivos as $nome => $conteudo) {
        $nome = str_replace('\\', '/', $nome);
        $tamanho = strlen($conteudo);
        $crc = crc32($conteudo);
        $offset = strlen($locais);

        $locais .= pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0,
            0,
            $hora,
            $data,
            $crc,
            $tamanho,
            $tamanho,
            strlen($nome),
            0
        ) . $nome . $conteudo;

        $central .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50,
            20,
            20,
            0,
            0,
            $hora,
            $data,
            $crc,
            $tamanho,
            $tamanho,
            strlen($nome),
            0,
            0,
            0,
            0,
            0,
            $offset
        ) . $nome;
    }

    $fim = pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        count($arquivos),
        count($arquivos),
        strlen($central),
        strlen($locais),
        0
    );

    return $locais . $central . $fim;
}

function seed_demo_docx_bytes(): string
{
    $arquivos = seed_demo_docx_parts();

    if (class_exists(ZipArchive::class)) {
        $temporario = tempnam(sys_get_temp_dir(), 'bluebox-docx-');

        if ($temporario !== false) {
            try {
                $zip = new ZipArchive();

                if ($zip->open($temporario, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    $adicionouTudo = true;

                    foreach ($arquivos as $nome => $conteudo) {
                        if (!$zip->addFromString($nome, $conteudo)) {
                            $adicionouTudo = false;
                        }
                    }

                    $zip->close();
                    $bytes = $adicionouTudo ? file_get_contents($temporario) : false;
                    @unlink($temporario);

                    if ($bytes !== false) {
                        return $bytes;
                    }
                } else {
                    @unlink($temporario);
                }
            } catch (Throwable) {
                @unlink($temporario);
            }
        }
    }

    return seed_demo_zip_bytes($arquivos);
}

/**
 * Gera os dois arquivos físicos de demonstração.
 *
 * O parâmetro PDO faz parte do contrato do runner; a geração é independente do
 * banco e usa sempre os caminhos fixos de storage/uploads.
 *
 * @return array<int, array{path:string, status:string, size:int}>
 */
function seed_demo_files(?PDO $pdo = null, bool $force = false): array
{
    $base = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__)) . '/storage/uploads';
    seed_demo_ensure_directory($base);

    if (!is_writable($base)) {
        throw new RuntimeException('Sem permissão em storage/uploads.');
    }

    $resultado = [];

    foreach (seed_demo_file_definitions() as $arquivo) {
        seed_demo_ensure_directory(dirname($arquivo['absolute']));

        if (is_file($arquivo['absolute']) && !$force) {
            $resultado[] = [
                'path' => $arquivo['relative'],
                'status' => 'existente',
                'size' => (int) filesize($arquivo['absolute']),
            ];

            continue;
        }

        $existia = is_file($arquivo['absolute']);
        $conteudo = $arquivo['tipo'] === 'pdf' ? seed_demo_pdf_bytes() : seed_demo_docx_bytes();

        if (file_put_contents($arquivo['absolute'], $conteudo, LOCK_EX) === false) {
            throw new RuntimeException('Sem permissão em storage/uploads.');
        }

        @chmod($arquivo['absolute'], 0644);

        $resultado[] = [
            'path' => $arquivo['relative'],
            'status' => $existia ? 'sobrescrito' : 'criado',
            'size' => strlen($conteudo),
        ];
    }

    return $resultado;
}

/**
 * @return array<int, array{path:string, status:string, size:int, motivo:string}>
 */
function seed_demo_files_check(): array
{
    $resultado = [];

    foreach (seed_demo_file_definitions() as $arquivo) {
        $status = 'missing';
        $tamanho = 0;
        $motivo = '';

        if (is_file($arquivo['absolute'])) {
            $tamanho = (int) filesize($arquivo['absolute']);

            if ($tamanho <= 0) {
                $motivo = 'arquivo vazio';
            } else {
                $handle = @fopen($arquivo['absolute'], 'rb');
                $inicio = $handle !== false ? (string) fread($handle, strlen($arquivo['assinatura'])) : '';

                if ($handle !== false) {
                    fclose($handle);
                }

                if ($inicio === $arquivo['assinatura']) {
                    $status = 'ok';
                } else {
                    $motivo = 'assinatura inválida';
                }
            }
        }

        $resultado[] = [
            'path' => $arquivo['relative'],
            'status' => $status,
            'size' => $tamanho,
            'motivo' => $motivo,
        ];
    }

    return $resultado;
}

function seed_files_producao(): bool
{
    $valores = [
        getenv('APP_ENV'),
        getenv('BLUEBOX_ENV'),
        $_ENV['APP_ENV'] ?? null,
        $_SERVER['APP_ENV'] ?? null,
        $_ENV['BLUEBOX_ENV'] ?? null,
        $_SERVER['BLUEBOX_ENV'] ?? null,
    ];

    if (function_exists('config')) {
        $valores[] = config('app.env');
    }

    foreach ($valores as $valor) {
        if (is_string($valor) && strtolower(trim($valor)) === 'production') {
            return true;
        }
    }

    return false;
}

function seed_files_uso(int $exitCode): void
{
    $stream = $exitCode === 0 ? STDOUT : STDERR;

    fwrite($stream, "Uso: php bin/seed-files.php [--force] [--check] [--help]\n\n");
    fwrite($stream, "  --force  Sobrescreve os arquivos existentes.\n");
    fwrite($stream, "  --check  Valida existência, tamanho e assinatura; não grava.\n");
    fwrite($stream, "  --help   Mostra esta ajuda.\n\n");
    fwrite($stream, "Arquivos:\n");
    fwrite($stream, "  storage/uploads/1/6/demo_doc_0001.pdf\n");
    fwrite($stream, "  storage/uploads/1/9/demo_doc_0002.docx\n");

    exit($exitCode);
}

$seedFilesDireto = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__;

if (!$seedFilesDireto && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === basename(__FILE__)) {
    $seedFilesDireto = true;
}

if ($seedFilesDireto) {
    if (!defined('BASE_PATH')) {
        require_once dirname(__DIR__) . '/backend/bootstrap.php';
    }

    if (seed_files_producao()) {
        fwrite(STDERR, "Seed bloqueado em produção.\n");
        exit(1);
    }

    $force = false;
    $check = false;

    foreach (array_slice($argv, 1) as $argumento) {
        if ($argumento === '--force') {
            $force = true;
            continue;
        }

        if ($argumento === '--check') {
            $check = true;
            continue;
        }

        if ($argumento === '--help' || $argumento === '-h') {
            seed_files_uso(0);
        }

        fwrite(STDERR, "Argumento inválido: {$argumento}\n");
        seed_files_uso(1);
    }

    if ($check) {
        $resultado = seed_demo_files_check();
        $todosOk = true;

        foreach ($resultado as $arquivo) {
            $sufixo = $arquivo['motivo'] !== '' ? ' (' . $arquivo['motivo'] . ')' : '';
            fwrite(STDOUT, $arquivo['path'] . ': ' . $arquivo['status'] . $sufixo . "\n");

            if ($arquivo['status'] !== 'ok') {
                $todosOk = false;
            }
        }

        exit($todosOk ? 0 : 1);
    }

    try {
        $resultado = seed_demo_files(null, $force);
    } catch (Throwable $e) {
        Logger::app('Falha ao gerar arquivos de demonstração.', [
            'erro' => $e->getMessage(),
        ]);
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }

    $algumExistente = false;

    foreach ($resultado as $arquivo) {
        fwrite(STDOUT, $arquivo['path'] . ': ' . $arquivo['status'] . "\n");

        if ($arquivo['status'] === 'existente') {
            $algumExistente = true;
            fwrite(STDOUT, "Arquivo existente; use --force.\n");
        }
    }

    Logger::app('Arquivos de demonstração gerados.', [
        'quantidade' => count($resultado),
        'force' => $force,
    ]);

    exit($algumExistente && !$force ? 1 : 0);
}
