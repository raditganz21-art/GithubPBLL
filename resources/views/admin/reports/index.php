<?php
/** @var App\Core\Paginator $reports */
/** @var array<string, mixed> $filters */
/** @var list<string> $statuses */
/** @var list<string> $reasons */
$paginator = $reports;
$eventCategoryOptions = [
    'lomba' => 'Kegiatan Lomba',
    'seminar' => 'Seminar',
    'webinar' => 'Webinar',
];
$topicOptions = [
    'umum' => 'Umum',
    'teknologi' => 'Teknologi',
    'bisnis' => 'Bisnis',
    'akademik' => 'Akademik',
];
$reasonLabels = [
    'misleading_info' => 'Informasi menyesatkan',
    'broken_link' => 'Tautan rusak',
    'spam' => 'Spam',
    'scam' => 'Penipuan',
    'duplicate' => 'Duplikat',
    'other' => 'Lainnya',
];
$actionStatusLabels = [
    'open' => 'Belum ditindak',
    'reviewing' => 'Sedang dicek',
    'resolved' => 'Selesai ditindak',
    'dismissed' => 'Abaikan laporan',
];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Laporan</h1>
        <p class="muted-note">Tinjau keluhan dan laporan pengguna terhadap kegiatan yang sedang tayang.</p>
    </div>
</div>

<?php require __DIR__ . '/../_nav.php'; ?>
<?php require dirname(__DIR__, 2) . '/partials/form-errors.php'; ?>

<form class="filter-panel" method="get" action="<?= e(url('/admin/laporan')) ?>">
    <label for="event_category">Status kegiatan</label>
    <select id="event_category" name="event_category">
        <option value="">Semua kegiatan</option>
        <?php foreach ($eventCategoryOptions as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= ($filters['event_category'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="topic">Topik</label>
    <select id="topic" name="topic">
        <option value="">Semua topik</option>
        <?php foreach ($topicOptions as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= ($filters['topic'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="reason">Alasan</label>
    <select id="reason" name="reason">
        <option value="">Semua alasan</option>
        <?php foreach ($reasons as $reason): ?>
            <option value="<?= e($reason) ?>" <?= ($filters['reason'] ?? '') === $reason ? 'selected' : '' ?>><?= e($reasonLabels[$reason] ?? $reason) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="button">Terapkan</button>
    <a href="<?= e(url('/admin/laporan')) ?>">Reset</a>
</form>

<p class="result-count"><?= (int) $reports->total ?> laporan ditemukan.</p>

<?php if ($reports->items === []): ?>
    <p class="empty-state">Belum ada laporan masuk.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Kategori &amp; Topik</th>
                    <th>Pelapor</th>
                    <th>Alasan &amp; Keluhan</th>
                    <th>Dibuat</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports->items as $row): ?>
                    <?php
                    $rawType = mb_strtolower((string) ($row['event_type'] ?? ''), 'UTF-8');
                    $typeLabel = match ($rawType) {
                        'lomba', 'competition' => 'Kegiatan Lomba',
                        'seminar' => 'Seminar',
                        'webinar' => 'Webinar',
                        default => 'Kegiatan',
                    };
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/admin/kegiatan/' . $row['event_id'])) ?>"><strong><?= e($row['event_title']) ?></strong></a>
                        </td>
                        <td>
                            <span class="status-badge status-open"><?= e($typeLabel) ?></span>
                            <div class="admin-meta" style="margin-top:0.25rem;">Topik: <?= e((string) ($row['topic_name'] ?? 'Umum')) ?></div>
                        </td>
                        <td><?= e($row['reporter_name']) ?><br><span class="admin-meta"><?= e($row['reporter_email']) ?></span></td>
                        <td>
                            <strong><?= e($reasonLabels[(string) $row['reason_code']] ?? $row['reason_code']) ?></strong>
                            <?php if (! empty($row['description'])): ?>
                                <div class="admin-meta" style="margin-top:0.25rem;white-space:pre-line;"><?= e((string) $row['description']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e((new DateTimeImmutable((string) $row['created_at']))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y H:i')) ?></td>
                        <td>
                            <form class="admin-inline-form" method="post" action="<?= e(url('/admin/laporan/' . $row['id'])) ?>">
                                <?= csrf_field() ?>
                                <select name="status" aria-label="Tindakan laporan" required>
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= e($status) ?>" <?= $row['status'] === $status ? 'selected' : '' ?>><?= e($actionStatusLabels[$status] ?? $status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input name="resolution_note" value="<?= e($row['resolution_note'] ?? '') ?>" maxlength="2000" placeholder="Catatan admin" aria-label="Catatan admin">
                                <button type="submit" class="button button-small">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
<?php endif; ?>