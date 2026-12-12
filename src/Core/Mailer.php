<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lekki, bezdependencyjny klient SMTP (obsługuje Mailpit lokalnie oraz STARTTLS + AUTH LOGIN na produkcji).
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $htmlBody): bool
    {
        $host = Env::get('SMTP_HOST', 'mailpit');
        $port = (int)Env::get('SMTP_PORT', '1025');
        $user = Env::get('SMTP_USER', '');
        $pass = Env::get('SMTP_PASS', '');
        $enc  = strtolower((string)Env::get('SMTP_ENCRYPTION', 'none'));
        $from = Env::get('MAIL_FROM', 'sklep@zlotysplawik.pl');
        $fromName = Env::get('MAIL_FROM_NAME', 'Złoty Spławik');

        // Ochrona przed SMTP Header Injection
        $to = str_replace(["\r", "\n"], '', trim($to));
        $subject = str_replace(["\r", "\n"], '', trim($subject));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $transport = $enc === 'ssl' ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
        $socket = @stream_socket_client($transport, $errno, $errstr, 5);
        if (!$socket) {
            error_log("Mailer: połączenie SMTP nie powiodło się ({$errno} {$errstr})");
            return false;
        }

        stream_set_timeout($socket, 5);

        try {
            if (!self::expect($socket, [220])) {
                return false;
            }
            self::command($socket, 'EHLO zlotysplawik.local', [250]);

            if ($enc === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    return false;
                }
                self::command($socket, 'EHLO zlotysplawik.local', [250]);
            }

            if ($user !== '' && $pass !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($user), [334]);
                self::command($socket, base64_encode($pass), [235]);
            }

            self::command($socket, "MAIL FROM:<{$from}>", [250]);
            self::command($socket, "RCPT TO:<{$to}>", [250, 251]);
            self::command($socket, 'DATA', [354]);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode((string)$fromName) . '?=';

            $headers = [
                "From: {$encodedFromName} <{$from}>",
                "To: <{$to}>",
                "Subject: {$encodedSubject}",
                'Date: ' . date(DATE_RFC2822),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            fwrite($socket, $payload . "\r\n");

            if (!self::expect($socket, [250])) {
                return false;
            }

            self::command($socket, 'QUIT', [221, 250]);
            return true;
        } catch (\Throwable $e) {
            error_log('Mailer error: ' . $e->getMessage());
            return false;
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket @param int[] $codes */
    private static function command($socket, string $cmd, array $codes): void
    {
        fwrite($socket, $cmd . "\r\n");
        if (!self::expect($socket, $codes)) {
            throw new \RuntimeException("SMTP command failed: {$cmd}");
        }
    }

    /** @param resource $socket @param int[] $codes */
    private static function expect($socket, array $codes): bool
    {
        $response = '';
        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        return in_array($code, $codes, true);
    }
}
