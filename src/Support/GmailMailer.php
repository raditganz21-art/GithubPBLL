<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Env;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class GmailMailer implements Mailer
{
    public function send(string $to, string $subject, string $body): void
    {
        $username = Env::get('MAIL_USERNAME', '') ?? '';
        $password = Env::get('MAIL_PASSWORD', '') ?? '';

        if ($username === '' || $password === '') {
            throw new RuntimeException('Konfigurasi Gmail SMTP belum lengkap.');
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->CharSet = 'UTF-8';
            $mail->setFrom($username, 'CompHub');
            $mail->addAddress($to);
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();
        } catch (Throwable $e) {
            error_log('Gmail SMTP error: ' . $e->getMessage());
            throw new RuntimeException('Gagal mengirim email.');
        }
    }
}