<?php /** @var string $email */ ?>
<section class="auth-card">
    <p class="eyebrow">Verifikasi OTP</p>
    <h1>Atur Ulang Kata Sandi</h1>
    <p class="muted-note" style="margin-bottom:1rem;">Masukkan kode OTP 6-digit yang dikirim ke email Anda beserta kata sandi baru.</p>

    <?php require dirname(__DIR__) . '/partials/form-errors.php'; ?>

    <form method="post" action="<?= e(url('/atur-sandi')) ?>" novalidate>
        <?= csrf_field() ?>

        <label for="email">Email Terdaftar</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email !== '' ? $email : old('email')) ?>">

        <label for="otp">Kode OTP (6 Digit)</label>
        <input
            id="otp"
            name="otp"
            type="text"
            inputmode="numeric"
            pattern="[0-9]{6}"
            maxlength="6"
            placeholder="000000"
            autocomplete="one-time-code"
            style="letter-spacing:0.35em;font-size:1.25rem;font-weight:700;text-align:center;"
            required
            value="<?= e(old('otp')) ?>"
        >

        <label for="password">Kata sandi baru (minimal 8 karakter)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">

        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">

        <button type="submit" class="button">Verifikasi OTP &amp; Simpan Sandi</button>
    </form>

    <div class="auth-links">
        <a href="<?= e(url('/lupa-sandi')) ?>">Kirim ulang kode OTP</a>
        <a href="<?= e(url('/masuk')) ?>">Kembali ke halaman masuk</a>
    </div>
</section>