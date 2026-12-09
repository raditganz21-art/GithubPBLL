<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">Akun Pengguna &amp; Administrator</p>
        <h1>Masuk ke CompHub</h1>
        <p class="muted-note" style="margin-bottom:1.25rem;">Masuk menggunakan email dan password terdaftar. Hak akses ditentukan otomatis sesuai akun Anda.</p>

        <div class="auth-tabs">
            <a href="<?= e(url('/masuk')) ?>" class="btn btn-primary button">Masuk</a>
            <a href="<?= e(url('/daftar')) ?>" class="btn btn-ghost button button-secondary">Buat Akun</a>
        </div>

        <?php require dirname(__DIR__) . '/partials/form-errors.php'; ?>

        <form method="post" action="<?= e(url('/masuk')) ?>">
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

        <hr style="border:0;border-top:1px solid rgba(255,255,255,0.14);margin:1.35rem 0;">

        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
            <span style="font-size:0.88rem;color:var(--text-secondary);">Ingin mempublikasikan lomba/webinar?</span>
            <a href="<?= e(url('/organizer/login')) ?>" class="btn btn-ghost button button-secondary button-small">Masuk / Daftar sebagai Penyelenggara</a>
        </div>
    </div>
</section>