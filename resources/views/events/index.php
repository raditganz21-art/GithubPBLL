<?php
/** @var App\DataTransferObjects\CatalogFilter $filter */
/** @var App\Enums\EventType|null $eventType */
/** @var list<App\Enums\EventType> $types */
/** @var list<array<string, mixed>> $categories */
/** @var list<array{value: string, label: string}> $months */
/** @var App\Core\Paginator $events */

$paginator = $events;
$activeType = $filter->type !== '' ? $filter->type : ($eventType?->value ?? (string) ($_GET['type'] ?? ''));
$activeQuery = $filter->q !== '' ? $filter->q : (string) ($_GET['q'] ?? '');
?>
<div class="catalog-head">
    <div>
        <p class="eyebrow">Katalog kegiatan</p>
        <h1><?= e($eventType?->label() ?? 'Semua kegiatan') ?></h1>
        <p class="muted-note">Temukan lomba, webinar, dan seminar kampus. Masuk untuk membuka detail dan tautan pendaftaran.</p>
    </div>
    <a class="btn btn-primary button" href="<?= e(url('/ajukan')) ?>">Ajukan Kegiatan</a>
</div>

<div class="top-search-wrapper">
    <form method="get" action="<?= e(url('/kegiatan')) ?>" class="search-glass-form" role="search">
        <input
            type="search"
            name="q"
            value="<?= e($activeQuery) ?>"
            placeholder="Cari berdasarkan judul lomba, webinar, atau seminar..."
            aria-label="Cari judul kegiatan"
        >
        <?php if ($activeType !== ''): ?>
            <input type="hidden" name="type" value="<?= e($activeType) ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary button">Cari Kegiatan</button>
    </form>

    <nav class="category-pills" aria-label="Kategori Kegiatan">
        <a href="<?= e(url('/kegiatan')) ?>" class="pill-btn <?= $activeType === '' ? 'is-active' : '' ?>">Semua</a>
        <?php foreach ($types as $type): ?>
            <a
                href="<?= e(url('/kegiatan?type=' . rawurlencode($type->value))) ?>"
                class="pill-btn <?= $activeType === $type->value ? 'is-active' : '' ?>"
            >
                <?= e($type->label()) ?>
            </a>
        <?php endforeach; ?>
    </nav>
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
                    <?php require dirname(__DIR__) . '/partials/event-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php require dirname(__DIR__) . '/partials/pagination.php'; ?>
    </section>
</div>