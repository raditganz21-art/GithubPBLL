<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">Portal Penyelenggara Kegiatan</p>
        <h1>Masuk Penyelenggara</h1>
        <p class="muted-note" style="margin-bottom:1.25rem;">Khusus kampus, organisasi mahasiswa, dan perusahaan yang telah terverifikasi di CompHub.</p>

        <div class="auth-tabs">
            <a href="<?= e(url('/organizer/login')) ?>" class="btn btn-primary button">Masuk Penyelenggara</a>
            <a href="<?= e(url('/organizer/register')) ?>" class="btn btn-ghost button button-secondary">Daftar Penyelenggara</a>
        </div>

        <form method="post" action="<?= e(url('/organizer/login')) ?>">
            <?= csrf_field() ?>

            <div class="filter-group">
                <label class="filter-label" for="org-login-email">Email Resmi Penyelenggara</label>
                <input
                    type="email"
                    id="org-login-email"
                    name="email"
                    class="glass-input"
                    placeholder="panitia@polinema.ac.id"
                    autocomplete="email"
                    required
                >
            </div>

            <?php
            $id = 'org-login-password';
            $name = 'password';
            $label = 'Password';
            $placeholder = 'Masukkan password penyelenggara';
            $autocomplete = 'current-password';
            require dirname(__DIR__) . '/partials/password-input.php';
            ?>

            <button type="submit" class="btn btn-primary button">Masuk ke Dashboard Penyelenggara</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('/organizer/status')) ?>">Cek status verifikasi akun</a>
            <a href="<?= e(url('/lupa-sandi')) ?>">Lupa password?</a>
            <a href="<?= e(url('/masuk')) ?>">Masuk sebagai User / Admin</a>
        </div>
    </div>
</section>