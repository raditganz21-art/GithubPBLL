<?php
/** @var list<array<string, mixed>> $latest */
/** @var list<array<string, mixed>> $deadlineSoon */
/** @var list<array<string, mixed>> $categories */
/** @var int $openCount */
?>
<section class="hero hero-split">
    <div class="hero-copy">
        <p class="eyebrow">Informasi kegiatan kampus</p>
        <h1>Lomba, webinar, dan seminar dalam satu tempat.</h1>
        <p>Temukan jadwal, batas pendaftaran, dan penyelenggara terverifikasi. Masuk untuk membuka detail lengkap, menyimpan kegiatan ke bookmark, dan menerima pengingat email otomatis.</p>

        <div class="top-search-wrapper">
            <form class="search-glass-form" method="get" action="<?= e(url('/kegiatan')) ?>" role="search">
                <input
                    id="q"
                    name="q"
                    type="search"
                    placeholder="Cari berdasarkan judul lomba, webinar, atau seminar..."
                    aria-label="Cari judul kegiatan"
                >
                <button type="submit" class="btn btn-primary button">Cari Kegiatan</button>
            </form>
        </div>

        <nav class="category-pills" aria-label="Kategori Kegiatan">
            <a href="<?= e(url('/kegiatan')) ?>" class="pill-btn is-active">Semua</a>
            <a href="<?= e(url('/kegiatan?type=lomba')) ?>" class="pill-btn">Lomba</a>
            <a href="<?= e(url('/kegiatan?type=webinar')) ?>" class="pill-btn">Webinar</a>
            <a href="<?= e(url('/kegiatan?type=seminar')) ?>" class="pill-btn">Seminar</a>
        </nav>

        <?php if (auth_user() === null): ?>
            <div class="hero-actions">
                <a class="btn btn-primary button" href="<?= e(url('/masuk')) ?>">Masuk / Daftar User</a>
                <a class="btn btn-ghost button button-secondary" href="<?= e(url('/penyelenggara')) ?>">Daftar Penyelenggara</a>
            </div>
        <?php else: ?>
            <div class="hero-actions">
                <a class="btn btn-primary button" href="<?= e(url('/tersimpan')) ?>">Kegiatan Tersimpan</a>
                <a class="btn btn-ghost button button-secondary" href="<?= e(url('/notifikasi')) ?>">Notifikasi</a>
            </div>
        <?php endif; ?>
    </div>

    <aside class="hero-panel glass-panel" aria-label="Ringkasan CompHub">
        <p class="hero-count"><strong><?= (int) $openCount ?></strong> kegiatan terbuka</p>
        <ul class="hero-facts">
            <li><?= count($categories) ?> topik tersedia: <?= e(implode(', ', array_column($categories, 'name'))) ?></li>
            <li>Tanggal pelaksanaan dan batas pendaftaran tampil di setiap kartu</li>
            <li>Pengingat email otomatis H-7, H-5, H-3, dan H-1 untuk kegiatan yang disimpan</li>
        </ul>
    </aside>
</section>

<section class="section" aria-labelledby="terbaru-heading">
    <div class="section-head">
        <h2 id="terbaru-heading">Kegiatan terbaru</h2>
        <a href="<?= e(url('/kegiatan')) ?>">Lihat semua kegiatan</a>
    </div>
    <?php if ($latest === []): ?>
        <div class="empty-state">
            <strong>Belum ada kegiatan terbuka.</strong>
            <p>Silakan periksa kembali beberapa saat lagi.</p>
        </div>
    <?php else: ?>
        <div class="events-grid event-grid">
            <?php foreach ($latest as $event): ?>
                <?php $hideReportButton = true; require dirname(__DIR__) . '/partials/event-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section" aria-labelledby="tenggat-heading">
    <div class="section-head">
        <h2 id="tenggat-heading">Segera tutup</h2>
        <a href="<?= e(url('/kegiatan?sort=deadline')) ?>">Urutkan tenggat</a>
    </div>
    <?php if ($deadlineSoon === []): ?>
        <div class="empty-state">
            <strong>Belum ada tenggat dalam 14 hari ke depan.</strong>
            <p>Jelajahi seluruh katalog untuk melihat jadwal mendatang.</p>
        </div>
    <?php else: ?>
        <div class="events-grid event-grid">
            <?php foreach ($deadlineSoon as $event): ?>
                <?php $hideReportButton = true; require dirname(__DIR__) . '/partials/event-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section steps" aria-labelledby="alur-heading">
    <h2 id="alur-heading">Alur singkat</h2>
    <ol class="step-list">
        <li><strong>Lihat ringkasan</strong><span>Tanggal, tenggat pendaftaran, dan penyelenggara tampil langsung di katalog.</span></li>
        <li><strong>Masuk</strong><span>Detail lengkap, panduan PDF, dan tautan pendaftaran resmi terbuka setelah masuk.</span></li>
        <li><strong>Simpan Bookmark</strong><span>Simpan kegiatan untuk menerima pengingat otomatis menjelang penutupan pendaftaran.</span></li>
    </ol>
</section>

<section class="section provider-cta glass-panel">
    <h2 style="margin-top:0;">Daftar Penyelenggara</h2>
    <p style="color:var(--text-secondary);">Lihat kampus, organisasi, dan perusahaan penyelenggara yang sudah terverifikasi di CompHub.</p>
    <a class="btn btn-ghost button button-secondary" href="<?= e(url('/penyelenggara')) ?>">Cari daftar penyelenggara</a>
</section>