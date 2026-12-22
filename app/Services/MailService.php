<?php
declare(strict_types=1);

namespace App\Services;

class MailService
{
    public static function send(string $toEmail, string $subject, string $bodyText): bool
    {
        $transport = (string)Config::get('mail.transport', 'log');
        $fromEmail = (string)Config::get('mail.from_email', 'no-reply@example.com');
        $fromName = (string)Config::get('mail.from_name', 'Platform');

        if ($transport === 'mail' && function_exists('mail')) {
            $headers = [
                'From' => "{$fromName} <{$fromEmail}>",
                'X-Mailer' => 'PHP/' . PHP_VERSION,
                'Content-Type' => 'text/plain; charset=UTF-8',
            ];
            return mb_strlen($bodyText) > 0
                && mail($toEmail, $subject, $bodyText, implode("\r\n", $headers));
        }

        // Safe fallback: persist to log for the owner to relay (no silent "sent" claim).
        $dir = APP_ROOT . '/storage/logs';
        if (is_dir($dir)) {
            $entry = '[' . now_utc() . "] transport=log to={$toEmail} subject={$subject}" . PHP_EOL
                . $bodyText . PHP_EOL . str_repeat('-', 60) . PHP_EOL;
            return file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
        }
        return false;
    }
}
