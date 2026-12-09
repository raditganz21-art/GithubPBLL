<?php
/** @var App\Core\Paginator $events */
/** @var App\DataTransferObjects\CatalogFilter $filter */
/** @var string $phase */
/** @var list<array<string, mixed>> $categories */
/** @var list<string> $statuses */
$paginator = $events;
$phase = $phase ?? '';
$tz = new DateTimeZone('Asia/Jakarta');
$now = new DateTimeImmutable('now', $tz);

$filteredItems = [];
foreach ($events->items as $row) {
    $deadline = new DateTimeImmutable((string) $row['registration_deadline'], $tz);
    $isEnded = in_array((string) $row['status'], ['expired', 'archived', 'rejected'], true)
        || ! empty($row['archived_at'])
        || $deadline < $now;

    $row['_is_ended'] = $isEnded;

    if ($phase === 'ongoing' && ($isEnded || (string) $row['status'] !== 'approved')) {
        continue;
    }
    if ($phase === 'ended' && ! $isEnded) {
        continue;
    }
    $filteredItems[] = $row;
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Kegiatan</h1>
        <p class="muted-note">Pantau kegiatan yang sedang berlangsung maupun yang sudah berakhir sesuai tenggat waktu.</p>
    </div>
</div>

<?php require __DIR__ . '/../_nav.php'; ?>
<?php require dirname(__DIR__, 2) . '/partials/form-errors.php'; ?>

<form class="filter-panel" method="get" action="<?= e(url('/admin/kegiatan')) ?>">
    <label for="q">Kata kunci</label>
    <input id="q" name="q" type="search" value="<?= e($filter->q) ?>" placeholder="Judul kegiatan">

    <label for="phase">Kondisi Pelaksanaan</label>
    <select id="phase" name="phase">
        <option value="">Semua (Berlangsung &amp; Berakhir)</option>
        <option value="ongoing" <?= $phase === 'ongoing' ? 'selected' : '' ?>>Sedang Berlangsung</option>
        <option value="ended" <?= $phase === 'ended' ? 'selected' : '' ?>>Sudah Berakhir</option>
    </select>

    <label for="category">Kategori</label>
    <select id="category" name="category">
        <option value="">Semua kategori</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= e($category['slug']) ?>" <?= $filter->category === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="mode">Mode</label>
    <select id="mode" name="mode">
        <option value="">Semua mode</option>
        <?php foreach (['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid'] as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $filter->mode === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="button">Terapkan</button>
    <a href="<?= e(url('/admin/kegiatan')) ?>">Reset</a>
</form>

<p class="result-count"><?= count($filteredItems) ?> kegiatan ditampilkan.</p>

<?php if ($filteredItems === []): ?>
    <p class="empty-state">Tidak ada kegiatan yang cocok dengan filter pemantauan.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Penyelenggara</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th>Tenggat</th>
                    <th>Statistik</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filteredItems as $row): ?>
                    <?php $isEnded = (bool) ($row['_is_ended'] ?? false); ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/admin/kegiatan/' . $row['id'])) ?>"><?= e($row['title']) ?></a>
                            <div class="admin-meta"><?= e($row['slug']) ?></div>
                        </td>
                        <td><?= e($row['organization_name']) ?></td>
                        <td><?= e($row['category_name']) ?></td>
                        <td>
                            <?php if ((string) $row['status'] === 'pending' || (string) $row['status'] === 'changes_requested'): ?>
                                <span class="status-badge status-soon">Menunggu Moderasi</span>
                            <?php elseif ($isEnded): ?>
                                <span class="status-badge status-closed">Sudah Berakhir</span>
                            <?php else: ?>
                                <span class="status-badge status-open">Sedang Berlangsung</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e((new DateTimeImmutable((string) $row['registration_deadline']))->setTimezone($tz)->format('d M Y H:i')) ?></td>
                        <td><?= (int) $row['view_count'] ?> klik<br><?= (int) $row['bookmark_count'] ?> disimpan</td>
                        <td>
                            <div class="admin-actions">
                                <a class="button button-small button-secondary" href="<?= e(url('/admin/kegiatan/' . $row['id'])) ?>">Detail</a>
                                <?php if ((string) $row['status'] !== 'archived'): ?>
                                    <form method="post" action="<?= e(url('/admin/kegiatan/' . $row['id'] . '/hapus')) ?>" onsubmit="return confirm('Arsipkan kegiatan ini? Data dan simpanan tetap utuh.')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="button button-small button-danger">Arsipkan</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(url('/admin/moderasi/' . $row['id'] . '/buka-kembali')) ?>" onsubmit="return confirm('Buka kembali kegiatan ini?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="button button-small button-secondary">Buka kembali</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
<?php endif; ?>