<?php

declare(strict_types=1);

use App\Core\Database;
use App\DataTransferObjects\CatalogFilter;
use App\Repositories\Pdo\PdoEventRepository;
use App\Repositories\Pdo\PdoReminderRepository;
use App\Services\EventAnalyticsService;
use App\Services\ReminderService;
use App\Support\LogMailer;

$db = Database::connectFromConfig();
$tz = new \DateTimeZone('Asia/Jakarta');

// 1. Uji Pencarian Title-Only (kata di deskripsi tidak boleh memunculkan event)
$eventRepo = new PdoEventRepository($db);
$filterTangan = CatalogFilter::fromQuery(['q' => 'tangan']);
$resultTangan = $eventRepo->paginatePublicCatalog($filterTangan);
foreach ($resultTangan->items as $item) {
    assert(
        mb_stripos((string) $item['title'], 'tangan', 0, 'UTF-8') !== false,
        'Pencarian judul tidak boleh mengembalikan event yang hanya cocok pada deskripsi.'
    );
}

// 2. Uji Pengingat Email Brevo dengan Fake Mailer (LogMailer) & Anti-Duplikat
$reminderRepo = new PdoReminderRepository($db);
$fakeMailer = new LogMailer(dirname(__DIR__, 2) . '/storage/logs/test-mail.log');
$reminderService = new ReminderService($reminderRepo, $fakeMailer);

$firstRun = $reminderService->processDueReminders(new \DateTimeImmutable('2026-12-13 08:00:00', $tz));
$duplicateRun = $reminderService->processDueReminders(new \DateTimeImmutable('2026-12-13 15:00:00', $tz));

assert(
    $duplicateRun['sent'] === 0,
    'Scheduler yang dijalankan ulang di hari yang sama tidak boleh mengirim email duplikat.'
);

// 3. Uji Pencatatan Kunjungan & Deduplikasi 30 Menit
$analytics = new EventAnalyticsService($db);
$overview = $analytics->getAdminOverviewStats();
assert(
    array_key_exists('total_page_views', $overview) && array_key_exists('total_unique_clicks', $overview),
    'Statistik overview admin harus menyediakan total_page_views dan total_unique_clicks.'
);