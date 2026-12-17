<?php
/** @var array<string, mixed> $profile */
/** @var list<array<string, mixed>> $events */
/** @var array{all: int, verified: int, ongoing: int, closed: int, pending: int, rejected: int} $counts */
/** @var string $activeTab */

$tabs = [
    'all' => 'Kegiatan Diupload (' . $counts['all'] . ')',
    'verified' => 'Sudah Diverifikasi (' . $counts['verified'] . ')',
    'ongoing' => 'Sedang Berlangsung (' . $counts['ongoing'] . ')',
    'closed' => 'Sudah Ditutup (' . $counts['closed'] . ')',
    'pending' => 'Menunggu (' . $counts['pending'] . ')',
    'rejected' => 'Ditolak (' . $counts['rejected'] . ')',
];
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow">Portal Resmi Penyelenggara</p>
            <h1><?= e((string) ($profile['organization_name'] ?? 'Penyelenggara')) ?></h1>
            <p class="muted-note">Ajukan kegiatan baru dan pantau seluruh kegiatan yang diupload berdasarkan status verifikasi serta tenggat waktu pendaftaran.</p>
        </div>
        <a href="<?= e(url('/organizer/events/create')) ?>" class="btn btn-primary button">+ Ajukan Kegiatan</a>
    </div>

    <div class="stats-grid">
        <a href="<?= e(url('/organizer/dashboard?tab=all')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value"><?= (int) $counts['all'] ?></span>
            <span class="stat-label">Kegiatan Diupload</span>
        </a>
        <a href="<?= e(url('/organizer/dashboard?tab=verified')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value" style="color:#60A5FA;"><?= (int) $counts['verified'] ?></span>
            <span class="stat-label">Sudah Diverifikasi</span>
        </a>
        <a href="<?= e(url('/organizer/dashboard?tab=ongoing')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value" style="color:#6EE7B7;"><?= (int) $counts['ongoing'] ?></span>
            <span class="stat-label">Sedang Berlangsung</span>
        </a>
        <a href="<?= e(url('/organizer/dashboard?tab=closed')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value" style="color:#94A3B8;"><?= (int) $counts['closed'] ?></span>
            <span class="stat-label">Sudah Ditutup (Tenggat)</span>
        </a>
        <a href="<?= e(url('/organizer/dashboard?tab=pending')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value" style="color:#FCD34D;"><?= (int) $counts['pending'] ?></span>
            <span class="stat-label">Menunggu</span>
        </a>
        <a href="<?= e(url('/organizer/dashboard?tab=rejected')) ?>" class="stat-card" style="text-decoration:none;">
            <span class="stat-value" style="color:#FCA5A5;"><?= (int) $counts['rejected'] ?></span>
            <span class="stat-label">Ditolak</span>
        </a>
    </div>

    <nav class="category-pills" aria-label="Filter status kegiatan penyelenggara" style="margin:1.25rem 0;">
        <?php foreach ($tabs as $tabKey => $tabLabel): ?>
            <a
                href="<?= e(url('/organizer/dashboard' . ($tabKey === 'all' ? '' : '?tab=' . $tabKey))) ?>"
                class="pill-btn <?= $activeTab === $tabKey ? 'is-active' : '' ?>"
            >
                <?= e($tabLabel) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="table-wrap">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Kegiatan yang Diupload</th>
                    <th>Jenis &amp; Kategori</th>
                    <th>Jadwal &amp; Tenggat Waktu</th>
                    <th>Status Verifikasi &amp; Pelaksanaan</th>
                    <th>Statistik</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($events === []): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--text-secondary);padding:2.25rem 1rem;">
                            <p style="margin:0 0 0.85rem;">Belum ada kegiatan pada filter ini.</p>
                            <a href="<?= e(url('/organizer/events/create')) ?>" class="btn btn-primary button button-small">+ Ajukan Kegiatan Sekarang</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $item): ?>
                        <?php
                        $group = (string) ($item['computed_group'] ?? 'pending');
                        $badgeStyle = match ($group) {
                            'ongoing' => 'background:rgba(16,185,129,0.18);color:#6EE7B7;border:1px solid rgba(16,185,129,0.4);',
                            'pending' => 'background:rgba(245,158,11,0.18);color:#FCD34D;border:1px solid rgba(245,158,11,0.4);',
                            'closed' => 'background:rgba(148,163,184,0.18);color:#CBD5E1;border:1px solid rgba(148,163,184,0.35);',
                            'rejected' => 'background:rgba(239,68,68,0.18);color:#FCA5A5;border:1px solid rgba(239,68,68,0.4);',
                            default => '',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $item['title']) ?></strong>
                                <div class="admin-meta">
                                    Mode: <?= e(ucfirst((string) ($item['mode'] ?? 'online'))) ?>
                                    <?php if (! empty($item['created_at'])): ?>
                                        &bull; Diupload <?= e(date('d M Y', strtotime((string) $item['created_at']))) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (! empty($item['rejection_reason'])): ?>
                                    <?php $isRevision = (string) ($item['status'] ?? '') === 'changes_requested'; ?>
                                    <div style="margin-top:0.45rem;padding:0.45rem 0.65rem;border-radius:8px;background:<?= $isRevision ? 'rgba(245,158,11,0.12)' : 'rgba(239,68,68,0.12)' ?>;color:<?= $isRevision ? '#FCD34D' : '#FCA5A5' ?>;font-size:0.83rem;">
                                        <strong><?= $isRevision ? 'Catatan Revisi Admin:' : 'Alasan Penolakan:' ?></strong> <?= e((string) $item['rejection_reason']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e(ucfirst((string) ($item['event_type'] ?? 'kegiatan'))) ?>
                                <div class="admin-meta"><?= e((string) ($item['category_name'] ?? 'Umum')) ?></div>
                            </td>
                            <td>
                                <?php if (! empty($item['event_start_at'])): ?>
                                    <div>Mulai: <?= e(date('d M Y', strtotime((string) $item['event_start_at']))) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($item['registration_deadline'])): ?>
                                    <div class="admin-meta">
                                        Tenggat: <?= e(date('d M Y, H:i', strtotime((string) $item['registration_deadline']))) ?> WIB
                                        <?php if (! empty($item['is_deadline_passed'])): ?>
                                            <span style="color:#FCA5A5;">(Sudah lewat)</span>
                                        <?php else: ?>
                                            <span style="color:#6EE7B7;">(Berlangsung)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge" style="<?= $badgeStyle ?>">
                                    <?= e((string) $item['computed_label']) ?>
                                </span>
                                <?php if (! empty($item['is_verified'])): ?>
                                    <div class="admin-meta" style="margin-top:0.3rem;color:#60A5FA;">Sudah Diverifikasi</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><strong><?= (int) ($item['total_views'] ?? 0) ?></strong> klik</div>
                                <div class="admin-meta"><strong><?= (int) ($item['total_bookmarks'] ?? 0) ?></strong> disimpan</div>
                                <?php if ((string) ($item['status'] ?? '') === 'changes_requested'): ?>
                                    <div style="margin-top:0.45rem;">
                                        <a href="<?= e(url('/organizer/events/' . (int) $item['id'] . '/edit')) ?>" class="btn btn-primary button button-small">Revisi &amp; Upload Ulang</a>
                                    </div>
                                <?php elseif ($group === 'rejected'): ?>
                                    <div style="margin-top:0.35rem;">
                                        <a href="<?= e(url('/organizer/events/create')) ?>">Ajukan Ulang</a>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
