<?php
/** @var App\Core\Paginator $providers */
/** @var array<string, mixed> $filters */
/** @var list<string> $statuses */
$paginator = $providers;
$statusLabels = ['pending' => 'Menunggu', 'verified' => 'Aktif', 'rejected' => 'Ditangguhkan'];
$statusClasses = ['pending' => 'status-soon', 'verified' => 'status-open', 'rejected' => 'status-closed'];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Penyelenggara</h1>
        <p class="muted-note">Verifikasi pendaftaran penyelenggara (Menunggu, Aktif, Ditangguhkan) atau hapus penyelenggara yang sudah tidak aktif.</p>
    </div>
</div>

<?php require __DIR__ . '/../_nav.php'; ?>
<?php require dirname(__DIR__, 2) . '/partials/form-errors.php'; ?>

<form class="filter-panel" method="get" action="<?= e(url('/admin/penyedia')) ?>">
    <label for="q">Kata kunci</label>
    <input id="q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="Organisasi, kampus, atau email">

    <label for="status">Status Verifikasi</label>
    <select id="status" name="status">
        <option value="">Semua status</option>
        <?php foreach ($statuses as $status): ?>
            <option value="<?= e($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= e($statusLabels[$status] ?? $status) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="button">Terapkan</button>
    <a href="<?= e(url('/admin/penyedia')) ?>">Reset</a>
</form>

<p class="result-count"><?= (int) $providers->total ?> penyelenggara ditemukan.</p>

<?php if ($providers->items === []): ?>
    <p class="empty-state">Tidak ada penyelenggara yang cocok.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Organisasi</th>
                    <th>Kampus / Jenis</th>
                    <th>Akun PIC</th>
                    <th>Status</th>
                    <th>Diverifikasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($providers->items as $row): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['organization_name']) ?></strong>
                            <div class="admin-meta"><?= e($row['official_email'] ?? ($row['contact_email'] ?? '-')) ?></div>
                        </td>
                        <td><?= e($row['campus_name'] ?? '-') ?></td>
                        <td><?= e($row['user_name']) ?><br><span class="admin-meta"><?= e($row['user_email']) ?></span></td>
                        <td>
                            <span class="status-badge <?= e($statusClasses[(string) $row['verification_status']] ?? 'status-unknown') ?>">
                                <?= e($statusLabels[(string) $row['verification_status']] ?? $row['verification_status']) ?>
                            </span>
                        </td>
                        <td><?= ! empty($row['verified_at']) ? e((new DateTimeImmutable((string) $row['verified_at']))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y')) : '-' ?></td>
                        <td>
                            <div class="admin-actions">
                                <a class="button button-small button-secondary" href="<?= e(url('/admin/penyedia/' . $row['id'])) ?>">Verifikasi</a>
                                <?php if (! empty($row['verification_document_path'])): ?>
                                    <a class="button button-small button-secondary" href="<?= e(url('/admin/penyedia/' . $row['id'] . '/dokumen')) ?>" target="_blank" rel="noopener">Dokumen PDF</a>
                                <?php endif; ?>
                                <form method="post" action="<?= e(url('/admin/penyedia/' . $row['id'] . '/hapus')) ?>" onsubmit="return confirm('Hapus penyelenggara <?= e(addslashes((string) $row['organization_name'])) ?>? Akun login dan seluruh kegiatan milik penyelenggara ini juga akan dihapus permanen.')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="button button-small button-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require dirname(__DIR__, 2) . '/partials/pagination.php'; ?>
<?php endif; ?>