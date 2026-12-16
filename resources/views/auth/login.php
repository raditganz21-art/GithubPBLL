<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">Akun CompHub</p>
        <h1>Masuk ke CompHub</h1>
        <p class="muted-note auth-intro">Masuk menggunakan email dan password terdaftar untuk melihat detail kegiatan.</p>

        <?php require dirname(__DIR__) . '/partials/form-errors.php'; ?>

        <form method="post" action="<?= e(url('/masuk')) ?>" class="auth-form">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e((string) ($_GET['next'] ?? '')) ?>">

            <div class="filter-group">
                <label class="filter-label" for="login-email">Email</label>
                <input
                    type="email"
                    id="login-email"
                    name="email"
                    class="glass-input"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required
                >
            </div>

            <?php
            $id = 'login-password';
            $name = 'password';
            $label = 'Password';
            $placeholder = 'Masukkan password Anda';
            $autocomplete = 'current-password';
            require dirname(__DIR__) . '/partials/password-input.php';
            ?>

            <button type="submit" class="btn btn-primary button">Masuk</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('/lupa-sandi')) ?>">Lupa password?</a>
        </div>

        <p class="auth-register">Belum punya akun? <a href="<?= e(url('/daftar')) ?>">Buat akun</a></p>

        <hr class="auth-divider">

        <div class="auth-organizer">
            <span class="auth-organizer-text">Ingin mempublikasikan lomba/webinar?</span>
            <a href="<?= e(url('/organizer/login')) ?>" class="btn btn-ghost button button-secondary button-small">Masuk / Daftar sebagai Penyelenggara</a>
        </div>
    </div>
</section>