<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizer;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Controllers\Controller;
use App\Services\OrganizerNotificationMailer;

final class OrganizerEventController extends Controller
{
    /** @var array<string, string> */
    private const ALLOWED_CATEGORIES = [
        'lomba' => 'Lomba',
        'seminar' => 'Seminar',
        'webinar' => 'Webinar',
    ];

    /** @var array<string, string> */
    private const ALLOWED_TOPICS = [
        'umum' => 'Umum',
        'teknologi' => 'Teknologi',
        'bisnis' => 'Bisnis',
        'akademik' => 'Akademik',
    ];

    public function __construct(
        View $view,
        private readonly Database $database,
    ) {
        parent::__construct($view);
    }

    public function create(): Response
    {
        $profile = $this->resolveVerifiedOrganizerProfile();
        if ($profile === null) {
            return $this->redirect(url('/organizer/login'));
        }

        $this->ensureTopicRows();

        $topics = $this->database->select(
            "SELECT id, name, slug FROM categories WHERE slug IN ('umum', 'teknologi', 'bisnis', 'akademik') ORDER BY id ASC"
        );

        return $this->renderPage('organizer/events/create', [
            'title' => 'Ajukan Kegiatan Baru',
            'profile' => $profile,
            'topics' => $topics,
        ]);
    }

    public function store(Request $request): Response
    {
        $profile = $this->resolveVerifiedOrganizerProfile();
        if ($profile === null) {
            return $this->redirect(url('/organizer/login'));
        }

        $this->ensureTopicRows();

        $categorySlug = mb_strtolower(trim((string) $request->input('event_type', '')), 'UTF-8');
        $topicSlug = mb_strtolower(trim((string) $request->input('topic_slug', '')), 'UTF-8');
        $title = trim((string) $request->input('title', ''));
        $mode = mb_strtolower(trim((string) $request->input('mode', 'online')), 'UTF-8');
        $location = trim((string) $request->input('location', ''));
        $registrationOpenRaw = trim((string) $request->input('registration_open_at', ''));
        $deadlineRaw = trim((string) $request->input('registration_deadline', ''));
        $registrationUrl = trim((string) $request->input('registration_url', ''));
        $summary = trim((string) $request->input('summary', ''));
        $description = trim((string) $request->input('description', ''));
        $requirements = trim((string) $request->input('requirements', ''));
        $benefits = trim((string) $request->input('benefits', ''));
        $contactEmail = trim((string) $request->input('organizer_email', (string) ($profile['official_email'] ?? '')));

        $errors = [];

        if (! array_key_exists($categorySlug, self::ALLOWED_CATEGORIES)) {
            $errors[] = 'Pilih Kategori kegiatan yang valid (Lomba, Seminar, atau Webinar).';
        }
        if (! array_key_exists($topicSlug, self::ALLOWED_TOPICS)) {
            $errors[] = 'Pilih Topik kegiatan yang valid (Umum, Teknologi, Bisnis, atau Akademik).';
        }
        if ($title === '' || mb_strlen($title) < 5) {
            $errors[] = 'Judul kegiatan wajib diisi minimal 5 karakter.';
        }
        if (! in_array($mode, ['online', 'offline', 'hybrid'], true)) {
            $errors[] = 'Mode pelaksanaan tidak valid.';
        }
        if ($mode !== 'online' && $location === '') {
            $errors[] = 'Lokasi fisik wajib diisi untuk mode Offline atau Hybrid.';
        }
        if ($deadlineRaw === '') {
            $errors[] = 'Tenggat waktu pendaftaran wajib diisi.';
        }
        if ($registrationUrl === '' || filter_var($registrationUrl, FILTER_VALIDATE_URL) === false) {
            $errors[] = 'Tautan pendaftaran resmi wajib berupa URL valid (https://...).';
        }
        if ($summary === '' || mb_strlen($summary) < 10) {
            $errors[] = 'Ringkasan singkat kegiatan wajib diisi minimal 10 karakter.';
        }
        if ($description === '' || mb_strlen($description) < 20) {
            $errors[] = 'Deskripsi lengkap kegiatan wajib diisi minimal 20 karakter.';
        }

        $topicRow = $this->database->selectOne(
            'SELECT id FROM categories WHERE slug = :slug LIMIT 1',
            ['slug' => $topicSlug],
        );
        if ($topicRow === null) {
            $errors[] = 'Topik kegiatan tidak ditemukan di database.';
        }

        $tz = new \DateTimeZone('Asia/Jakarta');
        $deadlineDt = null;
        $openDt = null;

        if ($deadlineRaw !== '') {
            try {
                $deadlineDt = new \DateTimeImmutable($deadlineRaw, $tz);
            } catch (\Throwable) {
                $errors[] = 'Format tanggal tenggat waktu pendaftaran tidak valid.';
            }
        }

        if ($registrationOpenRaw !== '') {
            try {
                $openDt = new \DateTimeImmutable($registrationOpenRaw, $tz);
            } catch (\Throwable) {
                $errors[] = 'Format tanggal pendaftaran dibuka tidak valid.';
            }
        }

        if ($openDt !== null && $deadlineDt !== null && $openDt > $deadlineDt) {
            $errors[] = 'Waktu pendaftaran dibuka tidak boleh melebihi tenggat waktu pendaftaran.';
        }

        if ($errors !== []) {
            $this->flashMessage('error', implode(' ', $errors));
            return $this->redirect(url('/organizer/events/create'));
        }

        $posterPath = $this->handlePosterUpload();
        $slug = $this->generateUniqueSlug($title);

        $availableColumns = $this->fetchEventColumns();
        $deadlineIso = $deadlineDt?->format('Y-m-d H:i:sP');
        $openIso = $openDt?->format('Y-m-d H:i:sP');

        // Waktu mulai & selesai disinkronkan otomatis dari tenggat waktu pendaftaran
        $knownValues = [
            'provider_profile_id' => (int) $profile['id'],
            'category_id' => (int) $topicRow['id'],
            'event_type' => $categorySlug,
            'title' => $title,
            'slug' => $slug,
            'summary' => $summary,
            'description' => $description,
            'requirements' => $requirements !== '' ? $requirements : null,
            'benefits' => $benefits !== '' ? $benefits : null,
            'mode' => $mode,
            'location' => $location !== '' ? $location : 'Online',
            'registration_open_at' => $openIso,
            'registration_deadline' => $deadlineIso,
            'event_start_at' => $deadlineIso,
            'event_end_at' => $deadlineIso,
            'is_deadline_estimated' => false,
            'registration_url' => $registrationUrl,
            'organizer_name' => (string) $profile['organization_name'],
            'organizer_email' => $contactEmail !== '' ? $contactEmail : null,
            'poster_path' => $posterPath,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:sP'),
            'updated_at' => date('Y-m-d H:i:sP'),
        ];

        $insertCols = [];
        $placeholders = [];
        $params = [];

        foreach ($knownValues as $col => $val) {
            if (in_array($col, $availableColumns, true)) {
                $insertCols[] = $col;
                $placeholders[] = ':' . $col;
                $params[$col] = $val;
            }
        }

        $sql = sprintf(
            'INSERT INTO events (%s) VALUES (%s)',
            implode(', ', $insertCols),
            implode(', ', $placeholders),
        );
        $this->database->execute($sql, $params);

        try {
            (new OrganizerNotificationMailer($this->database))
                ->sendEventSubmitted($knownValues, $profile, $contactEmail);
        } catch (\Throwable) {
        }

        $this->flashMessage('status', 'Pengajuan kegiatan berhasil dikirim dan saat ini berstatus Menunggu Verifikasi Admin.');

        return $this->redirect(url('/organizer/dashboard'));
    }

    private function ensureTopicRows(): void
    {
        foreach (self::ALLOWED_TOPICS as $slug => $name) {
            $exists = $this->database->selectOne(
                'SELECT id FROM categories WHERE slug = :slug LIMIT 1',
                ['slug' => $slug],
            );
            if ($exists === null) {
                $this->database->execute(
                    'INSERT INTO categories (name, slug, description, created_at) VALUES (:name, :slug, :desc, now())',
                    [
                        'name' => $name,
                        'slug' => $slug,
                        'desc' => 'Topik kegiatan bidang ' . $name,
                    ],
                );
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveVerifiedOrganizerProfile(): ?array
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }

        $userId = (int) ($_SESSION['organizer_user_id'] ?? 0);
        if ($userId <= 0) {
            $this->flashMessage('error', 'Silakan masuk terlebih dahulu sebagai penyelenggara.');
            return null;
        }

        $profile = $this->database->selectOne(
            "SELECT pp.*, u.account_status
             FROM provider_profiles pp
             INNER JOIN users u ON u.id = pp.user_id
             WHERE pp.user_id = :uid AND u.role = 'provider'
             LIMIT 1",
            ['uid' => $userId],
        );

        if ($profile === null || (string) $profile['verification_status'] !== 'verified') {
            $this->flashMessage('error', 'Hanya penyelenggara berstatus Terverifikasi yang dapat mengajukan kegiatan.');
            return null;
        }

        return $profile;
    }

    private function handlePosterUpload(): ?string
    {
        if (! isset($_FILES['poster']) || ! is_array($_FILES['poster'])) {
            return null;
        }
        $file = $_FILES['poster'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || ! is_uploaded_file((string) $file['tmp_name'])) {
            return null;
        }
        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (! isset($extMap[$mime])) {
            return null;
        }

        $targetDir = dirname(__DIR__, 4) . '/public/uploads/posters';
        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            return null;
        }

        $filename = 'poster_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
        if (! move_uploaded_file((string) $file['tmp_name'], $targetDir . '/' . $filename)) {
            return null;
        }

        return 'uploads/posters/' . $filename;
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($title, 'UTF-8')) ?? 'kegiatan';
        $base = trim($base, '-') ?: 'kegiatan';
        $candidate = $base;
        $counter = 2;

        while ($this->database->selectOne('SELECT id FROM events WHERE slug = :s LIMIT 1', ['s' => $candidate]) !== null) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @return list<string>
     */
    private function fetchEventColumns(): array
    {
        $rows = $this->database->select(
            "SELECT column_name
             FROM information_schema.columns
             WHERE table_schema = 'public' AND table_name = 'events'"
        );

        return array_map(static fn (array $r): string => (string) $r['column_name'], $rows);
    }

    private function flashMessage(string $key, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        $_SESSION['_flash'][$key] = $message;
        $_SESSION[$key] = $message;
    }
}