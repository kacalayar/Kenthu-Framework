<?php

declare(strict_types=1);

namespace Kenthu\Mail;

use Kenthu\Core\Logger;
use RuntimeException;

/**
 * Lightweight mailer supporting 'log' (dev/test) and zero-dependency SMTP sockets.
 */
final class Mailer
{
    public function __construct(
        private readonly string $driver = 'log',
        private readonly string $fromAddress = 'noreply@kenthu.local',
        private readonly ?Logger $logger = null,
        private readonly string $smtpHost = '127.0.0.1',
        private readonly int $smtpPort = 25,
    ) {
    }

    public function send(string $to, string $subject, string $body, bool $isHtml = false): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Invalid recipient email [{$to}].");
        }
        if (preg_match('/[\r\n]/', $subject . $to . $this->fromAddress) === 1) {
            throw new RuntimeException('Email headers cannot contain newline characters.');
        }

        if ($this->driver === 'log') {
            $this->logger?->info('mail.sent', [
                'to' => $to,
                'from' => $this->fromAddress,
                'subject' => $subject,
                'body' => $body,
                'html' => $isHtml,
            ]);
            return true;
        }

        if ($this->driver === 'smtp') {
            $sock = @stream_socket_client("tcp://{$this->smtpHost}:{$this->smtpPort}", $errno, $errstr, 5);
            if (!is_resource($sock)) {
                throw new RuntimeException("SMTP connection failed: {$errstr}", $errno);
            }

            fgets($sock); // Read initial SMTP server banner
            $safeBody = preg_replace('/^\./m', '..', str_replace("\r\n", "\n", $body)) ?? $body;
            $safeBody = str_replace("\n", "\r\n", $safeBody);
            $contentType = $isHtml ? 'text/html' : 'text/plain';
            $commands = [
                "HELO localhost\r\n",
                "MAIL FROM:<{$this->fromAddress}>\r\n",
                "RCPT TO:<{$to}>\r\n",
                "DATA\r\n",
                "From: {$this->fromAddress}\r\nTo: {$to}\r\nSubject: {$subject}\r\nContent-Type: {$contentType}; charset=UTF-8\r\n\r\n{$safeBody}\r\n.\r\n",
                "QUIT\r\n",
            ];
            foreach ($commands as $cmd) {
                fwrite($sock, $cmd);
                fgets($sock);
            }
            fclose($sock);
            return true;
        }

        throw new RuntimeException("Unsupported mail driver [{$this->driver}].");
    }
}
