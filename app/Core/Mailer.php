<?php

namespace App\Core;

use RuntimeException;

final class Mailer
{
    private $socket;

    public function send(string $to, string $subject, string $body, ?string $replyTo = null): void
    {
        $cfg = config('mail');
        $prefix = $cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';

        $this->socket = @stream_socket_client($prefix . $cfg['host'] . ':' . $cfg['port'], $errno, $errstr, 10);
        if (!$this->socket) {
            throw new RuntimeException("SMTP serverga ulanib bo‘lmadi ($errno)");
        }
        stream_set_timeout($this->socket, 10);

        try {
            $this->expect(220);
            $this->command('EHLO takror.local', 250);

            if ($cfg['encryption'] === 'tls') {
                $this->command('STARTTLS', 220);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('TLS ulanish o‘rnatilmadi');
                }
                $this->command('EHLO takror.local', 250);
            }

            if ($cfg['user'] !== '') {
                $this->command('AUTH LOGIN', 334);
                $this->command(base64_encode($cfg['user']), 334);
                $this->command(base64_encode($cfg['pass']), 235);
            }

            $this->command('MAIL FROM:<' . $this->clean($cfg['from']) . '>', 250);
            $this->command('RCPT TO:<' . $this->clean($to) . '>', [250, 251]);
            $this->command('DATA', 354);
            $this->write($this->build($cfg, $to, $subject, $body, $replyTo) . "\r\n.");
            $this->expect(250);
            $this->command('QUIT', 221);
        } finally {
            fclose($this->socket);
        }
    }

    private function build(array $cfg, string $to, string $subject, string $body, ?string $replyTo): string
    {
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $this->encode($cfg['from_name']) . ' <' . $this->clean($cfg['from']) . '>',
            'To: <' . $this->clean($to) . '>',
            'Subject: ' . $this->encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(8)) . '@takror.local>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: <' . $this->clean($replyTo) . '>';
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
    }

    private function encode(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($this->clean($text)) . '?=';
    }

    private function clean(string $value): string
    {
        return str_replace(["\r", "\n", '<', '>'], '', $value);
    }

    private function command(string $line, int|array $code): void
    {
        $this->write($line);
        $this->expect($code);
    }

    private function write(string $line): void
    {
        fwrite($this->socket, $line . "\r\n");
    }

    private function expect(int|array $codes): void
    {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, (array) $codes, true)) {
            throw new RuntimeException('SMTP javobi: ' . ($code ?: 'javob yo‘q'));
        }
    }
}
