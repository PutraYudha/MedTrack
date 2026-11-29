<?php
declare(strict_types=1);

namespace MedTrack\Services;

use RuntimeException;

final class MailService
{
    public static function send(string $recipient, string $subject, string $body, array $config): bool
    {
        $sender = (string) ($config['mail_from'] ?? '');
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || filter_var($sender, FILTER_VALIDATE_EMAIL) === false
            || str_contains($subject, "\r")
            || str_contains($subject, "\n")) {
            throw new RuntimeException('Mail configuration or message is invalid.');
        }

        $host = trim((string) ($config['mail_host'] ?? ''));
        if ($host !== '') {
            return self::sendSmtp($host, $recipient, $sender, $subject, $body, $config);
        }

        if (!function_exists('mail')) {
            throw new RuntimeException('PHP mail transport is unavailable. Configure an SMTP server.');
        }
        $headers = self::headers($sender, $subject);
        return mail($recipient, $headers['subject'], $body, $headers['headers']);
    }

    private static function sendSmtp(string $host, string $recipient, string $sender, string $subject, string $body, array $config): bool
    {
        if (!preg_match('/\A[a-zA-Z0-9.-]{1,253}\z/', $host)) {
            throw new RuntimeException('SMTP host configuration is invalid.');
        }
        $port = max(1, min(65535, (int) ($config['mail_port'] ?? 587)));
        $encryption = (string) ($config['mail_encryption'] ?? 'tls');
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new RuntimeException('SMTP encryption configuration is invalid.');
        }
        $username = (string) ($config['mail_username'] ?? '');
        $password = (string) ($config['mail_password'] ?? '');
        if (($username === '') !== ($password === '')) {
            throw new RuntimeException('SMTP authentication configuration is incomplete.');
        }
        if ($username !== '' && $encryption === 'none') {
            throw new RuntimeException('SMTP credentials require TLS encryption.');
        }

        $context = stream_context_create(['ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'peer_name' => $host,
        ]]);
        $scheme = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $socket = @stream_socket_client($scheme . $host . ':' . $port, $errorCode, $errorMessage, 15, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            throw new RuntimeException('Could not connect to the configured SMTP server.');
        }
        stream_set_timeout($socket, 15);

        try {
            self::expect($socket, [220]);
            self::command($socket, 'EHLO medtrack.local', [250]);
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('Could not establish SMTP TLS encryption.');
                }
                self::command($socket, 'EHLO medtrack.local', [250]);
            }
            if ($username !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($username), [334]);
                self::command($socket, base64_encode($password), [235]);
            }

            self::command($socket, 'MAIL FROM:<' . $sender . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);
            $mailHeaders = self::headers($sender, $subject);
            $message = 'To: <' . $recipient . ">\r\n"
                . 'From: MedTrack <' . $sender . ">\r\n"
                . 'Subject: ' . $mailHeaders['subject'] . "\r\n"
                . 'Date: ' . date(DATE_RFC2822) . "\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                . preg_replace('/\r\n?|\n/', "\r\n", $body);
            $message = preg_replace('/^\./m', '..', $message) ?? $message;
            self::write($socket, $message . "\r\n.\r\n");
            self::expect($socket, [250]);
            self::command($socket, 'QUIT', [221]);
            return true;
        } finally {
            fclose($socket);
        }
    }

    private static function headers(string $sender, string $subject): array
    {
        $encodedSubject = function_exists('mb_encode_mimeheader')
            ? mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n")
            : $subject;
        return [
            'subject' => $encodedSubject,
            'headers' => implode("\r\n", [
                'From: MedTrack <' . $sender . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ]),
        ];
    }

    private static function command($socket, string $command, array $expectedCodes): string
    {
        self::write($socket, $command . "\r\n");
        return self::expect($socket, $expectedCodes);
    }

    private static function write($socket, string $data): void
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('SMTP connection stopped while sending a message.');
            }
            $written += $result;
        }
    }

    private static function expect($socket, array $expectedCodes): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            $metadata = stream_get_meta_data($socket);
            if ($line === false || ($metadata['timed_out'] ?? false)) {
                throw new RuntimeException('SMTP server did not return a complete response.');
            }
            $response = $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('SMTP server rejected a mail operation.');
        }
        return $response;
    }
}
