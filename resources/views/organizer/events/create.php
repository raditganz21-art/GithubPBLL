<?php
/** @var array<string, mixed> $profile */
/** @var list<array<string, mixed>> $topics */
$profile = $profile ?? [];
$topics = $topics ?? [];
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow">Portal Penyelenggara &bull; <?= e((string) ($profile['organization_name'] ?? '')) ?></p>
            <h1>Ajukan Kegiatan Baru</h1>
            <p class="muted-note">Isi rincian kegiatan di bawah ini. Pengajuan akan diperiksa Administrator sebelum tayang di halaman publik CompHub.</p>
        </div>
        <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">&larr; Kembali ke Dashboard</a>
    </div>

    <div class="auth-card auth-card-wide" style="max-width:780px;margin:0 auto;">
        <form method="post" action="<?= e(url('/organizer/events')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="filter-group">
                <label class="filter-label" for="event-type">Kategori *</label>
                <select id="event-type" name="event_type" class="glass-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="lomba" <?= old('event_type') === 'lomba' ? 'selected' : '' ?>>Lomba</option>
                    <option value="seminar" <?= old('event_type') === 'seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="webinar" <?= old('event_type') === 'webinar' ? 'selected' : '' ?>>Webinar</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="topic-slug">Topik *</label>
                <select id="topic-slug" name="topic_slug" class="glass-select" required>
                    <option value="">-- Pilih Topik --</option>
                    <option value="umum" <?= old('topic_slug') === 'umum' ? 'selected' : '' ?>>Umum</option>
                    <option value="teknologi" <?= old('topic_slug') === 'teknologi' ? 'selected' : '' ?>>Teknologi</option>
                    <option value="bisnis" <?= old('topic_slug') === 'bisnis' ? 'selected' : '' ?>>Bisnis</option>
                    <option value="akademik" <?= old('topic_slug') === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-title">Judul Kegiatan *</label>
                <input type="text" id="event-title" name="title" class="glass-input" placeholder="Contoh: Hackathon Nasional Mahasiswa 2026" value="<?= e(old('title')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-mode">Mode Pelaksanaan *</label>
                <select id="event-mode" name="mode" class="glass-select" required>
                    <option value="online" <?= old('mode', 'online') === 'online' ? 'selected' : '' ?>>Online (Daring)</option>
                    <option value="offline" <?= old('mode') === 'offline' ? 'selected' : '' ?>>Offline (Luring)</option>
                    <option value="hybrid" <?= old('mode') === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-location">Lokasi / Platform Pelaksanaan</label>
                <input type="text" id="event-location" name="location" class="glass-input" placeholder="Contoh: Zoom Meeting / Gedung Aula Polinema Malang" value="<?= e(old('location')) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-open">Pendaftaran Dibuka</label>
                <input type="datetime-local" id="reg-open" name="registration_open_at" class="glass-input" value="<?= e(old('registration_open_at')) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-deadline">Tenggat Waktu Pendaftaran *</label>
                <input type="datetime-local" id="reg-deadline" name="registration_deadline" class="glass-input" value="<?= e(old('registration_deadline')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-url">Tautan Pendaftaran Resmi *</label>
                <input type="url" id="reg-url" name="registration_url" class="glass-input" placeholder="https://formulir-pendaftaran.ac.id/daftar" value="<?= e(old('registration_url')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="contact-email">Email Kontak Panitia</label>
                <input type="email" id="contact-email" name="organizer_email" class="glass-input" value="<?= e(old('organizer_email', (string) ($profile['official_email'] ?? ''))) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-summary">Ringkasan Singkat *</label>
                <textarea id="event-summary" name="summary" class="glass-textarea" rows="3" placeholder="Ringkasan singkat kegiatan (1-2 kalimat)..." required><?= e(old('summary')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-description">Deskripsi Lengkap Kegiatan *</label>
                <textarea id="event-description" name="description" class="glass-textarea" rows="5" placeholder="Jelaskan detail kegiatan, linimasa, peserta sasaran, serta informasi penting lainnya..." required><?= e(old('description')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-requirements">Persyaratan Peserta (Opsional)</label>
                <textarea id="event-requirements" name="requirements" class="glass-textarea" rows="3" placeholder="Contoh: Mahasiswa aktif D3/D4/S1, tim maksimal 3 orang..."><?= e(old('requirements')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-benefits">Manfaat / Hadiah (Opsional)</label>
                <textarea id="event-benefits" name="benefits" class="glass-textarea" rows="3" placeholder="Contoh: Sertifikat nasional, uang pembinaan..."><?= e(old('benefits')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-poster">Poster Kegiatan (Opsional, JPG/PNG/WEBP Maks. 2MB)</label>
                <input type="file" id="event-poster" name="poster" class="glass-input" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>

            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary button">Kirim Pengajuan Kegiatan</button>
                <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>