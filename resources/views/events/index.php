<?php
/** @var App\DataTransferObjects\CatalogFilter $filter */
/** @var App\Enums\EventType|null $eventType */
/** @var list<App\Enums\EventType> $types */
/** @var list<array<string, mixed>> $categories */
/** @var list<array{value: string, label: string}> $months */
/** @var App\Core\Paginator $events */

$paginator = $events;
$activeQuery = $filter->q !== '' ? $filter->q : (string) ($_GET['q'] ?? '');
?>
<div class="catalog-head">
    <div>
        <p class="eyebrow">Katalog kegiatan</p>
        <h1><?= e($eventType?->label() ?? 'Semua kegiatan') ?></h1>
        <p class="muted-note">Temukan lomba, webinar, dan seminar kampus. Masuk untuk membuka detail dan tautan pendaftaran.</p>
    </div>
</div>

<div class="catalog-layout">
    <?php require dirname(__DIR__) . '/partials/filter-sidebar.php'; ?>

    <section class="catalog-main" aria-label="Hasil kegiatan">
        <p class="result-count">
            <?= (int) $events->total ?> kegiatan ditemukan<?= $activeQuery !== '' ? ' untuk “' . e($activeQuery) . '”' : '' ?>.
        </p>

        <div class="events-grid event-grid">
            <?php if ($events->items === []): ?>
                <div class="empty-state">
                    <strong>Tidak ada kegiatan yang cocok.</strong>
                    <p>Coba ubah judul pencarian, topik, bulan, tahun, atau status pendaftaran pada panel filter.</p>
                </div>
            <?php else: ?>
                <?php foreach ($events->items as $event): ?>
                    <?php $hideReportButton = true; require dirname(__DIR__) . '/partials/event-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
    </section>
</div>
