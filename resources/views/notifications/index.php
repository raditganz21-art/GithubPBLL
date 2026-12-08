<?php
/** @var string $mode */
/** @var list<array<string, mixed>> $reminders */
/** @var list<array<string, mixed>> $organizerUpdates */
$mode = $mode ?? 'user';
$tz = new DateTimeZone('Asia/Jakarta');
$now = new DateTimeImmutable('now', $tz);
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow"><?= $mode === 'organizer' ? 'Status Pengajuan & Jadwal' : 'Pengingat Otomatis Kegiatan Tersimpan' ?></p>
            <h1>Notifikasi</h1>
            <p class="muted-note">
                <?= $mode === 'organizer'
                    ? 'Informasi status persetujuan (ACC / Ditolak) oleh Admin serta status berakhir atau berlangsungnya kegiatan Anda.'
                    : 'Pengingat otomatis H-7, H-5, H-3, dan H-1 (termasuk email otomatis) untuk kegiatan yang Anda simpan.' ?>
            </p>
        </div>
        <?php if ($mode === 'organizer'): ?>
            <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">&larr; Dashboard Penyelenggara</a>
        <?php else: ?>
            <a href="<?= e(url('/tersimpan')) ?>" class="btn btn-ghost button button-secondary">Lihat Kegiatan Tersimpan</a>
        <?php endif; ?>
    </div>

    <?php if ($mode === 'organizer'): ?>
        <div class="table-wrap">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Kegiatan yang Diajukan</th>
                        <th>Keputusan Moderasi Admin</th>
                        <th>Status Pelaksanaan (Tenggat)</th>
                        <th>Pembaruan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($organizerUpdates === []): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;color:var(--text-secondary);padding:2rem;">
                                Belum ada pengajuan kegiatan yang tercatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($organizerUpdates as $ev): ?>
                            <?php
                            $status = (string) ($ev['status'] ?? 'pending');
                            $deadline = new DateTimeImmutable((string) $ev['registration_deadline'], $tz);
                            $isEnded = $deadline < $now || in_array($status, ['expired', 'archived'], true);

                            [$accLabel, $accStyle] = match ($status) {
                                'approved' => ['Di-ACC Admin (Tayang)', 'background:rgba(16,185,129,0.18);color:#6EE7B7;border:1px solid rgba(16,185,129,0.4);'],
                                'rejected' => ['Ditolak Admin', 'background:rgba(239,68,68,0.18);color:#FCA5A5;border:1px solid rgba(239,68,68,0.4);'],
                                'changes_requested' => ['Perlu Revisi', 'background:rgba(245,158,11,0.18);color:#FCD34D;border:1px solid rgba(245,158,11,0.4);'],
                                'archived', 'expired' => ['Diarsipkan / Selesai', 'background:rgba(148,163,184,0.18);color:#CBD5E1;border:1px solid rgba(148,163,184,0.35);'],
                                default => ['Menunggu Persetujuan Admin', 'background:rgba(245,158,11,0.18);color:#FCD34D;border:1px solid rgba(245,158,11,0.4);'],
                            };
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $ev['title']) ?></strong>
                                    <div class="admin-meta"><?= e(ucfirst((string) ($ev['event_type'] ?? 'kegiatan'))) ?> &bull; <?= e((string) ($ev['category_name'] ?? 'Umum')) ?></div>
                                    <?php if (! empty($ev['rejection_reason'])): ?>
                                        <div style="margin-top:0.4rem;color:#FCA5A5;font-size:0.84rem;">
                                            Catatan Admin: <?= e((string) $ev['rejection_reason']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge" style="<?= $accStyle ?>"><?= e($accLabel) ?></span>
                                </td>
                                <td>
                                    <?php if ($status === 'rejected'): ?>
                                        <span class="muted-note">Tidak ditayangkan</span>
                                    <?php elseif ($isEnded): ?>
                                        <span class="status-badge status-closed">Sudah Berakhir</span>
                                        <div class="admin-meta">Tenggat: <?= e($deadline->format('d M Y, H:i')) ?> WIB</div>
                                    <?php else: ?>
                                        <span class="status-badge status-open">Belum Berakhir (Berlangsung)</span>
                                        <div class="admin-meta">Tenggat: <?= e($deadline->format('d M Y, H:i')) ?> WIB</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= ! empty($ev['updated_at']) ? e((new DateTimeImmutable((string) $ev['updated_at'], $tz))->format('d M Y, H:i')) . ' WIB' : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Kegiatan Tersimpan</th>
                        <th>Penyelenggara</th>
                        <th>Pengingat Tenggat</th>
                        <th>Batas Pendaftaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($reminders === []): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;color:var(--text-secondary);padding:2rem;">
                                Belum ada kegiatan tersimpan yang memasuki pengingat H-7, H-5, H-3, atau H-1.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reminders as $item): ?>
                            <?php $deadline = new DateTimeImmutable((string) $item['registration_deadline'], $tz); ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $item['title']) ?></strong>
                                    <div class="admin-meta"><?= e((string) ($item['category_name'] ?? 'Umum')) ?> &bull; <?= e(ucfirst((string) ($item['mode'] ?? 'online'))) ?></div>
                                </td>
                                <td><?= e((string) ($item['organization_name'] ?? '-')) ?></td>
                                <td>
                                    <span class="status-badge status-soon"><?= e((string) $item['reminder_badge']) ?></span>
                                    <div class="admin-meta">Pengingat email otomatis aktif</div>
                                </td>
                                <td><?= e($deadline->format('d M Y, H:i')) ?> WIB</td>
                                <td>
                                    <a href="<?= e(url('/kegiatan/' . $item['slug'])) ?>" class="btn btn-primary button button-small">Buka Kegiatan</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>