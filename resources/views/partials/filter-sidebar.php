<?php
/** @var App\DataTransferObjects\CatalogFilter $filter */
/** @var list<array<string, mixed>> $categories */
/** @var App\Enums\EventType|null $eventType */

$currentType = $filter->type !== '' ? $filter->type : ($eventType?->value ?? (string) ($_GET['type'] ?? ''));
$currentQ = $filter->q !== '' ? $filter->q : (string) ($_GET['q'] ?? '');
$currentCategory = $filter->category !== '' ? $filter->category : (string) ($_GET['category'] ?? '');
$currentMonth = $filter->month !== '' ? (string) $filter->month : (string) ($_GET['month'] ?? '');
$currentYear = property_exists($filter, 'year') ? (string) $filter->year : (string) ($_GET['year'] ?? '');
$currentStatus = $filter->status !== '' ? $filter->status : (string) ($_GET['status'] ?? 'open');
$currentMode = $filter->mode !== '' ? $filter->mode : (string) ($_GET['mode'] ?? '');
$currentSort = $filter->sort !== '' ? $filter->sort : (string) ($_GET['sort'] ?? 'newest');

$months = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$defaultTopics = [
    ['slug' => 'akademik', 'name' => 'Akademik'],
    ['slug' => 'bisnis', 'name' => 'Bisnis'],
    ['slug' => 'teknologi', 'name' => 'Teknologi'],
    ['slug' => 'umum', 'name' => 'Umum/Lainnya'],
];
$topicOptions = ! empty($categories) ? $categories : $defaultTopics;

$baseYear = (int) date('Y');
$years = [$baseYear, $baseYear + 1];
$formAction = url('/kegiatan');
?>
<aside class="filter-sidebar">
    <div class="filter-head" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <h2 style="margin:0;font-size:1.1rem;">Filter Kegiatan</h2>
        <a href="<?= e($formAction) ?>">Reset</a>
    </div>

    <form method="get" action="<?= e($formAction) ?>">
        <div class="filter-search-wrap">
            <label class="filter-label" for="filter-q">Cari Kegiatan</label>
            <input
                id="filter-q"
                name="q"
                type="search"
                class="filter-search-input glass-input"
                value="<?= e($currentQ) ?>"
                placeholder="Cari judul lomba, webinar, seminar..."
            >
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-type">Kegiatan</label>
            <select id="filter-type" name="type" class="glass-select">
                <option value="">Semua Kegiatan</option>
                <option value="competition" <?= in_array($currentType, ['competition', 'lomba'], true) ? 'selected' : '' ?>>Lomba</option>
                <option value="webinar" <?= $currentType === 'webinar' ? 'selected' : '' ?>>Webinar</option>
                <option value="seminar" <?= $currentType === 'seminar' ? 'selected' : '' ?>>Seminar</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-category">Topik</label>
            <select id="filter-category" name="category" class="glass-select">
                <option value="">Semua Topik</option>
                <?php foreach ($topicOptions as $category): ?>
                    <option value="<?= e((string) $category['slug']) ?>" <?= $currentCategory === (string) $category['slug'] ? 'selected' : '' ?>>
                        <?= e((string) $category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-month">Bulan Kegiatan</label>
            <select id="filter-month" name="month" class="glass-select">
                <option value="">Semua Bulan</option>
                <?php foreach ($months as $mNum => $mName): ?>
                    <option value="<?= $mNum ?>" <?= $currentMonth === (string) $mNum ? 'selected' : '' ?>><?= e($mName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-year">Tahun Kegiatan</label>
            <select id="filter-year" name="year" class="glass-select">
                <option value="">Semua Tahun</option>
                <?php foreach ($years as $yr): ?>
                    <option value="<?= $yr ?>" <?= $currentYear === (string) $yr ? 'selected' : '' ?>><?= $yr ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-status">Status Pendaftaran</label>
            <select id="filter-status" name="status" class="glass-select">
                <option value="open" <?= $currentStatus === 'open' ? 'selected' : '' ?>>Dibuka</option>
                <option value="upcoming" <?= $currentStatus === 'upcoming' ? 'selected' : '' ?>>Akan Datang</option>
                <option value="closed" <?= $currentStatus === 'closed' ? 'selected' : '' ?>>Ditutup</option>
                <option value="all" <?= $currentStatus === 'all' ? 'selected' : '' ?>>Semua Status</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-mode">Mode Pelaksanaan</label>
            <select id="filter-mode" name="mode" class="glass-select">
                <option value="">Semua Mode</option>
                <option value="online" <?= $currentMode === 'online' ? 'selected' : '' ?>>Online</option>
                <option value="offline" <?= $currentMode === 'offline' ? 'selected' : '' ?>>Offline</option>
                <option value="hybrid" <?= $currentMode === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-sort">Urutkan</label>
            <select id="filter-sort" name="sort" class="glass-select">
                <option value="newest" <?= in_array($currentSort, ['newest', 'latest'], true) ? 'selected' : '' ?>>Terbaru</option>
                <option value="deadline" <?= $currentSort === 'deadline' ? 'selected' : '' ?>>Tenggat Terdekat</option>
                <option value="popular" <?= $currentSort === 'popular' ? 'selected' : '' ?>>Terpopuler</option>
            </select>
        </div>

        <div style="display:flex;gap:0.65rem;margin-top:1.1rem;">
            <button type="submit" class="button" style="flex:1;">Terapkan</button>
            <a href="<?= e($formAction) ?>" class="button button-secondary" style="flex:1;text-align:center;">Reset</a>
        </div>
    </form>
</aside>
