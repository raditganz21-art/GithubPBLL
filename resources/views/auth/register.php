<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">Pendaftaran Pengguna</p>
        <h1>Buat Akun CompHub</h1>
        <p class="muted-note" style="margin-bottom:1.25rem;">Simpan kegiatan favorit Anda dan terima pengingat pendaftaran otomatis melalui email.</p>

        <div class="auth-tabs">
            <a href="<?= e(url('/masuk')) ?>" class="btn btn-ghost button button-secondary">Masuk</a>
            <a href="<?= e(url('/daftar')) ?>" class="btn btn-primary button">Buat Akun</a>
        </div>

        <form method="post" action="<?= e(url('/daftar')) ?>">
            <?= csrf_field() ?>

            <div class="filter-group">
                <label class="filter-label" for="reg-name">Nama Lengkap</label>
                <input
                    type="text"
                    id="reg-name"
                    name="name"
                    class="glass-input"
                    placeholder="Nama lengkap Anda"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="filter-group">
                <label class="filter-label" for="reg-email">Email</label>
                <input
                    type="email"
                    id="reg-email"
                    name="email"
                    class="glass-input"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required
                >
            </div>

            <?php
            $id = 'reg-password';
            $name = 'password';
            $label = 'Password (minimal 8 karakter)';
            $placeholder = 'Buat password';
            $autocomplete = 'new-password';
            require dirname(__DIR__) . '/partials/password-input.php';

            $id = 'reg-password-confirmation';
            $name = 'password_confirmation';
            $label = 'Konfirmasi Password';
            $placeholder = 'Ulangi password';
            $autocomplete = 'new-password';
            require dirname(__DIR__) . '/partials/password-input.php';
            ?>

            <button type="submit" class="btn btn-primary button">Buat Akun</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('/masuk')) ?>">Sudah punya akun? Masuk</a>
            <a href="<?= e(url('/organizer/register')) ?>">Daftar sebagai Penyelenggara</a>
        </div>
    </div>
</section>