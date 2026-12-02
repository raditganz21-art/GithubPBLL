<?php /** @var string $email */ ?>
<section class="auth-card">
    <h1>Atur Ulang Kata Sandi</h1>
    <?php require dirname(__DIR__) . '/partials/form-errors.php'; ?>
    <form method="post" action="<?= e(url('/atur-sandi')) ?>" novalidate>
        <?= csrf_field() ?>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email !== '' ? $email : old('email')) ?>">
        <label for="otp">Kode OTP</label>
        <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required value="<?= e(old('otp')) ?>">
        <label for="password">Kata sandi baru</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
        <label for="password_confirmation">Ulangi kata sandi baru</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
        <button type="submit" class="button">Simpan kata sandi</button>
    </form>
</section>
