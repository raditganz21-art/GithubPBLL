<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizer;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Controllers\Controller;
use App\Services\UploadService;

final class OrganizerAuthController extends Controller
{
    public function __construct(
        View $view,
        private readonly Database $database,
        private readonly UploadService $uploader,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function showLogin(): Response
    {
        return $this->renderPage('auth/organizer-login', [
            'title' => 'Masuk Penyelenggara',
        ]);
    }

    public function login(Request $request): Response
    {
        try {
            $email = mb_strtolower(trim((string) $request->input('email', '')), 'UTF-8');
            $password = (string) $request->input('password', '');

            if ($email === '' || $password === '') {
                $this->flashMessage('error', 'Email dan password penyelenggara wajib diisi.');
                return $this->redirect(url('/organizer/login'));
            }

            $user = $this->database->selectOne(
                "SELECT * FROM users WHERE LOWER(email) = :email AND role = 'provider' LIMIT 1",
                ['email' => $email],
            );

            $storedHash = (string) ($user['password'] ?? ($user['password_hash'] ?? ''));

            if ($user === null || $storedHash === '' || ! password_verify($password, $storedHash)) {
                $this->flashMessage('error', 'Email atau password penyelenggara tidak valid.');
                return $this->redirect(url('/organizer/login'));
            }

            $accountStatus = (string) ($user['account_status'] ?? ($user['status'] ?? 'active'));
            if ($accountStatus !== 'active') {
                $this->flashMessage('error', 'Akun penyelenggara sedang dinonaktifkan.');
                return $this->redirect(url('/organizer/login'));
            }

            $profile = $this->database->selectOne(
                'SELECT * FROM provider_profiles WHERE user_id = :uid LIMIT 1',
                ['uid' => (int) $user['id']],
            );

            if ($profile === null) {
                $this->flashMessage('error', 'Profil kelembagaan penyelenggara tidak ditemukan.');
                return $this->redirect(url('/organizer/login'));
            }

            $verificationStatus = (string) ($profile['verification_status'] ?? 'pending');
            if ($verificationStatus === 'pending') {
                $this->flashMessage('warning', 'Akun penyelenggara berstatus Menunggu Verifikasi. Silakan tunggu pemeriksaan dokumen oleh Administrator.');
                return $this->redirect(url('/organizer/login'));
            }

            if ($verificationStatus === 'rejected') {
                $reason = trim((string) ($profile['rejection_reason'] ?? 'Dokumen keabsahan belum memenuhi syarat.'));
                $this->flashMessage('error', 'Pendaftaran penyelenggara ditolak: ' . $reason);
                return $this->redirect(url('/organizer/login'));
            }

            if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
                session_start();
            }
            if (PHP_SAPI !== 'cli') {
                session_regenerate_id(true);
            }

            $_SESSION['organizer_user_id'] = (int) $user['id'];
            $_SESSION['organizer_profile_id'] = (int) $profile['id'];
            $_SESSION['organizer_name'] = (string) ($profile['organization_name'] ?? ($user['name'] ?? 'Penyelenggara'));

            try {
                $this->auth->login($user, false);
            } catch (\Throwable) {
                // Tetap lanjut dengan sesi penyelenggara jika enum role berbeda
            }

            $this->flashMessage('status', 'Selamat datang di Dashboard Penyelenggara CompHub.');

            return $this->redirect(url('/organizer/dashboard'));
        } catch (\Throwable $e) {
            $this->logInternalError('Organizer login failed', $e);
            $this->flashMessage('error', 'Terjadi kendala saat memproses login penyelenggara. Silakan coba lagi.');
            return $this->redirect(url('/organizer/login'));
        }
    }

    public function showRegister(): Response
    {
        return $this->renderPage('auth/organizer-register', [
            'title' => 'Daftar Penyelenggara',
        ]);
    }

    public function register(Request $request): Response
    {
        $organizerName = trim((string) $request->input('organizer_name', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')), 'UTF-8');
        $password = (string) $request->input('password', '');
        $passwordConfirm = (string) $request->input('password_confirmation', '');
        $providerType = trim((string) $request->input('provider_type', ''));
        $institutionName = trim((string) $request->input('institution_name', ''));

        $allowedTypes = ['kampus', 'organisasi', 'perusahaan'];
        if (
            $organizerName === ''
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! in_array($providerType, $allowedTypes, true)
            || $institutionName === ''
        ) {
            $this->flashMessage('error', 'Lengkapi seluruh data identitas kelembagaan penyelenggara dengan benar.');
            return $this->redirect(url('/organizer/register'));
        }

        if (mb_strlen($password) < 8 || $password !== $passwordConfirm) {
            $this->flashMessage('error', 'Password minimal 8 karakter dan harus sama dengan konfirmasi password.');
            return $this->redirect(url('/organizer/register'));
        }

        $existing = $this->database->selectOne(
            'SELECT id FROM users WHERE LOWER(email) = :email LIMIT 1',
            ['email' => $email],
        );
        if ($existing !== null) {
            $this->flashMessage('error', 'Email resmi tersebut sudah terdaftar di sistem.');
            return $this->redirect(url('/organizer/register'));
        }

        try {
            $doc = $this->uploader->storeVerificationDocument($_FILES['verification_document'] ?? []);
        } catch (\Throwable $e) {
            $this->flashMessage('error', $e->getMessage());
            return $this->redirect(url('/organizer/register'));
        }

        try {
            $this->database->execute(
                "ALTER TABLE provider_profiles
                    ADD COLUMN IF NOT EXISTS provider_type VARCHAR(32) NOT NULL DEFAULT 'organisasi',
                    ADD COLUMN IF NOT EXISTS verification_document_path VARCHAR(255) NULL,
                    ADD COLUMN IF NOT EXISTS verification_document_original_name VARCHAR(255) NULL,
                    ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL,
                    ADD COLUMN IF NOT EXISTS verified_at TIMESTAMPTZ NULL,
                    ADD COLUMN IF NOT EXISTS verified_by BIGINT NULL",
            );
        } catch (\Throwable) {
            // Abaikan jika hak akses ALTER TABLE dibatasi
        }

        try {
            $this->database->transaction(function (Database $db) use (
                $organizerName,
                $email,
                $password,
                $providerType,
                $institutionName,
                $doc,
            ): void {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $userKnownValues = [
                    'name' => $organizerName,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'password_hash' => $hashedPassword,
                    'role' => 'provider',
                    'status' => 'active',
                    'account_status' => 'active',
                    'is_active' => true,
                ];
                [$userCols, $userPlaceholders, $userParams] = $this->buildInsertPayload($db, 'users', $userKnownValues, $organizerName);

                $userId = $db->insert(
                    'INSERT INTO users (' . implode(', ', $userCols) . ')
                     VALUES (' . implode(', ', $userPlaceholders) . ')
                     RETURNING id',
                    $userParams,
                );

                $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($institutionName, 'UTF-8')), '-');
                $slug = ($baseSlug !== '' ? $baseSlug : 'penyelenggara') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);

                $profileKnownValues = [
                    'user_id' => $userId,
                    'organization_name' => $institutionName,
                    'slug' => $slug,
                    'campus_name' => $providerType === 'kampus' ? $institutionName : null,
                    'contact_email' => $email,
                    'email' => $email,
                    'provider_type' => $providerType,
                    'verification_document_path' => $doc['stored_filename'],
                    'verification_document_original_name' => $doc['original_name'],
                    'verification_status' => 'pending',
                ];
                [$profCols, $profPlaceholders, $profParams] = $this->buildInsertPayload($db, 'provider_profiles', $profileKnownValues, $institutionName);

                $db->execute(
                    'INSERT INTO provider_profiles (' . implode(', ', $profCols) . ')
                     VALUES (' . implode(', ', $profPlaceholders) . ')',
                    $profParams,
                );
            });
        } catch (\Throwable $e) {
            $this->logInternalError('Organizer registration failed', $e);
            $this->flashMessage('error', 'Pendaftaran penyelenggara belum dapat diproses saat ini. Silakan periksa kembali data Anda atau coba beberapa saat lagi.');
            return $this->redirect(url('/organizer/register'));
        }

        $this->flashMessage('status', 'Pendaftaran penyelenggara berhasil dikirim. Status Anda saat ini: Menunggu Verifikasi Admin.');
        return $this->redirect(url('/organizer/login'));
    }

    public function showStatus(Request $request): Response
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')), 'UTF-8');
        $statusResult = null;

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $statusResult = $this->database->selectOne(
                "SELECT pp.organization_name, pp.provider_type, pp.verification_status,
                        pp.verification_note, pp.rejection_reason, pp.verified_at, pp.created_at,
                        u.name AS pic_name, u.email AS user_email
                 FROM provider_profiles pp
                 INNER JOIN users u ON u.id = pp.user_id
                 WHERE LOWER(u.email) = :email OR LOWER(pp.official_email) = :email
                 LIMIT 1",
                ['email' => $email],
            );

            if ($statusResult === null) {
                $this->flashMessage('error', 'Email institusi tersebut belum terdaftar sebagai penyelenggara di CompHub.');
            }
        }

        return $this->renderPage('auth/organizer-status', [
            'title' => 'Cek Status Verifikasi Penyelenggara',
            'checkedEmail' => $email,
            'statusResult' => $statusResult,
        ]);
    }

    /**
     * @param array<string, mixed> $knownValues
     * @return array{0: list<string>, 1: list<string>, 2: array<string, mixed>}
     */
    private function buildInsertPayload(
        Database $db,
        string $tableName,
        array $knownValues,
        string $fallbackText,
    ): array {
        $columnsMeta = $db->select(
            "SELECT column_name, is_nullable, column_default, data_type
             FROM information_schema.columns
             WHERE table_schema = 'public' AND table_name = :table_name",
            ['table_name' => $tableName],
        );

        $cols = [];
        $placeholders = [];
        $params = [];

        foreach ($columnsMeta as $col) {
            $colName = (string) $col['column_name'];
            $isNullable = (string) $col['is_nullable'] === 'YES';
            $hasDefault = $col['column_default'] !== null;
            $dataType = (string) $col['data_type'];

            if ($colName === 'id') {
                continue;
            }

            if ($colName === 'created_at' || $colName === 'updated_at') {
                $cols[] = $colName;
                $placeholders[] = 'now()';
                continue;
            }

            if (array_key_exists($colName, $knownValues)) {
                $val = $knownValues[$colName];
                if ($val === null && ! $isNullable) {
                    $val = $fallbackText;
                }
                $cols[] = $colName;
                $placeholders[] = ':' . $colName;
                $params[$colName] = $val;
                continue;
            }

            if (! $isNullable && ! $hasDefault) {
                $cols[] = $colName;
                $placeholders[] = ':' . $colName;
                $params[$colName] = match (true) {
                    in_array($dataType, ['integer', 'bigint', 'smallint', 'numeric'], true) => 0,
                    $dataType === 'boolean' => true,
                    default => '-',
                };
            }
        }

        return [$cols, $placeholders, $params];
    }

    private function logInternalError(string $context, \Throwable $exception): void
    {
        $logDir = dirname(__DIR__, 4) . '/storage/logs';
        if (! is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $context,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
        );
        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND);
    }

    private function flashMessage(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            session_start();
        }
        $_SESSION['_flash'][$type] = $message;
        $_SESSION['flash'][$type] = $message;
    }
}