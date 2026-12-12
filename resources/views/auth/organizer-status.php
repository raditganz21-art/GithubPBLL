<?php
/** @var string $checkedEmail */
/** @var array<string, mixed>|null $statusResult */
$checkedEmail = $checkedEmail ?? '';
$statusResult = $statusResult ?? null;
$tz = new DateTimeZone('Asia/Jakarta');
?>
<section class="auth-shell" style="max-width:560px;">
    <div class="auth-card auth-card-wide">
        <p class="eyebrow">Portal Penyelenggara Kegiatan</p>
        <h1>Cek Status Verifikasi Akun</h1>
        <p class="muted-note" style="margin-bottom:1.25rem;">Masukkan email resmi institusi (contoh: <code>@polinema.ac.id</code>) yang digunakan saat mendaftar untuk melihat keputusan verifikasi Administrator.</p>

        <form method="get" action="<?= e(url('/organizer/status')) ?>">
            <div class="filter-group">
                <label class="filter-label" for="check-email">Email Resmi Penyelenggara</label>
                <input
                    type="email"
                    id="check-email"
                    name="email"
                    class="glass-input"
                    placeholder="panitia@polinema.ac.id"
                    value="<?= e($checkedEmail) ?>"
                    required
                >
            </div>
            <button type="submit" class="btn btn-primary button">Periksa Status Verifikasi</button>
        </form>

        <?php if ($statusResult !== null): ?>
            <?php
            $vStatus = (string) ($statusResult['verification_status'] ?? 'pending');
            $reason = trim((string) ($statusResult['rejection_reason'] ?? ($statusResult['verification_note'] ?? '')));
            ?>
            <div style="margin-top:1.5rem;padding:1.15rem;border-radius:12px;border:1px solid rgba(148,163,184,0.28);background:rgba(15,23,42,0.55);">
                <div style="margin-bottom:0.65rem;">
                    <strong><?= e((string) $statusResult['organization_name']) ?></strong>
                    <div class="admin-meta">PIC: <?= e((string) $statusResult['pic_name']) ?> (<?= e((string) $statusResult['user_email']) ?>)</div>
                </div>

                <?php if ($vStatus === 'verified'): ?>
                    <span class="status-badge status-open">Diterima &amp; Aktif</span>
                    <p style="margin:0.75rem 0 1rem;font-size:0.92rem;">Akun penyelenggara Anda telah disetujui Administrator. Silakan masuk ke Dashboard Penyelenggara untuk mulai memublikasikan kegiatan.</p>
                    <a href="<?= e(url('/organizer/login')) ?>" class="btn btn-primary button button-small">Masuk Sekarang &rarr;</a>
                <?php elseif ($vStatus === 'rejected'): ?>
                    <span class="status-badge status-closed">Ditolak / Ditangguhkan</span>
                    <p style="margin:0.75rem 0 0.5rem;font-size:0.92rem;">Pendaftaran penyelenggara belum dapat disetujui.</p>
                    <?php if ($reason !== ''): ?>
                        <div style="padding:0.75rem;border-radius:8px;background:rgba(239,68,68,0.14);border-left:3px solid #ef4444;color:#FCA5A5;font-size:0.88rem;">
                            <strong>Catatan Admin:</strong> <?= e($reason) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="status-badge status-soon">Menunggu Verifikasi Admin</span>
                    <p style="margin:0.75rem 0 0;font-size:0.92rem;color:var(--text-secondary);">Dokumen keabsahan Anda sedang dalam antrean pemeriksaan Administrator. Pemberitahuan juga akan dikirim otomatis ke email resmi Anda setelah proses selesai.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="auth-links">
            <a href="<?= e(url('/organizer/login')) ?>">Masuk Penyelenggara</a>
            <a href="<?= e(url('/organizer/register')) ?>">Daftar Penyelenggara Baru</a>
        </div>
    </div>
</section>