<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Logger;
use RuntimeException;
use Throwable;

/**
 * Envio de e-mail com drivers log, mail() e SMTP.
 *
 * - log: grava a mensagem em storage/logs/mail.log (padrão local);
 * - mail: usa a função mail() do PHP;
 * - smtp: conecta diretamente ao servidor SMTP configurado.
 */
final class MailService
{
    /** @param array<string, mixed>|null $config */
    public function __construct(private ?array $config = null)
    {
        $this->config ??= (array) config('mail');
    }

    /**
     * @param array<string, mixed> $data
     */
    public function send(string $to, string $subject, string $template, array $data = []): bool
    {
        $to = trim($to);
        $subject = trim(str_replace(["\r", "\n"], '', $subject));

        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            Logger::app('E-mail inválido para envio.', ['template' => $template]);
            return false;
        }

        $body = $this->render($template, $data);
        if ($body === null) {
            Logger::app('Template de e-mail não encontrado.', ['template' => $template]);
            return false;
        }

        $driver = strtolower(trim((string) ($this->config['driver'] ?? 'log')));

        // Em desenvolvimento, endereços de domínios reservados (ex.: .test)
        // nunca são entregues por SMTP. Grava no log local para permitir testar
        // o fluxo completo sem depender de uma caixa de e-mail real.
        if ($driver === 'smtp' && (bool) config('app.debug', false) && $this->isReservedRecipient($to)) {
            Logger::app('Destinatário em domínio reservado: e-mail gravado em mail.log.', [
                'template' => $template,
            ]);
            $driver = 'log';
        }

        try {
            return match ($driver) {
                'smtp' => $this->sendWithSmtp($to, $subject, $body),
                'mail' => $this->sendWithMail($to, $subject, $body),
                default => $this->sendToLog($to, $subject, $body),
            };
        } catch (Throwable $e) {
            Logger::app('Falha inesperada ao enviar e-mail.', [
                'driver' => $driver,
                'erro' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function isReservedRecipient(string $email): bool
    {
        $at = strrpos($email, '@');

        if ($at === false) {
            return false;
        }

        $domain = strtolower(substr($email, $at + 1));

        if ($domain === 'localhost') {
            return true;
        }

        foreach (['.test', '.invalid', '.example', '.local', '.localhost'] as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $data */
    private function render(string $template, array $data): ?string
    {
        $file = BASE_PATH . '/backend/Mail/Templates/' . basename($template) . '.php';
        if (!is_file($file)) {
            return null;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;

        return (string) ob_get_clean();
    }

    private function sendToLog(string $to, string $subject, string $body): bool
    {
        try {
            $dir = BASE_PATH . '/storage/logs';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            [$from, $fromName] = $this->fromAddress();
            $entry = sprintf(
                "[%s]\nTo: %s\nFrom: %s <%s>\nSubject: %s\n\n%s\n%s\n",
                date('Y-m-d H:i:s'),
                $to,
                $fromName,
                $from,
                $subject,
                $body,
                str_repeat('-', 72)
            );

            return file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
        } catch (Throwable $e) {
            Logger::app('Falha ao gravar e-mail no log.', ['erro' => $e->getMessage()]);
            return false;
        }
    }

    private function sendWithMail(string $to, string $subject, string $body): bool
    {
        try {
            $message = $this->buildMessage($to, $subject, $body);
            $headers = implode("\r\n", $message['headers']);

            return mail($to, $this->encodeHeader($subject), $message['body'], $headers);
        } catch (Throwable $e) {
            Logger::app('Falha ao enviar e-mail via mail().', ['erro' => $e->getMessage()]);
            return false;
        }
    }

    private function sendWithSmtp(string $to, string $subject, string $body): bool
    {
        $smtp = (array) ($this->config['smtp'] ?? []);
        $host = trim((string) ($smtp['host'] ?? ''));
        $port = max(1, (int) ($smtp['port'] ?? 587));
        $username = (string) ($smtp['username'] ?? '');
        $password = (string) ($smtp['password'] ?? '');
        $encryption = strtolower(trim((string) ($smtp['encryption'] ?? 'tls')));
        $timeout = max(3, (int) ($smtp['timeout'] ?? 15));
        $verifyPeer = filter_var($smtp['verify_peer'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if ($host === '') {
            Logger::app('SMTP selecionado, mas o host não foi configurado.', [
                'dica' => 'Preencha mail.smtp.host em backend/Config/config.local.php.',
            ]);
            return false;
        }

        if ($username !== '' && $password === '') {
            Logger::app('SMTP selecionado, mas a senha de app não foi configurada.', [
                'dica' => 'Preencha mail.smtp.password em backend/Config/config.local.php.',
            ]);
            return false;
        }

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => $verifyPeer,
                'verify_peer_name' => $verifyPeer,
                'allow_self_signed' => !$verifyPeer,
            ],
        ]);

        $socket = null;
        $errno = 0;
        $errstr = '';

        try {
            $socket = @stream_socket_client(
                $transport . $host . ':' . $port,
                $errno,
                $errstr,
                $timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (!is_resource($socket)) {
                Logger::app('Falha ao conectar ao servidor SMTP.', [
                    'host' => $host,
                    'port' => $port,
                    'erro' => $errstr !== '' ? $errstr : 'erro ' . $errno,
                ]);
                return false;
            }

            stream_set_timeout($socket, $timeout);

            $this->smtpExpect($this->smtpRead($socket), [220], 'saudação');

            $ehlo = '';
            $hostname = gethostname() ?: 'localhost';
            $this->smtpCommand($socket, 'EHLO ' . $hostname, [250], $ehlo);

            if ($encryption === 'tls') {
                $this->smtpCommand($socket, 'STARTTLS', [220]);

                $method = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $method |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }

                if (@stream_socket_enable_crypto($socket, true, $method) !== true) {
                    throw new RuntimeException('Não foi possível iniciar TLS com o servidor SMTP.');
                }

                $ehlo = '';
                $this->smtpCommand($socket, 'EHLO ' . $hostname, [250], $ehlo);
            }

            if ($username !== '') {
                $mechanisms = strtoupper($ehlo);

                if (str_contains($mechanisms, 'PLAIN') || !str_contains($mechanisms, 'LOGIN')) {
                    $token = base64_encode("\0" . $username . "\0" . $password);
                    $this->smtpCommand($socket, 'AUTH PLAIN ' . $token, [235], $authResponse, 'AUTH PLAIN');
                } else {
                    $this->smtpCommand($socket, 'AUTH LOGIN', [334], $authResponse, 'AUTH LOGIN');
                    $this->smtpCommand($socket, base64_encode($username), [334], $authResponse, 'AUTH LOGIN (usuário)');
                    $this->smtpCommand($socket, base64_encode($password), [235], $authResponse, 'AUTH LOGIN (senha)');
                }
            }

            [$from] = $this->fromAddress();
            $this->smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250], $mailResponse, 'MAIL FROM');
            $this->smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251], $rcptResponse, 'RCPT TO');
            $this->smtpCommand($socket, 'DATA', [354], $dataResponse, 'DATA');

            $message = $this->buildMessage($to, $subject, $body);
            $payload = implode("\r\n", $message['headers']) . "\r\n\r\n" . $message['body'];
            $payload = preg_replace('/^\./m', '..', $payload) ?? $payload;
            if (!str_ends_with($payload, "\r\n")) {
                $payload .= "\r\n";
            }

            $this->smtpWrite($socket, $payload . ".\r\n");
            $this->smtpExpect($this->smtpRead($socket), [250], 'envio da mensagem');

            $this->smtpWrite($socket, "QUIT\r\n");

            return true;
        } catch (Throwable $e) {
            Logger::app('Falha no envio SMTP.', [
                'host' => $host,
                'port' => $port,
                'erro' => $e->getMessage(),
            ]);
            return false;
        } finally {
            if (is_resource($socket)) {
                fclose($socket);
            }
        }
    }

    /**
     * @return array{headers: array<int, string>, body: string}
     */
    private function buildMessage(string $to, string $subject, string $body): array
    {
        [$from, $fromName] = $this->fromAddress();
        $at = strrpos($from, '@');
        $domain = $at === false ? 'bluebox.local' : substr($from, $at + 1);
        $messageId = sprintf('<%s@%s>', bin2hex(random_bytes(16)), $domain);

        return [
            'headers' => [
                'Date: ' . date('r'),
                'From: ' . $this->formatMailbox($fromName, $from),
                'To: <' . $to . '>',
                'Subject: ' . $this->encodeHeader($subject),
                'Message-ID: ' . $messageId,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'X-Mailer: BlueBox',
            ],
            'body' => chunk_split(base64_encode($body), 76, "\r\n"),
        ];
    }

    /** @return array{0:string,1:string} */
    private function fromAddress(): array
    {
        $from = trim((string) ($this->config['from'] ?? 'no-reply@bluebox.local'));
        if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            $from = 'no-reply@bluebox.local';
        }

        $name = trim(str_replace(["\r", "\n"], ' ', (string) ($this->config['from_name'] ?? 'Blue Box')));

        return [$from, $name];
    }

    private function formatMailbox(string $name, string $email): string
    {
        if ($name === '') {
            return '<' . $email . '>';
        }

        return '"' . addcslashes($this->encodeHeader($name), '"\\') . '" <' . $email . '>';
    }

    private function encodeHeader(string $value): string
    {
        $value = trim(str_replace(["\r", "\n"], ' ', $value));

        if ($value === '') {
            return '';
        }

        return preg_match('/[^\x20-\x7E]/', $value) === 1
            ? '=?UTF-8?B?' . base64_encode($value) . '?='
            : $value;
    }

    /** @param resource $socket */
    private function smtpWrite($socket, string $data): void
    {
        $length = strlen($data);
        $offset = 0;

        while ($offset < $length) {
            $written = fwrite($socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Falha ao escrever no socket SMTP.');
            }
            $offset += $written;
        }
    }

    /**
     * @param resource $socket
     */
    private function smtpRead($socket): string
    {
        $response = '';

        while (true) {
            $line = fgets($socket, 515);

            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new RuntimeException(
                    !empty($meta['timed_out'])
                        ? 'Timeout aguardando resposta do servidor SMTP.'
                        : 'Conexão SMTP encerrada inesperadamente.'
                );
            }

            $response .= $line;

            if (preg_match('/^\d{3} /', $line) === 1) {
                break;
            }
        }

        return $response;
    }

    /**
     * @param resource $socket
     * @param array<int, int> $expected
     */
    private function smtpCommand($socket, string $command, array $expected, ?string &$response = null, ?string $context = null): void
    {
        $this->smtpWrite($socket, $command . "\r\n");
        $response = $this->smtpRead($socket);
        $this->smtpExpect($response, $expected, $context ?? $command);
    }

    /** @param array<int, int> $expected */
    private function smtpExpect(string $response, array $expected, string $context): void
    {
        $code = (int) substr($response, 0, 3);

        if (!in_array($code, $expected, true)) {
            throw new RuntimeException(sprintf(
                'SMTP %s retornou %d: %s',
                $context,
                $code,
                trim($response)
            ));
        }
    }
}
