<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

$db = \App\Core\Database::connectFromConfig();
$service = new \App\Services\BookmarkReminderService($db);
$items = $service->processForUser(null);

echo sprintf("[%s] Pengecekan pengingat H-7/H-5/H-3/H-1 selesai. Kandidat aktif: %d\n", date('Y-m-d H:i:s'), count($items));

$endedCount = (new \App\Services\OrganizerNotificationMailer($db))->processEndedEvents(null);
echo sprintf("[%s] Notifikasi kegiatan selesai penyelenggara terkirim: %d\n", date('Y-m-d H:i:s'), $endedCount);
