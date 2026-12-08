<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Config;
use RuntimeException;
use Throwable;

final class ResendMailer implements Mailer
{
    public function send(string $to, string $subject, string $body): void
    {
        // Ambil konfigurasi Resend dari config/app.php.
        $apiKey = (string) Config::get('app.mail.resend_api_key', '');
        $fromAddress = (string) Config::get('app.mail.from_address', '');
        $fromName = (string) Config::get('app.mail.from_name', 'CompHub');

        // Pastikan konfigurasi wajib tersedia.
        if ($apiKey === '' || $fromAddress === '') {
            throw new RuntimeException(
                'Konfigurasi Resend belum lengkap.'
            );
        }

        try {
            // Inisialisasi Resend menggunakan API Key.
            $resend = \Resend::client($apiKey);

            // Kirim email menggunakan Resend API.
            $resend->emails->send([
                'from' => sprintf('%s <%s>', $fromName, $fromAddress),
                'to' => [$to],
                'subject' => $subject,
                'text' => $body,
            ]);

        } catch (Throwable $e) {
            error_log('Resend API error: ' . $e->getMessage());

            throw new RuntimeException(
                'Gagal mengirim email melalui Resend.'
            );
        }
    }
}
