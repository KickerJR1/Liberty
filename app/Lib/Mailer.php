<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Lib
 * @brief    Library component for Mailer.
 */
namespace App\Lib;

use App\Core\Config;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = $this->resolveConfig($config);
    }

    public function send($to, string $subject, string $body, bool $isHtml = true, array $attachments = []): bool
    {
        $mailer = new PHPMailer(true);
        try {
            $this->applyServerSettings($mailer);
            $this->applyRecipients($mailer, $to);
            $mailer->Subject = $subject;
            if ($isHtml) {
                $mailer->isHTML(true);
                $mailer->Body = $body;
                $mailer->AltBody = strip_tags($body);
            } else {
                $mailer->isHTML(false);
                $mailer->Body = $body;
            }

            foreach ($attachments as $attachment) {
                if (is_array($attachment)) {
                    $mailer->addAttachment($attachment['path'], $attachment['name'] ?? '');
                } else {
                    $mailer->addAttachment($attachment);
                }
            }

            return $mailer->send();
        } catch (Exception $e) {
            error_log('Mailer error: ' . $e->getMessage());
            return false;
        }
    }

    private function resolveConfig(array $config): array
    {
        $core = Config::get('mail', []);
        $merged = array_merge($core, $config);

        return [
            'host' => $merged['host'] ?? env('MAIL_HOST', '127.0.0.1'),
            'port' => (int)($merged['port'] ?? env('MAIL_PORT', 587)),
            'username' => $merged['username'] ?? env('MAIL_USERNAME'),
            'password' => $merged['password'] ?? env('MAIL_PASSWORD'),
            'from_email' => $merged['from_email'] ?? env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
            'from_name' => $merged['from_name'] ?? env('MAIL_FROM_NAME', env('APP_NAME', 'My PHP Site')),
            'encryption' => $merged['encryption'] ?? env('MAIL_ENCRYPTION', ''),
            'auth' => array_key_exists('auth', $merged) ? (bool)$merged['auth'] : (bool)env('MAIL_AUTH', true),
            'debug' => (int)($merged['debug'] ?? env('MAIL_DEBUG', 0)),
        ];
    }

    private function applyServerSettings(PHPMailer $mailer): void
    {
        $mailer->isSMTP();
        $mailer->Host = $this->config['host'];
        $mailer->Port = $this->config['port'];
        $mailer->SMTPAuth = $this->config['auth'];
        if ($mailer->SMTPAuth) {
            $mailer->Username = $this->config['username'];
            $mailer->Password = $this->config['password'];
        }
        if (!empty($this->config['encryption'])) {
            $mailer->SMTPSecure = $this->config['encryption'];
        }
        $mailer->SMTPDebug = $this->config['debug'];
        $mailer->Debugoutput = static function ($str, $level) {
            error_log('[SMTP][' . $level . '] ' . trim($str));
        };
        $mailer->setFrom($this->config['from_email'], $this->config['from_name']);
    }

    private function applyRecipients(PHPMailer $mailer, $to): void
    {
        if (empty($to)) {
            return;
        }

        if (is_array($to) && (array_key_exists('email', $to) || array_key_exists('name', $to))) {
            $addresses = [$to];
        } else {
            $addresses = is_array($to) ? $to : [$to];
        }

        foreach ($addresses as $recipient) {
            $email = '';
            $name = null;

            if (is_array($recipient)) {
                $email = $recipient['email'] ?? ($recipient[0] ?? '');
                $name = $recipient['name'] ?? ($recipient[1] ?? null);
            } else {
                $email = $recipient;
            }

            if ($email) {
                $mailer->addAddress($email, $name);
            }
        }
    }
}
