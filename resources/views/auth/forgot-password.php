<section class="auth-card">
    <p class="eyebrow">Pemulihan Akun</p>
    <h1>Lupa Kata Sandi</h1>
    <p class="muted-note" style="margin-bottom:1rem;">Masukkan email terdaftar (Pengguna atau Penyelenggara). Sistem akan mengirimkan <strong>Kode OTP 6-digit</strong> melalui email Anda.</p>

    <?php require dirname(__DIR__) . '/partials/form-errors.php'; ?>

    <form method="post" action="<?= e(url('/lupa-sandi')) ?>" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email Terdaftar</label>
        <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required value="<?= e(old('email')) ?>">
        <button type="submit" class="button">Kirim Kode OTP</button>
    </form>

    <div class="auth-links">
        <a href="<?= e(url('/atur-sandi')) ?>">Sudah punya kode OTP? Masukkan di sini</a>
        <a href="<?= e(url('/masuk')) ?>">Masuk Pengguna / Admin</a>
        <a href="<?= e(url('/organizer/login')) ?>">Masuk Penyelenggara</a>
    </div>
</section>