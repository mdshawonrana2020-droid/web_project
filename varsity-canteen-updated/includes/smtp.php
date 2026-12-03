<?php
// Minimal SMTP client (no Composer / PHPMailer needed). Works with Gmail over SSL port 465.

function mail_log(string $text): void {
    @file_put_contents(__DIR__ . '/mail_log.txt', '[' . date('Y-m-d H:i:s') . '] ' . $text . "\n", FILE_APPEND);
}

function smtp_read($fp): string {
    $out = '';
    while (($line = fgets($fp, 515)) !== false) {
        $out .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') break; // last line of the reply
    }
    return $out;
}

function smtp_cmd($fp, ?string $cmd, string $expect): string {
    if ($cmd !== null) fwrite($fp, $cmd . "\r\n");
    $resp = smtp_read($fp);
    if (substr($resp, 0, 3) !== $expect) {
        throw new Exception('Gmail replied: ' . trim($resp));
    }
    return $resp;
}

function smtp_connect() {
    $errno = 0; $errstr = '';
    // Try strict certificate checking first; some XAMPP installs lack a CA bundle, so retry relaxed.
    foreach ([true, false] as $strict) {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $strict, 'verify_peer_name' => $strict]]);
        $fp = @stream_socket_client(SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if ($fp) return $fp;
    }
    throw new Exception("Cannot connect to Gmail SMTP ($errstr). Check your internet and that extension=openssl is enabled in php.ini.");
}

function smtp_send(string $to, string $subject, string $html): void {
    if (!smtp_configured()) {
        throw new Exception('Email is not set up yet. Open setup.html on the server computer and save the Gmail App Password.');
    }
    $user = smtp_user();
    $pass = smtp_pass();

    $fp = smtp_connect();
    stream_set_timeout($fp, 20);
    try {
        smtp_cmd($fp, null, '220');
        smtp_cmd($fp, 'EHLO localhost', '250');
        smtp_cmd($fp, 'AUTH LOGIN', '334');
        smtp_cmd($fp, base64_encode($user), '334');
        smtp_cmd($fp, base64_encode($pass), '235');
        smtp_cmd($fp, "MAIL FROM:<$user>", '250');
        smtp_cmd($fp, "RCPT TO:<$to>", '250');
        smtp_cmd($fp, 'DATA', '354');

        $headers = [
            'Date: ' . date('r'),
            'From: Varsity Canteen <' . $user . '>',
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n.\r\n");
        smtp_read($fp); // 250 queued
        smtp_cmd($fp, 'QUIT', '221');
    } finally {
        fclose($fp);
    }
}

// Returns a status message, or throws an Exception with the reason it failed.
function send_verification_mail(string $to, string $name, string $code): string {
    if (!smtp_configured() && DEV_MODE) {
        mail_log("DEV MODE - verification code for $to: $code");
        return 'DEV MODE: SMTP not set up, the code was saved in includes/mail_log.txt.';
    }
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $html = "<p>Hi $safeName,</p><p>Your Varsity Canteen verification code is:</p>"
          . "<h2 style=\"letter-spacing:4px\">$code</h2><p>It expires in 10 minutes. If you did not sign up, ignore this email.</p>";
    smtp_send($to, 'Your Varsity Canteen verification code', $html);
    return 'Verification code sent to ' . $to . '. Check your inbox (and spam folder).';
}
