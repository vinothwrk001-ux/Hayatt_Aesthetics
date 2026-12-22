<?php
/**
 * Lightweight standalone SMTP client (Zero Composer / Zero WordPress).
 * Supports SSL (port 465), STARTTLS (port 587), and plain SMTP.
 */
function hayatt_smtp_send(array $cfg, string $to, string $subject, string $body, string $replyTo = ''): array
{
    $host = trim((string)($cfg['smtp_host'] ?? ''));
    $port = (int)($cfg['smtp_port'] ?? 587);
    $enc  = strtolower((string)($cfg['smtp_encryption'] ?? 'tls'));
    $user = trim((string)($cfg['smtp_username'] ?? ''));
    $pass = (string)($cfg['smtp_password'] ?? '');
    $from = trim((string)($cfg['from_email'] ?? $user));
    $fromName = trim((string)($cfg['from_name'] ?? 'Hayatt Aesthetics'));

    if ($host === '' || $port <= 0) {
        return ['ok' => false, 'error' => 'SMTP host or port is not configured.'];
    }
    if ($from === '') {
        return ['ok' => false, 'error' => 'From email address is missing.'];
    }

    $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        return ['ok' => false, 'error' => "Could not connect to $remote ($errno: $errstr)"];
    }
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };

    $cmd = function (string $c, string $expect) use ($fp, $read): array {
        fwrite($fp, $c . "\r\n");
        $resp = $read();
        $code = substr(trim($resp), 0, 3);
        if ($code !== $expect) {
            return ['ok' => false, 'resp' => trim($resp)];
        }
        return ['ok' => true, 'resp' => trim($resp)];
    };

    $greet = $read();
    if (substr(trim($greet), 0, 3) !== '220') {
        fclose($fp);
        return ['ok' => false, 'error' => 'SMTP greeting failed: ' . trim($greet)];
    }

    $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $r = $cmd("EHLO $ehloHost", '250');
    if (!$r['ok']) {
        fclose($fp);
        return ['ok' => false, 'error' => 'EHLO failed: ' . $r['resp']];
    }

    if ($enc === 'tls') {
        $r = $cmd('STARTTLS', '220');
        if (!$r['ok']) {
            fclose($fp);
            return ['ok' => false, 'error' => 'STARTTLS failed: ' . $r['resp']];
        }
        $crypto = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if (!$crypto) {
            fclose($fp);
            return ['ok' => false, 'error' => 'TLS handshake failed (check OpenSSL extension in php.ini).'];
        }
        $r = $cmd("EHLO $ehloHost", '250');
        if (!$r['ok']) {
            fclose($fp);
            return ['ok' => false, 'error' => 'Post-TLS EHLO failed: ' . $r['resp']];
        }
    }

    if ($user !== '') {
        $r = $cmd('AUTH LOGIN', '334');
        if (!$r['ok']) {
            fclose($fp);
            return ['ok' => false, 'error' => 'AUTH LOGIN rejected: ' . $r['resp']];
        }
        $r = $cmd(base64_encode($user), '334');
        if (!$r['ok']) {
            fclose($fp);
            return ['ok' => false, 'error' => 'SMTP username rejected: ' . $r['resp']];
        }
        $r = $cmd(base64_encode($pass), '235');
        if (!$r['ok']) {
            fclose($fp);
            return ['ok' => false, 'error' => 'SMTP authentication failed: ' . $r['resp']];
        }
    }

    $r = $cmd("MAIL FROM:<$from>", '250');
    if (!$r['ok']) {
        fclose($fp);
        return ['ok' => false, 'error' => 'MAIL FROM failed: ' . $r['resp']];
    }

    $r = $cmd("RCPT TO:<$to>", '250');
    if (!$r['ok']) {
        fclose($fp);
        return ['ok' => false, 'error' => 'RCPT TO failed: ' . $r['resp']];
    }

    $r = $cmd('DATA', '354');
    if (!$r['ok']) {
        fclose($fp);
        return ['ok' => false, 'error' => 'DATA command failed: ' . $r['resp']];
    }

    $safeFromName = str_replace(["\r", "\n", '"'], '', $fromName);
    $safeSubject  = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'Date: ' . date('r'),
        'From: "' . $safeFromName . "\" <$from>",
        "To: <$to>",
        "Subject: $safeSubject",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($replyTo !== '') {
        $headers[] = 'Reply-To: <' . str_replace(["\r", "\n"], '', $replyTo) . '>';
    }

    $normalized = str_replace(["\r\n", "\r"], "\n", $body);
    $normalized = preg_replace('/^\./m', '..', $normalized);
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $normalized) . "\r\n.";

    fwrite($fp, $payload . "\r\n");
    $endResp = $read();
    fwrite($fp, "QUIT\r\n");
    fclose($fp);

    if (substr(trim($endResp), 0, 3) !== '250') {
        return ['ok' => false, 'error' => 'Message rejected: ' . trim($endResp)];
    }

    return ['ok' => true, 'error' => ''];
}
