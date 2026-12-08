<?php
/** @var array<string, mixed> $profile */
/** @var list<array<string, mixed>> $categories */
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow">Pengajuan Kegiatan Penyelenggara</p>
            <h1>Ajukan Kegiatan Baru</h1>
            <p class="muted-note">Penyelenggara: <strong><?= e((string) ($profile['organization_name'] ?? 'Penyelenggara')) ?></strong>. Kegiatan akan ditinjau Administrator sebelum dipublikasikan.</p>
        </div>
        <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">&larr; Kembali ke Dashboard</a>
    </div>

    <form method="post" action="<?= e(url('/organizer/events')) ?>" enctype="multipart/form-data" class="auth-card" style="max-width:780px;margin:0 auto;">
        <?= csrf_field() ?>

        <div class="filter-group">
            <label class="filter-label" for="event_type">Jenis Kegiatan *</label>
            <select id="event_type" name="event_type" class="glass-input" required>
                <option value="">-- Pilih Jenis Kegiatan --</option>
                <option value="lomba">Lomba</option>
                <option value="webinar">Webinar</option>
                <option value="seminar">Seminar</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="title">Judul Kegiatan *</label>
            <input type="text" id="title" name="title" class="glass-input" placeholder="Contoh: Hackathon Nasional Mahasiswa 2026" required>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="category_id">Kategori / Topik *</label>
            <select id="category_id" name="category_id" class="glass-input" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="description">Deskripsi Kegiatan *</label>
            <textarea id="description" name="description" rows="4" class="glass-input" placeholder="Jelaskan gambaran acara, manfaat, dan rangkaian kegiatan..." required></textarea>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="requirements">Syarat &amp; Ketentuan Peserta</label>
            <textarea id="requirements" name="requirements" rows="3" class="glass-input" placeholder="Contoh: Mahasiswa aktif D3/D4/S1, tim maksimal 3 orang..."></textarea>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
            <div class="filter-group">
                <label class="filter-label" for="mode">Mode Pelaksanaan *</label>
                <select id="mode" name="mode" class="glass-input" required>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                    <option value="hybrid">Hybrid</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="location_text">Lokasi / Platform</label>
                <input type="text" id="location_text" name="location_text" class="glass-input" placeholder="Zoom / Aula Kampus / Kota">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
            <div class="filter-group">
                <label class="filter-label" for="event_start_at">Waktu Mulai Pelaksanaan *</label>
                <input type="datetime-local" id="event_start_at" name="event_start_at" class="glass-input" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event_end_at">Waktu Selesai Pelaksanaan</label>
                <input type="datetime-local" id="event_end_at" name="event_end_at" class="glass-input">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
            <div class="filter-group">
                <label class="filter-label" for="registration_start_at">Pendaftaran Dibuka</label>
                <input type="datetime-local" id="registration_start_at" name="registration_start_at" class="glass-input">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="registration_deadline">Tenggat Waktu Pendaftaran *</label>
                <input type="datetime-local" id="registration_deadline" name="registration_deadline" class="glass-input" required>
            </div>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="registration_url">Tautan Pendaftaran Resmi *</label>
            <input type="url" id="registration_url" name="registration_url" class="glass-input" placeholder="https://..." required>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="source_url">Tautan Informasi / Publikasi Resmi (Opsional)</label>
            <input type="url" id="source_url" name="source_url" class="glass-input" placeholder="https://instagram.com/... atau website resmi">
        </div>

        <div class="filter-group">
            <label class="filter-label" for="poster">Poster Kegiatan (JPG / PNG / WebP, Maks. 5 MB) *</label>
            <input type="file" id="poster" name="poster" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="glass-input" required>
        </div>

        <div class="filter-group">
            <label class="filter-label" for="guidebook">Guidebook / Tor PDF (Opsional, Maks. 10 MB)</label>
            <input type="file" id="guidebook" name="guidebook" accept=".pdf,application/pdf" class="glass-input">
        </div>

        <div style="display:flex;gap:0.75rem;justify-content:flex-end;margin-top:1.25rem;">
            <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">Batal</a>
            <button type="submit" class="btn btn-primary button">Kirim Pengajuan Kegiatan</button>
        </div>
    </form>
</section>