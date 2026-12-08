<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Config;
use RuntimeException;
use Throwable;

final class BrevoMailer implements Mailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function send(string $to, string $subject, string $body): void
    {
        $apiKey = (string) Config::get('app.mail.brevo_api_key', '');
        $fromAddress = (string) Config::get('app.mail.from_address', '');
        $fromName = (string) Config::get('app.mail.from_name', 'CompHub');

        if ($apiKey === '' || $fromAddress === '') {
            throw new RuntimeException('Konfigurasi Brevo belum lengkap.');
        }

        $payload = json_encode([
            'sender' => ['name' => $fromName, 'email' => $fromAddress],
            'to' => [['email' => $to]],
            'subject' => $subject,
            'textContent' => $body,
        ], JSON_THROW_ON_ERROR);

        try {
            $ch = curl_init(self::ENDPOINT);

            if ($ch === false) {
                throw new RuntimeException('cURL tidak dapat diinisialisasi.');
            }

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => [
                    'accept: application/json',
                    'content-type: application/json',
                    'api-key: ' . $apiKey,
                ],
            ]);

            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                throw new RuntimeException('Koneksi ke Brevo gagal: ' . $error);
            }

            if ($status < 200 || $status >= 300) {
                throw new RuntimeException('Brevo HTTP ' . $status . ': ' . $response);
            }
        } catch (Throwable $e) {
            error_log('Brevo API error: ' . $e->getMessage());

            throw new RuntimeException('Gagal mengirim email melalui Brevo.');
        }
    }
}
