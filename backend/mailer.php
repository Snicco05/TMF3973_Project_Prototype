<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

/**
 * Send system email notifications (registration welcome & order receipt)
 * using Gmail SMTP via PHPMailer.
 */
function send_system_email(string $toEmail, string $subject, string $bodyText): bool
{
    $safeEmail = filter_var($toEmail, FILTER_VALIDATE_EMAIL);
    if ($safeEmail === false) {
        return false;
    }

    // Load local SMTP credentials (kept out of Git via .gitignore)
    $smtpUser = getenv('SMTP_USER') ?: '';
    $smtpPass = getenv('SMTP_PASS') ?: '';
    $localConfig = __DIR__ . '/db_config.local.php';
    if (is_file($localConfig)) {
        require $localConfig;
    }

    $cleanSubject = str_replace(["\r", "\n"], '', $subject);
    $sent = false;
    $statusMsg = 'Queued (SMTP credentials not configured)';

    if (!empty($smtpUser) && !empty($smtpPass)) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom($smtpUser, 'ZUS Coffee Online');
            $mail->addAddress($safeEmail);

            $mail->isHTML(false);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $cleanSubject;
            $mail->Body    = $bodyText;

            $mail->send();
            $sent = true;
            $statusMsg = 'Dispatched via Gmail SMTP';
        } catch (Exception $e) {
            error_log('PHPMailer error: ' . $mail->ErrorInfo);
            $statusMsg = 'SMTP failed: ' . $mail->ErrorInfo;
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['last_email_notification'] = [
            'to'      => $safeEmail,
            'subject' => $cleanSubject,
            'status'  => $statusMsg,
        ];
    }

    return $sent;
}