<?php
/** @var array<string, mixed> $profile */
/** @var list<array<string, mixed>> $categories */
?>
<section class="submission-shell">
    <div class="submission-head">
        <p class="eyebrow">Pengajuan Kegiatan Baru</p>
        <h1>Formulir Publikasi Kegiatan</h1>
        <p class="muted-note">Penyelenggara: <strong><?= e((string) ($profile['organization_name'] ?? '')) ?></strong>. Pastikan batas penutupan pendaftaran akurat karena digunakan untuk sistem pengingat email otomatis.</p>
    </div>

    <form class="submission-form" method="post" action="<?= e(url('/organizer/events')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <fieldset>
            <legend>A. Identitas Kegiatan</legend>

            <label for="event_type">Jenis Kegiatan</label>
            <select id="event_type" name="event_type" class="glass-select" required>
                <option value="">Pilih jenis kegiatan</option>
                <option value="lomba">Lomba</option>
                <option value="webinar">Webinar</option>
                <option value="seminar">Seminar</option>
            </select>

            <label for="title">Judul Kegiatan</label>
            <input type="text" id="title" name="title" class="glass-input" placeholder="Contoh: Lomba Karya Tulis Ilmiah Nasional 2026" required>

            <label for="category_id">Topik Kegiatan</label>
            <select id="category_id" name="category_id" class="glass-select" required>
                <option value="">Pilih topik</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"><?= e((string) $cat['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="description">Deskripsi Kegiatan</label>
            <textarea id="description" name="description" class="glass-textarea" placeholder="Jelaskan detail acara, rangkaian kegiatan, dan hadiah/manfaat..." required></textarea>

            <label for="requirements">Persyaratan Peserta</label>
            <textarea id="requirements" name="requirements" class="glass-textarea" placeholder="Contoh: Mahasiswa aktif D3/D4/S1 seluruh Indonesia..."></textarea>
        </fieldset>

        <fieldset>
            <legend>B. Jadwal dan Lokasi</legend>

            <label for="event_start_at">Tanggal &amp; Waktu Mulai Pelaksanaan (WIB)</label>
            <input type="datetime-local" id="event_start_at" name="event_start_at" class="glass-input" required>

            <label for="event_end_at">Tanggal &amp; Waktu Selesai Pelaksanaan (WIB)</label>
            <input type="datetime-local" id="event_end_at" name="event_end_at" class="glass-input">

            <label for="mode">Mode Pelaksanaan</label>
            <select id="mode" name="mode" class="glass-select" required>
                <option value="online">Online</option>
                <option value="offline">Offline</option>
                <option value="hybrid">Hybrid</option>
            </select>

            <label for="location_text">Lokasi Kegiatan / Platform</label>
            <input type="text" id="location_text" name="location_text" class="glass-input" placeholder="Contoh: Zoom Meeting / Auditorium Politeknik Negeri Malang" required>
        </fieldset>

        <fieldset>
            <legend>C. Informasi Pendaftaran (Sumber Pengingat Email)</legend>

            <label for="registration_start_at">Tanggal Pendaftaran Dibuka (Opsional)</label>
            <input type="datetime-local" id="registration_start_at" name="registration_start_at" class="glass-input">

            <label for="registration_deadline">Tanggal Pendaftaran Ditutup (WIB)</label>
            <input type="datetime-local" id="registration_deadline" name="registration_deadline" class="glass-input" required>

            <label for="source_note">Informasi Tambahan Pendaftaran (Opsional)</label>
            <input type="text" id="source_note" name="source_note" class="glass-input" placeholder="Contoh: Biaya pendaftaran gelombang 1 gratis">
        </fieldset>

        <fieldset>
            <legend>D. Tautan dan Berkas</legend>

            <label for="registration_url">Tautan Pendaftaran Resmi</label>
            <input type="url" id="registration_url" name="registration_url" class="glass-input" placeholder="https://..." required>

            <label for="source_url">Tautan Sumber / Referensi Kegiatan</label>
            <input type="url" id="source_url" name="source_url" class="glass-input" placeholder="https://instagram.com/...">

            <label for="poster">Poster Kegiatan (JPEG, JPG, PNG, WebP — maks. 5 MB)</label>
            <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp" required>

            <label for="guidebook">Panduan / Guidebook Kegiatan (PDF — Opsional, maks. 10 MB)</label>
            <input type="file" id="guidebook" name="guidebook" accept="application/pdf,.pdf">
        </fieldset>

        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary button">Kirim Pengajuan untuk Moderasi</button>
            <a href="<?= e(url('/organizer/dashboard')) ?>" class="btn btn-ghost button button-secondary">Batal</a>
        </div>
    </form>
</section>