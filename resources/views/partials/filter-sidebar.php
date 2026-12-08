<?php
/** @var App\DataTransferObjects\CatalogFilter $filter */
/** @var list<array<string, mixed>> $categories */
/** @var App\Enums\EventType|null $eventType */

$activeType = $filter->type !== '' ? $filter->type : ($eventType?->value ?? ($_GET['type'] ?? ''));
$activeCategory = $filter->category !== '' ? $filter->category : (string) ($_GET['category'] ?? '');
$activeMonth = $filter->month !== '' ? (string) $filter->month : (string) ($_GET['month'] ?? '');
$activeYear = (string) ($filter->year ?? ($_GET['year'] ?? ''));
$activeStatus = $filter->status !== '' ? $filter->status : (string) ($_GET['status'] ?? '');
$activeMode = $filter->mode !== '' ? $filter->mode : (string) ($_GET['mode'] ?? '');
$activeSort = $filter->sort !== '' ? $filter->sort : (string) ($_GET['sort'] ?? 'newest');
$activeQuery = $filter->q !== '' ? $filter->q : (string) ($_GET['q'] ?? '');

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
$topicOptions = !empty($categories) ? $categories : $defaultTopics;

$baseYear = (int) date('Y');
$years = [$baseYear, $baseYear + 1];
?>
<aside class="filter-sidebar glass-panel" aria-label="Filter Katalog Kegiatan">
    <div class="filter-heading">
        <h2 class="filter-panel-title">Filter Kegiatan</h2>
        <a href="<?= e(url('/kegiatan')) ?>">Reset</a>
    </div>

    <form class="filter-form" method="get" action="<?= e(url('/kegiatan')) ?>">
        <?php if ($activeQuery !== ''): ?>
            <input type="hidden" name="q" value="<?= e($activeQuery) ?>">
        <?php endif; ?>

        <div class="filter-group">
            <label class="filter-label" for="filter-type">Jenis Kegiatan</label>
            <select id="filter-type" name="type" class="glass-select">
                <option value="">Semua Jenis</option>
                <option value="lomba" <?= $activeType === 'lomba' ? 'selected' : '' ?>>Lomba</option>
                <option value="webinar" <?= $activeType === 'webinar' ? 'selected' : '' ?>>Webinar</option>
                <option value="seminar" <?= $activeType === 'seminar' ? 'selected' : '' ?>>Seminar</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-category">Topik</label>
            <select id="filter-category" name="category" class="glass-select">
                <option value="">Semua Topik</option>
                <?php foreach ($topicOptions as $topic): ?>
                    <?php $slug = (string) ($topic['slug'] ?? ''); ?>
                    <option value="<?= e($slug) ?>" <?= $activeCategory === $slug ? 'selected' : '' ?>>
                        <?= e((string) ($topic['name'] ?? $slug)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-month">Bulan Kegiatan</label>
            <select id="filter-month" name="month" class="glass-select">
                <option value="">Semua Bulan</option>
                <?php foreach ($months as $num => $name): ?>
                    <option value="<?= $num ?>" <?= $activeMonth === (string) $num ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-year">Tahun Kegiatan</label>
            <select id="filter-year" name="year" class="glass-select">
                <option value="">Semua Tahun</option>
                <?php foreach ($years as $yr): ?>
                    <option value="<?= $yr ?>" <?= $activeYear === (string) $yr ? 'selected' : '' ?>>
                        <?= $yr ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-status">Status Pendaftaran</label>
            <select id="filter-status" name="status" class="glass-select">
                <option value="">Semua Status</option>
                <option value="open" <?= $activeStatus === 'open' ? 'selected' : '' ?>>Dibuka</option>
                <option value="upcoming" <?= $activeStatus === 'upcoming' ? 'selected' : '' ?>>Akan dibuka</option>
                <option value="closed" <?= $activeStatus === 'closed' ? 'selected' : '' ?>>Ditutup</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-mode">Mode Pelaksanaan</label>
            <select id="filter-mode" name="mode" class="glass-select">
                <option value="">Semua Mode</option>
                <?php foreach (['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $activeMode === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="filter-sort">Urutkan</label>
            <select id="filter-sort" name="sort" class="glass-select">
                <?php foreach (['newest' => 'Terbaru', 'deadline' => 'Tenggat terdekat', 'popular' => 'Paling disimpan'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $activeSort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary button">Terapkan</button>
            <a href="<?= e(url('/kegiatan')) ?>" class="btn btn-ghost button button-secondary">Reset</a>
        </div>
    </form>
</aside>