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

final class OrganizerEventController extends Controller
{
    public function __construct(
        View $view,
        private readonly Database $database,
        private readonly UploadService $uploader,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function create(): Response
    {
        $profile = $this->getVerifiedProfile();
        if ($profile === null) {
            return $this->redirect(url('/organizer/login'));
        }

        try {
            $categories = $this->database->select(
                'SELECT id, name, slug FROM categories ORDER BY id ASC',
            );
        } catch (\Throwable) {
            $categories = [];
        }

        return $this->renderPage('organizer/events/create', [
            'title' => 'Ajukan Kegiatan Baru',
            'profile' => $profile,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): Response
    {
        $profile = $this->getVerifiedProfile();
        if ($profile === null) {
            return $this->redirect(url('/organizer/login'));
        }

        $eventType = trim((string) $request->input('event_type', ''));
        $title = trim((string) $request->input('title', ''));
        $categoryId = (int) $request->input('category_id', 0);
        $description = trim((string) $request->input('description', ''));
        $requirements = trim((string) $request->input('requirements', ''));
        $eventStartAt = trim((string) $request->input('event_start_at', ''));
        $eventEndAt = trim((string) $request->input('event_end_at', ''));
        $locationText = trim((string) $request->input('location_text', ''));
        $mode = trim((string) $request->input('mode', ''));
        $regStartAt = trim((string) $request->input('registration_start_at', ''));
        $regDeadline = trim((string) $request->input('registration_deadline', ''));
        $regUrl = trim((string) $request->input('registration_url', ''));
        $sourceUrl = trim((string) $request->input('source_url', ''));
        $sourceNote = trim((string) $request->input('source_note', ''));

        $validTypes = ['lomba', 'webinar', 'seminar'];
        $validModes = ['online', 'offline', 'hybrid'];

        if (
            ! in_array($eventType, $validTypes, true)
            || $title === ''
            || $categoryId <= 0
            || $description === ''
            || $eventStartAt === ''
            || $regDeadline === ''
            || ! in_array($mode, $validModes, true)
            || filter_var($regUrl, FILTER_VALIDATE_URL) === false
        ) {
            $this->flashMessage('error', 'Mohon lengkapi seluruh kolom wajib kegiatan dan pastikan tautan pendaftaran valid.');
            return $this->redirect(url('/organizer/events/create'));
        }

        if ($eventEndAt === '') {
            $eventEndAt = $eventStartAt;
        }

        try {
            $posterPath = $this->uploader->storePoster($_FILES['poster'] ?? []);
            $guidebookPath = $this->uploader->storeGuidebook($_FILES['guidebook'] ?? []);
        } catch (\Throwable $e) {
            $this->flashMessage('error', $e->getMessage());
            return $this->redirect(url('/organizer/events/create'));
        }

        try {
            $tz = new \DateTimeZone('Asia/Jakarta');
            $startIso = (new \DateTimeImmutable($eventStartAt, $tz))->format('Y-m-d H:i:sP');
            $endIso = (new \DateTimeImmutable($eventEndAt, $tz))->format('Y-m-d H:i:sP');
            $deadlineIso = (new \DateTimeImmutable($regDeadline, $tz))->format('Y-m-d H:i:sP');
            $regStartIso = $regStartAt !== '' ? (new \DateTimeImmutable($regStartAt, $tz))->format('Y-m-d H:i:sP') : null;

            $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($title, 'UTF-8')), '-');
            $slug = ($baseSlug !== '' ? $baseSlug : 'kegiatan') . '-' . substr(bin2hex(random_bytes(4)), 0, 6);

            $user = $this->auth->user() ?? auth_user();
            $userId = (int) ($_SESSION['organizer_user_id'] ?? ($user['id'] ?? 0));
            $contactEmail = (string) ($profile['contact_email'] ?? ($profile['email'] ?? ($user['email'] ?? '')));

            $knownValues = [
                'provider_profile_id' => (int) $profile['id'],
                'provider_id' => (int) $profile['id'],
                'submitted_by' => $userId > 0 ? $userId : null,
                'user_id' => $userId > 0 ? $userId : null,
                'category_id' => $categoryId,
                'event_type' => $eventType,
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'requirements' => $requirements !== '' ? $requirements : '-',
                'event_start_at' => $startIso,
                'event_end_at' => $endIso,
                'location_text' => $locationText !== '' ? $locationText : ucfirst($mode),
                'mode' => $mode,
                'registration_start_at' => $regStartIso,
                'registration_deadline' => $deadlineIso,
                'deadline_confirmed' => true,
                'registration_url' => $regUrl,
                'source_url' => $sourceUrl !== '' ? $sourceUrl : $regUrl,
                'source_note' => $sourceNote !== '' ? $sourceNote : null,
                'organizer_name' => (string) $profile['organization_name'],
                'organizer_email' => $contactEmail,
                'poster_path' => $posterPath,
                'guidebook_path' => $guidebookPath,
                'status' => 'pending',
                'risk_score' => 0,
            ];

            $columnsMeta = $this->database->select(
                "SELECT column_name, is_nullable, column_default, data_type
                 FROM information_schema.columns
                 WHERE table_schema = 'public' AND table_name = 'events'",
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

                if (in_array($colName, ['submitted_at', 'created_at', 'updated_at'], true)) {
                    $cols[] = $colName;
                    $placeholders[] = 'now()';
                    continue;
                }

                if (array_key_exists($colName, $knownValues)) {
                    $val = $knownValues[$colName];
                    if ($val === null && ! $isNullable) {
                        $val = '-';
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
                        $dataType === 'boolean' => false,
                        default => '-',
                    };
                }
            }

            $this->database->execute(
                'INSERT INTO events (' . implode(', ', $cols) . ')
                 VALUES (' . implode(', ', $placeholders) . ')',
                $params,
            );
        } catch (\Throwable $e) {
            $logDir = dirname(__DIR__, 4) . '/storage/logs';
            if (! is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents(
                $logDir . '/app.log',
                sprintf("[%s] Organizer event store failed: %s\n", date('Y-m-d H:i:s'), $e->getMessage()),
                FILE_APPEND,
            );
            $this->flashMessage('error', 'Pengajuan kegiatan belum dapat disimpan saat ini. Silakan periksa kembali seluruh isian Anda.');
            return $this->redirect(url('/organizer/events/create'));
        }

        $this->flashMessage('status', 'Pengajuan kegiatan berhasil dikirim dan saat ini berstatus Menunggu Verifikasi Admin.');
        return $this->redirect(url('/organizer/dashboard'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getVerifiedProfile(): ?array
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            session_start();
        }

        $user = $this->auth->user() ?? auth_user();
        $userId = (int) ($_SESSION['organizer_user_id'] ?? ($user['id'] ?? ($_SESSION['user_id'] ?? 0)));
        if ($userId <= 0) {
            return null;
        }

        $profile = $this->database->selectOne(
            'SELECT * FROM provider_profiles WHERE user_id = :uid LIMIT 1',
            ['uid' => $userId],
        );

        if ($profile === null || ($profile['verification_status'] ?? '') !== 'verified') {
            return null;
        }

        return $profile;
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