<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Core\ValidationException;
use App\Repositories\Contracts\PasswordResetRepository;
use App\Repositories\Contracts\UserRepository;
use App\Support\Mailer;
use RuntimeException;
use Throwable;

final class PasswordResetService
{
    private const OTP_TTL = 300; // 5 menit
    private const RESEND_COOLDOWN = 60; // 60 detik
    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordResetRepository $tokens,
        private readonly Mailer $mailer,
        private readonly Session $session,
    ) {
    }

    public function request(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $user = $this->users->findActiveByEmail($email);

        if ($user === null) {
            return;
        }

        // Cegah pengiriman OTP berulang dalam 60 detik.
        $existing = $this->tokens->find($email);

        if ($existing !== null) {
            $created = strtotime((string) ($existing['created_at'] ?? ''));

            if ($created !== false && $created + self::RESEND_COOLDOWN > time()) {
                return;
            }
        }

        // Buat OTP enam digit, termasuk kemungkinan angka nol di depan.
        $otp = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        // Simpan hash OTP, bukan OTP asli.
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        $this->tokens->put($email, $otpHash);

        try {
            $this->mailer->send(
                $email,
                'Kode OTP Reset Password CompHub',
                "Halo {$user['name']},\n\n"
                . "Gunakan kode OTP berikut untuk mengatur ulang kata sandi:\n\n"
                . "{$otp}\n\n"
                . "Kode berlaku selama 5 menit.\n"
                . "Jangan berikan kode ini kepada siapa pun.\n"
            );
        } catch (Throwable $e) {
            $this->tokens->delete($email);

            error_log('Gagal mengirim OTP: ' . $e->getMessage());

            throw new RuntimeException('Email OTP gagal dikirim.');
        }
    }

    public function reset(string $email, string $otp, string $password): void
    {
        $email = mb_strtolower(trim($email));
        $otp = trim($otp);

        $row = $this->tokens->find($email);

        if ($row === null) {
            throw new ValidationException([
                'otp' => ['Kode OTP tidak valid atau sudah kedaluwarsa.']
            ]);
        }

        $created = strtotime((string) ($row['created_at'] ?? ''));

        if (
            $created === false ||
            $created + self::OTP_TTL < time()
        ) {
            $this->tokens->delete($email);

            throw new ValidationException([
                'otp' => ['Kode OTP sudah kedaluwarsa.']
            ]);
        }

        if ((int) ($row['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $this->tokens->delete($email);

            throw new ValidationException([
                'otp' => ['Batas percobaan OTP telah tercapai. Minta kode baru.']
            ]);
        }

        if (
            !preg_match('/^\d{6}$/', $otp) ||
            !password_verify($otp, (string) $row['token'])
        ) {
            $this->tokens->incrementAttempts($email);

            throw new ValidationException([
                'otp' => ['Kode OTP yang kamu masukkan salah.']
            ]);
        }

        $user = $this->users->findByEmail($email);

        if ($user === null) {
            $this->tokens->delete($email);

            throw new ValidationException([
                'email' => ['Akun tidak ditemukan.']
            ]);
        }

        $this->users->updatePassword(
            (int) $user['id'],
            password_hash($password, PASSWORD_DEFAULT)
        );

        $this->users->setRememberToken((int) $user['id'], null);

        $this->tokens->delete($email);

        if ($this->session->get('auth_user_id') !== null) {
            $this->session->invalidateOthersForUser(
                (int) $user['id'],
                $this->session->id()
            );
        }
    }
}
