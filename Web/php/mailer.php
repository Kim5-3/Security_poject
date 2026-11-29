<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

/*
 * mailer.php - sends email with PHPMailer over SMTP (handout 6.4).
 * SMTP credentials come from config.php only. TLS certificates are always
 * verified. Templates never contain a password, a security answer, or a
 * link that logs the user in.
 *
 * mail_transport = 'file' (tests only) writes the message into
 * storage/mail_outbox/ instead - a local inbox, like Mailpit.
 */

function send_mail(string $to, string $subject, string $html, string $text): bool
{
    if (config('mail_transport') === 'file') {
        $file = STORAGE_DIR . '/mail_outbox/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents($file, "To: $to\nSubject: $subject\n\n$text\n");
        return true;
    }
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string)config('smtp_host');
        $mail->Port = (int)config('smtp_port', 587);
        $mail->SMTPAuth = true;
        $mail->Username = (string)config('smtp_user');
        $mail->Password = (string)config('smtp_password');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 20;
        $mail->CharSet = 'UTF-8';
        $caFile = (string)config('smtp_ca_file', '');
        if ($caFile === '') {
            $local = APP_ROOT . '/certs/smtp-ca-bundle.local.pem';
            $caFile = is_file($local) ? $local : APP_ROOT . '/certs/cacert.pem';
        }
        $mail->SMTPOptions = ['ssl' => [
            'verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false,
            'cafile' => is_file($caFile) ? $caFile : null,
        ]];
        $mail->setFrom((string)config('smtp_from'), (string)config('smtp_from_name', SYSTEM_NAME));
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;
        $mail->send();
        return true;
    } catch (Throwable $e) {
        // Log the error class only - never the password, the code or the full address.
        error_log('Email send failed (' . get_class($e) . ') to ' . mask_email($to) . ': ' . preg_replace('/\s+/', ' ', mb_substr($e->getMessage(), 0, 200)));
        return false;
    }
}

/** Shared branded layout for every email (inline CSS is normal and safe in email). */
function email_layout(string $heading, string $bodyHtml): string
{
    $year = date('Y');
    $owner = e(config('copyright_owner', SYSTEM_NAME));
    $name = e(SYSTEM_NAME);
    return <<<HTML
<!doctype html><html><body style="margin:0;background:#F6F8FB;font-family:Segoe UI,Arial,sans-serif;color:#1D2939">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F8FB;padding:32px 12px"><tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border:1px solid #E4E7EC;border-radius:14px;overflow:hidden">
<tr><td style="background:#173B63;padding:20px 28px;color:#FFFFFF;font-size:18px;font-weight:700;letter-spacing:.2px">&#128737; {$name}</td></tr>
<tr><td style="padding:28px">
<h1 style="margin:0 0 14px;font-size:20px;color:#102B49">{$heading}</h1>
{$bodyHtml}
</td></tr>
<tr><td style="padding:16px 28px;border-top:1px solid #E4E7EC;color:#667085;font-size:12px">This is an automated security message from {$name}. &copy; {$year} {$owner}. All rights reserved.</td></tr>
</table></td></tr></table></body></html>
HTML;
}

/** OTP email (handout 6.3): system name, purpose, the code and its expiry time. */
function send_otp_email(string $to, string $firstName, string $code, string $purpose, string $expiresAt): bool
{
    $titles = ['register' => 'Verify your account', 'login' => 'Your log-in code', 'reset' => 'Password reset code'];
    $title = $titles[$purpose];
    $expires = format_pht($expiresAt);
    $minutes = OTP_EXPIRY_MINUTES;
    $warning = 'If you did not request this code, ignore this email and consider changing your password.';
    $html = email_layout($title, '<p style="margin:0 0 16px">Hello ' . e($firstName) . ',</p>'
        . '<p style="margin:0 0 16px">Use this one-time code to continue. It works once and expires in ' . $minutes . ' minutes.</p>'
        . '<div style="font-size:32px;font-weight:700;letter-spacing:10px;background:#E5F5F2;color:#102B49;border-radius:10px;padding:16px 0;text-align:center;margin:0 0 16px">' . e($code) . '</div>'
        . '<p style="margin:0 0 16px;color:#667085">Expires at <b>' . e($expires) . '</b></p>'
        . '<p style="margin:0;padding:12px 14px;background:#FFF6E5;border-radius:8px;color:#7A4B00;font-size:14px">' . e($warning) . '</p>');
    $text = SYSTEM_NAME . " - $title\n\nHello $firstName,\n\nYour code: $code\nExpires at: $expires ($minutes minutes)\n\n$warning\n";
    return send_mail($to, SYSTEM_NAME . " - $title", $html, $text);
}

/** Lockout alert (handout 9.2). Never contains any password. */
function send_lockout_alert_email(array $user, int $failures, int $tier, string $ip, string $userAgent): bool
{
    $when = format_pht(now_sql());
    $link = rtrim((string)config('base_url'), '/') . '/forgot-password';
    $rows = [
        'Failed attempts' => (string)$failures,
        'Lockout level' => "Tier $tier",
        'Date and time' => $when,
        'IP address' => $ip,
        'Browser / device' => $userAgent !== '' ? $userAgent : 'Unknown',
    ];
    $table = '';
    foreach ($rows as $label => $value) {
        $table .= '<tr><td style="padding:8px 0;color:#667085;width:150px;vertical-align:top">' . e($label) . '</td><td style="padding:8px 0;font-weight:600;word-break:break-word">' . e($value) . '</td></tr>';
    }
    $html = email_layout('Failed sign-in attempts on your account',
        '<p style="margin:0 0 16px">Hello ' . e($user['first_name']) . ', someone tried to sign in to your account <b>' . e($user['username']) . '</b> and entered a wrong password several times. The account has been locked for a short time.</p>'
        . '<table role="presentation" width="100%" style="border-collapse:collapse;margin:0 0 18px;font-size:14px">' . $table . '</table>'
        . '<p style="margin:0 0 18px"><b>If this was not you, reset your password now.</b></p>'
        . '<a href="' . e($link) . '" style="display:inline-block;background:#168C83;color:#FFFFFF;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:600">Reset my password</a>');
    $text = "Failed sign-in attempts on your account\n\n";
    foreach ($rows as $label => $value) {
        $text .= "$label: $value\n";
    }
    $text .= "\nIf this was not you, reset your password now: $link\n";
    return send_mail($user['email'], SYSTEM_NAME . ' - Failed sign-in attempts on your account', $html, $text);
}

function send_password_changed_email(array $user, string $ip, string $userAgent): bool
{
    $when = format_pht(now_sql());
    $link = rtrim((string)config('base_url'), '/') . '/forgot-password';
    $html = email_layout('Your password was changed',
        '<p style="margin:0 0 16px">Hello ' . e($user['first_name']) . ', the password for your account <b>' . e($user['username']) . '</b> was changed on <b>' . e($when) . '</b>.</p>'
        . '<p style="margin:0 0 16px;color:#667085;font-size:14px">IP address: ' . e($ip) . '<br>Browser / device: ' . e($userAgent ?: 'Unknown') . '</p>'
        . '<p style="margin:0 0 18px"><b>If this was not you, reset your password now.</b></p>'
        . '<a href="' . e($link) . '" style="display:inline-block;background:#168C83;color:#FFFFFF;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:600">Reset my password</a>');
    $text = "Your password was changed on $when.\nIP address: $ip\nBrowser / device: $userAgent\n\nIf this was not you, reset your password now: $link\n";
    return send_mail($user['email'], SYSTEM_NAME . ' - Your password was changed', $html, $text);
}
