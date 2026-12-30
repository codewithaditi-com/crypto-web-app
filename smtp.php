<?php
declare(strict_types=1);

/**
 * CoinNest Demo — Lightweight Zero-Dependency SMTP Mailer
 * Works out-of-the-box on MilesWeb shared hosting (SSL 465 or STARTTLS 587).
 * Supports AUTH LOGIN and sends UTF-8 HTML + plain-text emails.
 */

function smtp_read($socket): string
{
    $data = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtp_expect($socket, array $codes): string
{
    $resp = smtp_read($socket);
    $code = (int)substr($resp, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException('SMTP unexpected response: ' . trim($resp));
    }
    return $resp;
}

function smtp_cmd($socket, string $cmd, array $expectCodes): string
{
    fwrite($socket, $cmd . "\r\n");
    return smtp_expect($socket, $expectCodes);
}

function smtp_send_mail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): bool
{
    $host       = (string)cfg('smtp.host', '');
    $port       = (int)cfg('smtp.port', 465);
    $encryption = strtolower((string)cfg('smtp.encryption', 'ssl'));
    $username   = (string)cfg('smtp.username', '');
    $password   = (string)cfg('smtp.password', '');
    $fromEmail  = (string)cfg('smtp.from_email', $username);
    $fromName   = (string)cfg('smtp.from_name', 'CoinNest Demo');
    $timeout    = (int)cfg('smtp.timeout', 12);

    $toEmail   = str_replace(["\r", "\n"], '', trim($toEmail));
    $fromEmail = str_replace(["\r", "\n"], '', trim($fromEmail));
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('CoinNest SMTP invalid sender or recipient email');
        return false;
    }

    if ($host === '' || str_contains($password, 'CHANGE_ME')) {
        error_log('CoinNest SMTP not configured — update config/config.php');
        return false;
    }

    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        error_log("CoinNest SMTP connect failed ($errno): $errstr");
        return false;
    }

    stream_set_timeout($socket, $timeout);

    try {
        smtp_expect($socket, [220]);
        $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        smtp_cmd($socket, 'EHLO ' . $ehloHost, [250]);

        if ($encryption === 'tls') {
            smtp_cmd($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Failed to enable STARTTLS encryption.');
            }
            smtp_cmd($socket, 'EHLO ' . $ehloHost, [250]);
        }

        if ($username !== '' && $password !== '') {
            smtp_cmd($socket, 'AUTH LOGIN', [334]);
            smtp_cmd($socket, base64_encode($username), [334]);
            smtp_cmd($socket, base64_encode($password), [235]);
        }

        smtp_cmd($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        smtp_cmd($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
        smtp_cmd($socket, 'DATA', [354]);

        $boundary = '=_cn_' . bin2hex(random_bytes(8));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeFromName = str_replace(["\r", "\n", '"'], '', $fromName);
        $safeToName = str_replace(["\r", "\n", '"'], '', $toName);
        if ($textBody === '') {
            $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody)));
        }

        $headers = [
            'Date: ' . date('r'),
            'From: "' . $safeFromName . '" <' . $fromEmail . '>',
            'To: "' . $safeToName . '" <' . $toEmail . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($textBody)) . "\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($htmlBody)) . "\r\n"
            . '--' . $boundary . "--\r\n.";

        // Dot-stuff lines starting with '.' per RFC 5321 (base64 never starts with '.')
        smtp_cmd($socket, $message, [250]);
        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    } catch (Throwable $ex) {
        error_log('CoinNest SMTP send error: ' . $ex->getMessage());
        @fclose($socket);
        return false;
    }
}
