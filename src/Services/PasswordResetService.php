<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Core\ValidationException;
use App\Repositories\Contracts\PasswordResetRepository;
use App\Repositories\Contracts\UserRepository;
use App\Support\BrevoMailer;
use App\Support\Mailer;

final class PasswordResetService
{
    private const OTP_TTL_SECONDS = 900; // 15 menit

    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordResetRepository $tokens,
        private readonly Mailer $mailer,
        private readonly Session $session,
    ) {
    }

    /**
     * Mengirim kode OTP 6-digit ke email User atau Penyelenggara via Brevo API.
     */
    public function request(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $user = $this->findEligibleAccount($email);

        if ($user === null) {
            // Hindari enumerasi akun, tetap kembalikan alur normal
            return;
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->tokens->put($email, hash('sha256', $otp));

        $roleLabel = ($user['role'] ?? 'user') === 'provider' ? 'Akun Penyelenggara' : 'Akun Pengguna';
        $safeName = htmlspecialchars((string) ($user['name'] ?? 'Pengguna'), ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <h2 style="margin:0 0 8px;color:#1d4ed8;">Kode OTP Atur Ulang Kata Sandi</h2>
    <p style="margin:0 0 16px;font-size:14px;color:#475569;">Halo <strong>{$safeName}</strong> ({$roleLabel} CompHub),</p>
    <p style="margin:0 0 16px;font-size:14px;">Gunakan kode verifikasi OTP 6-digit berikut untuk mengatur ulang kata sandi akun Anda:</p>
    <div style="text-align:center;margin:20px 0;padding:16px;background:#f1f5f9;border-radius:10px;letter-spacing:8px;font-size:30px;font-weight:700;color:#0f172a;">
        {$otp}
    </div>
    <p style="margin:0 0 8px;font-size:13px;color:#64748b;">Kode OTP berlaku selama <strong>15 menit</strong> dan hanya dapat digunakan satu kali.</p>
    <p style="margin:0;font-size:13px;color:#64748b;">Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.</p>
</div>
HTML;

        $brevo = new BrevoMailer();
        $result = $brevo->sendTransactional(
            $email,
            (string) ($user['name'] ?? ''),
            "Kode OTP Atur Ulang Kata Sandi CompHub: {$otp}",
            $html,
        );

        if (! $result['success']) {
            $logDir = dirname(__DIR__, 2) . '/storage/logs';
            if (! is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents(
                $logDir . '/app.log',
                sprintf("[%s] Brevo OTP failed for %s (HTTP %d): %s\n", date('Y-m-d H:i:s'), $email, $result['http_code'], (string) $result['error']),
                FILE_APPEND,
            );
            throw new ValidationException([
                'email' => ['Gagal mengirim kode OTP melalui Brevo: ' . ($result['error'] ?? 'Periksa konfigurasi API Brevo.')],
            ]);
        }
    }

    /**
     * Verifikasi kode OTP 6-digit dan simpan kata sandi baru.
     */
    public function reset(string $email, string $otp, string $password): string
    {
        $email = mb_strtolower(trim($email));
        $otp = preg_replace('/\D+/', '', trim($otp)) ?? '';

        if (strlen($otp) !== 6) {
            throw new ValidationException(['otp' => ['Kode OTP harus terdiri dari 6 digit angka.']]);
        }

        $row = $this->tokens->find($email);
        if ($row === null || ! hash_equals((string) $row['token'], hash('sha256', $otp))) {
            throw new ValidationException(['otp' => ['Kode OTP tidak valid atau salah.']]);
        }

        $created = strtotime((string) ($row['created_at'] ?? ''));
        if ($created === false || ($created + self::OTP_TTL_SECONDS) < time()) {
            $this->tokens->delete($email);
            throw new ValidationException(['otp' => ['Kode OTP sudah kedaluwarsa (melebihi 15 menit). Silakan minta kode baru.']]);
        }

        $user = $this->findEligibleAccount($email);
        if ($user === null) {
            $this->tokens->delete($email);
            throw new ValidationException(['email' => ['Akun tidak ditemukan atau sedang dinonaktifkan.']]);
        }

        $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        $this->users->setRememberToken((int) $user['id'], null);
        $this->tokens->delete($email);

        if ($this->session->get('auth_user_id') !== null) {
            $this->session->invalidateOthersForUser((int) $user['id'], $this->session->id());
        }

        return (string) ($user['role'] ?? 'user');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findEligibleAccount(string $email): ?array
    {
        $user = $this->users->findActiveByEmail($email);
        if ($user !== null) {
            return $user;
        }

        $db = Database::connectFromConfig();
        return $db->selectOne(
            "SELECT * FROM users WHERE LOWER(email) = :email AND account_status = 'active' LIMIT 1",
            ['email' => $email],
        );
    }
}