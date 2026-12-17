<?php
/** @var array<string, mixed> $profile */
/** @var list<array<string, mixed>> $topics */
/** @var array<string, mixed>|null $event */
/** @var array<string, string> $formValues */
/** @var bool $isEdit */
$profile = $profile ?? [];
$topics = $topics ?? [];
$event = $event ?? null;
$formValues = $formValues ?? [];
$isEdit = (bool) ($isEdit ?? false);

$formAction = $isEdit && $event !== null
    ? url('/organizer/events/' . (int) $event['id'])
    : url('/organizer/events');

$val = static function (string $key, string $default = '') use ($event, $formValues): string {
    $oldVal = old($key);
    if ($oldVal !== '') {
        return $oldVal;
    }
    if (isset($formValues[$key]) && $formValues[$key] !== '') {
        return (string) $formValues[$key];
    }
    if (is_array($event) && isset($event[$key]) && $event[$key] !== null) {
        return (string) $event[$key];
    }
    return $default;
};

$currentEventType = $val('event_type');
if ($currentEventType === 'competition') {
    $currentEventType = 'lomba';
}
$currentLocation = $val('location');
if ($currentLocation === '' && is_array($event)) {
    $currentLocation = (string) ($event['location_text'] ?? '');
}
?>
<section class="container">
    <div class="page-head">
        <div>
            <p class="eyebrow">Portal Penyelenggara &bull; <?= e((string) ($profile['organization_name'] ?? '')) ?></p>
            <h1><?= $isEdit ? 'Revisi &amp; Upload Ulang Kegiatan' : 'Ajukan Kegiatan Baru' ?></h1>
            <p class="muted-note">
                <?= $isEdit
                    ? 'Perbaiki data atau unggah ulang poster sesuai catatan admin. Setelah dikirim, status kegiatan kembali ke Menunggu Verifikasi untuk ditinjau ulang.'
                    : 'Isi rincian kegiatan di bawah ini. Pengajuan akan diperiksa Administrator sebelum tayang di halaman publik CompHub.' ?>
            </p>
        </div>
        <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">&larr; Kembali ke Dashboard</a>
    </div>

    <?php if ($isEdit && ! empty($event['rejection_reason'])): ?>
        <div class="notice" style="max-width:780px;margin:0 auto 1.25rem;border-color:rgba(245,158,11,0.5);background:rgba(245,158,11,0.12);color:#FCD34D;">
            <strong>Catatan Revisi dari Admin:</strong>
            <p style="margin:0.35rem 0 0;"><?= nl2br(e((string) $event['rejection_reason'])) ?></p>
        </div>
    <?php endif; ?>

    <div class="auth-card auth-card-wide" style="max-width:780px;margin:0 auto;">
        <form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="filter-group">
                <label class="filter-label" for="event-type">Kategori *</label>
                <select id="event-type" name="event_type" class="glass-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="lomba" <?= $currentEventType === 'lomba' ? 'selected' : '' ?>>Lomba</option>
                    <option value="seminar" <?= $currentEventType === 'seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="webinar" <?= $currentEventType === 'webinar' ? 'selected' : '' ?>>Webinar</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="topic-slug">Topik *</label>
                <select id="topic-slug" name="topic_slug" class="glass-select" required>
                    <option value="">-- Pilih Topik --</option>
                    <option value="umum" <?= $val('topic_slug') === 'umum' ? 'selected' : '' ?>>Umum</option>
                    <option value="teknologi" <?= $val('topic_slug') === 'teknologi' ? 'selected' : '' ?>>Teknologi</option>
                    <option value="bisnis" <?= $val('topic_slug') === 'bisnis' ? 'selected' : '' ?>>Bisnis</option>
                    <option value="akademik" <?= $val('topic_slug') === 'akademik' ? 'selected' : '' ?>>Akademik</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-title">Judul Kegiatan *</label>
                <input type="text" id="event-title" name="title" class="glass-input" placeholder="Contoh: Hackathon Nasional Mahasiswa 2026" value="<?= e($val('title')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-mode">Mode Pelaksanaan *</label>
                <select id="event-mode" name="mode" class="glass-select" required>
                    <option value="online" <?= $val('mode', 'online') === 'online' ? 'selected' : '' ?>>Online (Daring)</option>
                    <option value="offline" <?= $val('mode') === 'offline' ? 'selected' : '' ?>>Offline (Luring)</option>
                    <option value="hybrid" <?= $val('mode') === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-location">Lokasi / Platform Pelaksanaan</label>
                <input type="text" id="event-location" name="location" class="glass-input" placeholder="Contoh: Zoom Meeting / Gedung Aula Polinema Malang" value="<?= e($currentLocation) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-open">Pendaftaran Dibuka</label>
                <input type="datetime-local" id="reg-open" name="registration_open_at" class="glass-input" value="<?= e($val('registration_open_at')) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-deadline">Tenggat Waktu Pendaftaran *</label>
                <input type="datetime-local" id="reg-deadline" name="registration_deadline" class="glass-input" value="<?= e($val('registration_deadline')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-url">Tautan Pendaftaran Resmi *</label>
                <input type="url" id="reg-url" name="registration_url" class="glass-input" placeholder="https://formulir-pendaftaran.ac.id/daftar" value="<?= e($val('registration_url')) ?>" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="contact-email">Email Kontak Panitia</label>
                <input type="email" id="contact-email" name="organizer_email" class="glass-input" value="<?= e($val('organizer_email', (string) ($profile['official_email'] ?? ''))) ?>">
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-summary">Ringkasan Singkat <?= $isEdit ? '(Opsional)' : '*' ?></label>
                <textarea id="event-summary" name="summary" class="glass-textarea" rows="3" placeholder="Ringkasan singkat kegiatan (1-2 kalimat)..." <?= $isEdit ? '' : 'required' ?>><?= e($val('summary')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-description">Deskripsi Lengkap Kegiatan *</label>
                <textarea id="event-description" name="description" class="glass-textarea" rows="5" placeholder="Jelaskan detail kegiatan, linimasa, peserta sasaran, serta informasi penting lainnya..." required><?= e($val('description')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-requirements">Persyaratan Peserta (Opsional)</label>
                <textarea id="event-requirements" name="requirements" class="glass-textarea" rows="3" placeholder="Contoh: Mahasiswa aktif D3/D4/S1, tim maksimal 3 orang..."><?= e($val('requirements')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-benefits">Manfaat / Hadiah (Opsional)</label>
                <textarea id="event-benefits" name="benefits" class="glass-textarea" rows="3" placeholder="Contoh: Sertifikat nasional, uang pembinaan..."><?= e($val('benefits')) ?></textarea>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="event-poster">Poster Kegiatan (<?= $isEdit ? 'Biarkan kosong jika tidak diganti' : 'Opsional' ?>, JPG/PNG/WEBP Maks. 2MB)</label>
                <?php if ($isEdit && ! empty($event['poster_path'])): ?>
                    <p class="admin-meta" style="margin:0 0 0.5rem;">
                        Poster saat ini:
                        <a href="<?= e(url('/media/poster/' . (int) $event['id'])) ?>" target="_blank" rel="noopener">Lihat poster saat ini</a>
                    </p>
                <?php endif; ?>
                <input type="file" id="event-poster" name="poster" class="glass-input" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>

            <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary button">
                    <?= $isEdit ? 'Kirim Ulang Revisi' : 'Kirim Pengajuan Kegiatan' ?>
                </button>
                <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>
