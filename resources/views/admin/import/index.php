<?php
/** @var array<string, mixed>|null $report */
/** @var string|null $error */
$report = $report ?? null;
$error = $error ?? null;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Admin</p>
        <h1>Impor Kegiatan</h1>
        <p class="muted-note">Unggah berkas JSON data kegiatan. Biarkan "Uji coba" tercentang untuk memeriksa berkas tanpa menyimpan perubahan.</p>
    </div>
</div>

<?php require __DIR__ . '/../_nav.php'; ?>

<?php if ($error !== null): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/impor')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <p>
        <label for="berkas">Berkas JSON (maksimal 2 MB)</label><br>
        <input type="file" id="berkas" name="berkas" accept=".json,application/json" required>
    </p>
    <p>
        <label>
            <input type="checkbox" name="dry_run" value="1" checked>
            Uji coba (tidak menyimpan perubahan)
        </label>
    </p>
    <button type="submit" class="button">Impor</button>
</form>

<?php if ($report !== null): ?>
    <section class="import-report">
        <h2><?= $report['dry_run'] ? 'Hasil uji coba' : 'Hasil impor' ?></h2>
        <?php if ($report['errors'] !== []): ?>
            <div class="alert alert-error" role="alert">
                <p>Impor dibatalkan. Perbaiki kesalahan berikut lalu coba lagi:</p>
                <ul>
                    <?php foreach ($report['errors'] as $message): ?>
                        <li><?= e((string) $message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php else: ?>
            <ul>
                <li>Ditambahkan: <?= (int) $report['inserted'] ?></li>
                <li>Diperbarui: <?= (int) $report['updated'] ?></li>
                <li>Dilewati: <?= (int) $report['skipped'] ?></li>
            </ul>
        <?php endif; ?>
        <?php if ($report['warnings'] !== []): ?>
            <h3>Peringatan</h3>
            <ul>
                <?php foreach ($report['warnings'] as $message): ?>
                    <li><?= e((string) $message) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
