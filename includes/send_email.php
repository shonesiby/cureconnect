<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

/**
 * Sends an email using PHPMailer.
 *
 * @param string $toEmail   Recipient email address
 * @param string $toName    Recipient name
 * @param string $subject   Email subject
 * @param string $body      HTML body content
 * @param string $altBody   Plain text body (optional)
 *
 * @return bool|string      True if sent successfully, or error message on failure
 */
function sendEmail($toEmail, $toName, $subject, $body, $altBody = '')
{
    $secretsFile = __DIR__ . '/secrets.php';
    $secrets = is_file($secretsFile) ? require $secretsFile : [];

    $smtpHost = $secrets['smtp_host'] ?? (getenv('SMTP_HOST') ?: 'smtp.gmail.com');
    $smtpPort = (int)($secrets['smtp_port'] ?? (getenv('SMTP_PORT') ?: 587));
    $smtpUser = $secrets['smtp_user'] ?? (getenv('SMTP_USER') ?: '');
    $smtpPass = $secrets['smtp_pass'] ?? (getenv('SMTP_PASS') ?: '');
    $smtpFrom = $secrets['smtp_from'] ?? ($smtpUser ?: 'noreply@cureconnect.local');
    $smtpName = $secrets['smtp_name'] ?? 'CureConnect';

    if (empty($smtpUser) || empty($smtpPass)) {
        return 'Mailer not configured: copy includes/secrets.example.php to includes/secrets.php.';
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;

        $mail->setFrom($smtpFrom, $smtpName);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "Mailer Error: {$mail->ErrorInfo}";
    }
}
