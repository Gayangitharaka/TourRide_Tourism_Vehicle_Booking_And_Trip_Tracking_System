<?php

require_once __DIR__ . '/maps.php';

/**
 * Send a plain text email.
 *
 * With MAIL_FROM set in .env the message goes through PHP mail(). Without it,
 * which is the normal XAMPP setup, the message is saved in storage/mail so it
 * can be read on this machine only.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    $to = str_replace(["\r", "\n"], '', $to);
    $from = str_replace(["\r", "\n"], '', maps_env('MAIL_FROM'));
    if ($from !== '') {
        return mail($to, $subject, $body, [
            'From' => $from,
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    $folder = dirname(__DIR__, 2) . '/storage/mail';
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        return false;
    }
    $file = $folder . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.txt';

    return file_put_contents($file, "To: $to\r\nSubject: $subject\r\n\r\n$body\r\n") !== false;
}

/**
 * Build a full link for an email. The host comes from .env and never from the
 * request, because a visitor can send any Host header they like.
 */
function mail_link(string $path): string
{
    $url = rtrim(maps_env('APP_URL'), '/');

    return ($url !== '' ? $url : 'http://localhost' . BASE_URL) . $path;
}
