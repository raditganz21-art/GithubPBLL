<section class="auth-shell" style="max-width:600px;">
    <div class="auth-card auth-card-wide">
        <p class="eyebrow">Verifikasi Kelembagaan</p>
        <h1>Daftar sebagai Penyelenggara</h1>
        <p class="muted-note" style="margin-bottom:1.25rem;">Lengkapi identitas lembaga dan unggah surat keabsahan resmi (PDF) untuk diverifikasi oleh Administrator CompHub.</p>

        <div class="auth-tabs">
            <a href="<?= e(url('/organizer/login')) ?>" class="btn btn-ghost button button-secondary">Masuk Penyelenggara</a>
            <a href="<?= e(url('/organizer/register')) ?>" class="btn btn-primary button">Daftar Penyelenggara</a>
        </div>

        <form method="post" action="<?= e(url('/organizer/register')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="filter-group">
                <label class="filter-label" for="organizer_name">Nama Penyelenggara / PIC</label>
                <input type="text" id="organizer_name" name="organizer_name" class="glass-input" placeholder="Contoh: Panitia Dies Natalis / Nama PIC" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="org_email">Email Resmi (Kampus / Organisasi / Perusahaan)</label>
                <input type="email" id="org_email" name="email" class="glass-input" placeholder="event@institusi.ac.id" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="provider_type">Jenis Penyelenggara</label>
                <select id="provider_type" name="provider_type" class="glass-select" required>
                    <option value="">Pilih jenis penyelenggara</option>
                    <option value="kampus">Kampus</option>
                    <option value="organisasi">Organisasi</option>
                    <option value="perusahaan">Perusahaan</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="institution_name">Nama Institusi atau Organisasi</label>
                <input type="text" id="institution_name" name="institution_name" class="glass-input" placeholder="Contoh: Politeknik Negeri Malang / Himpunan Mahasiswa" required>
            </div>

            <div class="filter-group">
                <label class="filter-label" for="verification_document">Surat Keabsahan Penyelenggara (PDF, maks. 5 MB)</label>
                <input type="file" id="verification_document" name="verification_document" accept="application/pdf,.pdf" required>
                <small style="color:var(--text-secondary);font-size:0.8rem;">Unggah surat tugas, SK kepanitiaan, atau surat keterangan resmi dari kampus/organisasi/perusahaan.</small>
            </div>

            <?php
            $id = 'org-reg-password';
            $name = 'password';
            $label = 'Password (minimal 8 karakter)';
            $placeholder = 'Buat password';
            $autocomplete = 'new-password';
            require dirname(__DIR__) . '/partials/password-input.php';

            $id = 'org-reg-password-confirm';
            $name = 'password_confirmation';
            $label = 'Konfirmasi Password';
            $placeholder = 'Ulangi password';
            $autocomplete = 'new-password';
            require dirname(__DIR__) . '/partials/password-input.php';
            ?>

            <button type="submit" class="btn btn-primary button">Kirim Pendaftaran Penyelenggara</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('/organizer/login')) ?>">Sudah terdaftar? Masuk Penyelenggara</a>
            <a href="<?= e(url('/masuk')) ?>">Masuk sebagai User / Admin</a>
        </div>
    </div>
</section>