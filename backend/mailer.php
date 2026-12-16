<?php
declare(strict_types=1);

/**
 * Send system email notifications (registration welcome & order receipt).
 * Falls back safely to session flash preview if local XAMPP has no SMTP relay.
 */
function send_system_email(string $toEmail, string $subject, string $bodyText): bool
{
    $safeEmail = filter_var($toEmail, FILTER_VALIDATE_EMAIL);
    if ($safeEmail === false) {
        return false;
    }

    // Prevent header injection
    $cleanSubject = str_replace(["\r", "\n"], '', $subject);
    $headers = implode("\r\n", [
        'From: ZUS Coffee Online <no-reply@zuscoffee.local>',
        'Reply-To: support@zuscoffee.local',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ]);

    $sent = @mail($safeEmail, $cleanSubject, $bodyText, $headers);

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['last_email_notification'] = [
            'to' => $safeEmail,
            'subject' => $cleanSubject,
            'status' => $sent ? 'Dispatched via mail server' : 'Queued (local mail preview)',
        ];
    }

    return $sent;
}