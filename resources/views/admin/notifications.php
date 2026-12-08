<?php
/** @var list<array<string, mixed>> $pendingProviders */
/** @var list<array<string, mixed>> $pendingEvents */
$totalNotif = count($pendingProviders) + count($pendingEvents);
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow">Pusat Pemberitahuan Administrator</p>
            <h1>Notifikasi</h1>
            <p class="muted-note">Menampilkan pendaftaran penyelenggara baru yang tertahan di tahap verifikasi serta pengajuan kegiatan baru yang menunggu moderasi.</p>
        </div>
        <a href="<?= e(url('/admin')) ?>" class="btn btn-ghost button button-secondary">&larr; Kembali ke Monitoring</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-value"><?= $totalNotif ?></span>
            <span class="stat-label">Total Notifikasi Aktif</span>
        </div>
        <div class="stat-card">
            <span class="stat-value" style="color:#FCD34D;"><?= count($pendingProviders) ?></span>
            <span class="stat-label">Penyelenggara Tertahan Verifikasi</span>
        </div>
        <div class="stat-card">
            <span class="stat-value" style="color:#60A5FA;"><?= count($pendingEvents) ?></span>
            <span class="stat-label">Pengajuan Kegiatan Baru</span>
        </div>
    </div>

    <h2 style="margin:1.75rem 0 0.75rem;">1. Pendaftaran Penyelenggara Baru (Tertahan Tahap Verifikasi)</h2>
    <div class="table-wrap">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Institusi / Organisasi</th>
                    <th>PIC &amp; Email Resmi</th>
                    <th>Jenis &amp; Dokumen</th>
                    <th>Waktu Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingProviders === []): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--text-secondary);padding:1.75rem;">
                            Tidak ada pendaftaran penyelenggara baru yang tertahan pada tahap verifikasi.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendingProviders as $prov): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($prov['organization_name'] ?? '-')) ?></strong>
                                <div class="admin-meta">Status: Menunggu Verifikasi</div>
                            </td>
                            <td>
                                <?= e((string) ($prov['pic_name'] ?? '-')) ?>
                                <div class="admin-meta"><?= e((string) ($prov['user_email'] ?? ($prov['contact_email'] ?? '-'))) ?></div>
                            </td>
                            <td>
                                <?= e(ucfirst((string) ($prov['provider_type'] ?? 'Organisasi'))) ?>
                                <?php if (! empty($prov['verification_document_original_name'])): ?>
                                    <div class="admin-meta">Berkas: <?= e((string) $prov['verification_document_original_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= ! empty($prov['created_at']) ? e(date('d M Y, H:i', strtotime((string) $prov['created_at']))) . ' WIB' : '-' ?>
                            </td>
                            <td>
                                <a href="<?= e(url('/admin/penyedia?status=pending')) ?>" class="btn btn-primary button button-small">Verifikasi di Penyelenggara &rarr;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h2 style="margin:2rem 0 0.75rem;">2. Pengajuan Kegiatan Baru (Menunggu Moderasi)</h2>
    <div class="table-wrap">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Judul Kegiatan</th>
                    <th>Penyelenggara</th>
                    <th>Jenis &amp; Kategori</th>
                    <th>Tenggat Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendingEvents === []): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--text-secondary);padding:1.75rem;">
                            Tidak ada pengajuan kegiatan baru yang menunggu moderasi.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendingEvents as $ev): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($ev['title'] ?? '-')) ?></strong>
                                <div class="admin-meta">
                                    Status: <?= ($ev['status'] ?? '') === 'changes_requested' ? 'Perlu Revisi' : 'Menunggu Moderasi' ?>
                                </div>
                            </td>
                            <td>
                                <?= e((string) ($ev['provider_org_name'] ?? ($ev['organizer_name'] ?? '-'))) ?>
                            </td>
                            <td>
                                <?= e(ucfirst((string) ($ev['event_type'] ?? 'kegiatan'))) ?>
                                <div class="admin-meta"><?= e((string) ($ev['category_name'] ?? 'Umum')) ?></div>
                            </td>
                            <td>
                                <?= ! empty($ev['registration_deadline']) ? e(date('d M Y, H:i', strtotime((string) $ev['registration_deadline']))) . ' WIB' : '-' ?>
                            </td>
                            <td>
                                <a href="<?= e(url('/admin/moderasi')) ?>" class="btn btn-primary button button-small">Tinjau di Moderasi &rarr;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>