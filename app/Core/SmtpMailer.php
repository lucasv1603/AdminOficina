<?php
declare(strict_types=1);

/** Cliente SMTP mínimo (STARTTLS / SSL, AUTH LOGIN) para enviar correos HTML sin librerías externas. */
class SmtpMailer
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(private array $config) {}

    public static function isConfigured(array $config): bool
    {
        return trim((string)($config['host'] ?? '')) !== '' && filter_var($config['from_email'] ?? '', FILTER_VALIDATE_EMAIL) !== false;
    }

    public function send(string $toEmail, string $toName, string $subject, string $html, string $text): void
    {
        if (!self::isConfigured($this->config)) throw new RuntimeException('El correo no está configurado. Completa config/mail.php.');
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) throw new RuntimeException("Correo de destino no válido: {$toEmail}");
        $from = (string)$this->config['from_email'];
        try {
            $this->connect();
            $this->command('MAIL FROM:<' . $from . '>', [250]);
            $this->command('RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->command('DATA', [354]);
            $this->write($this->buildMessage($from, $toEmail, $toName, $subject, $html, $text) . "\r\n.");
            $this->expect([250]);
            $this->command('QUIT', [221], false);
        } finally {
            if (is_resource($this->socket)) fclose($this->socket);
            $this->socket = null;
        }
    }

    private function connect(): void
    {
        $host = (string)$this->config['host'];
        $port = (int)($this->config['port'] ?? 587);
        $enc = strtolower((string)($this->config['encryption'] ?? 'tls'));
        $verify = (bool)($this->config['verify_peer'] ?? true);
        $context = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $scheme = $enc === 'ssl' ? 'ssl' : 'tcp';
        $timeout = (int)($this->config['timeout'] ?? 20);
        $socket = @stream_socket_client("{$scheme}://{$host}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) throw new RuntimeException("No se pudo conectar con {$host}:{$port} ({$errstr}).");
        stream_set_timeout($socket, $timeout);
        $this->socket = $socket;
        $this->expect([220]);

        $hello = 'EHLO ' . (preg_replace('/[^A-Za-z0-9.-]/', '', (string)gethostname()) ?: 'localhost');
        $this->command($hello, [250]);
        if ($enc === 'tls') {
            $this->command('STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('No se pudo establecer la conexión segura (STARTTLS).');
            $this->command($hello, [250]);
        }
        $user = (string)($this->config['username'] ?? '');
        if ($user !== '') {
            $this->command('AUTH LOGIN', [334]);
            $this->command(base64_encode($user), [334]);
            $this->command(base64_encode((string)($this->config['password'] ?? '')), [235], true, 'Usuario o contraseña de correo rechazados.');
        }
    }

    private function buildMessage(string $from, string $toEmail, string $toName, string $subject, string $html, string $text): string
    {
        $clean = fn(string $v) => trim(str_replace(["\r", "\n"], ' ', $v));
        $encodeHeader = fn(string $v) => '=?UTF-8?B?' . base64_encode($clean($v)) . '?=';
        $fromName = (string)($this->config['from_name'] ?? '');
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $boundary = '=_tm_' . bin2hex(random_bytes(12));
        $part = fn(string $type, string $body) => "--{$boundary}\r\nContent-Type: {$type}; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
        $headers = [
            'Date: ' . date('r'),
            'From: ' . ($fromName !== '' ? $encodeHeader($fromName) . " <{$from}>" : $from),
            'To: ' . ($toName !== '' ? $encodeHeader($toName) . " <{$toEmail}>" : $toEmail),
            'Subject: ' . $encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            'X-Auto-Response-Suppress: All',
        ];
        $body = $part('text/plain', $text) . $part('text/html', $html) . "--{$boundary}--";
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function write(string $data): void
    {
        if (@fwrite($this->socket, $data . "\r\n") === false) throw new RuntimeException('Se perdió la conexión con el servidor de correo.');
    }

    private function command(string $line, array $codes, bool $wait = true, ?string $friendly = null): void
    {
        $this->write($line);
        if ($wait) $this->expect($codes, $friendly);
    }

    private function expect(array $codes, ?string $friendly = null): void
    {
        $response = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break; // última línea de la respuesta
        }
        if ($response === '') throw new RuntimeException('El servidor de correo no respondió.');
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $codes, true)) throw new RuntimeException(($friendly ? $friendly . ' ' : '') . 'Respuesta del servidor: ' . trim(preg_replace('/\s+/', ' ', $response)));
    }
}
