<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Env;

final class BrevoMailer implements Mailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function send(string $to, string $subject, string $body): void
    {
        $html = str_contains($body, '<')
            ? $body
            : '<div style="font-family:sans-serif;line-height:1.6;color:#1e293b;">' . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')) . '</div>';

        $this->sendTransactional($to, '', $subject, $html);
    }

    /**
     * Mengirim email transaksional ke Brevo dan mengembalikan status lengkap respons API.
     *
     * @return array{success: bool, http_code: int, message_id: ?string, error: ?string}
     */
    public function sendTransactional(string $toEmail, string $toName, string $subject, string $htmlContent): array
    {
        $apiKey = trim((string) Env::get('BREVO_API_KEY', ''));
        if ($apiKey === '') {
            $apiKey = trim((string) Env::get('RESEND_API_KEY', ''));
        }

        $senderEmail = trim((string) Env::get('BREVO_SENDER_EMAIL', ''));
        if ($senderEmail === '') {
            $senderEmail = trim((string) Env::get('MAIL_FROM_ADDRESS', ''));
        }

        $senderName = trim((string) Env::get('BREVO_SENDER_NAME', ''));
        if ($senderName === '') {
            $senderName = trim((string) Env::get('MAIL_FROM_NAME', 'CompHub'));
        }

        if ($apiKey === '' || $senderEmail === '') {
            return [
                'success' => false,
                'http_code' => 0,
                'message_id' => null,
                'error' => 'Konfigurasi BREVO_API_KEY atau BREVO_SENDER_EMAIL belum diatur pada .env.',
            ];
        }

        $payload = [
            'sender' => [
                'name' => $senderName,
                'email' => $senderEmail,
            ],
            'to' => [
                [
                    'email' => $toEmail,
                    'name' => $toName !== '' ? $toName : $toEmail,
                ],
            ],
            'subject' => $subject,
            'htmlContent' => $htmlContent,
        ];

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false || $curlError !== '') {
            return [
                'success' => false,
                'http_code' => $httpCode,
                'message_id' => null,
                'error' => 'cURL error: ' . $curlError,
            ];
        }

        $decoded = json_decode((string) $rawResponse, true);
        $messageId = is_array($decoded) ? ($decoded['messageId'] ?? null) : null;

        if ($httpCode >= 200 && $httpCode < 300 && is_string($messageId) && $messageId !== '') {
            return [
                'success' => true,
                'http_code' => $httpCode,
                'message_id' => $messageId,
                'error' => null,
            ];
        }

        $apiError = is_array($decoded) ? ($decoded['message'] ?? (string) $rawResponse) : (string) $rawResponse;

        return [
            'success' => false,
            'http_code' => $httpCode,
            'message_id' => null,
            'error' => mb_substr($apiError, 0, 500),
        ];
    }
}