<?php
/** @var string $title */
/** @var string $content */
/** @var int $notificationCount */
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    @session_start();
}

$notificationCount = (int) ($notificationCount ?? 0);
$currentUser = null;
try {
    $currentUser = auth_user();
} catch (\Throwable) {
    $currentUser = null;
}

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$isOrganizer = (($currentUser['role'] ?? '') === 'provider') || ! empty($_SESSION['organizer_user_id']);
$isAdmin = ($currentUser['role'] ?? '') === 'admin';
$organizerLabel = (string) ($_SESSION['organizer_name'] ?? ($currentUser['name'] ?? 'Penyelenggara'));

// Hitung notifikasi khusus Admin: penyelenggara tertahan verifikasi + pengajuan kegiatan baru
$pendingProviderCount = 0;
$pendingEventCount = 0;
if ($isAdmin) {
    try {
        /** @var \App\Core\Database $dbInstance */
        $dbInstance = function_exists('app')
            ? app(\App\Core\Database::class)
            : \App\Core\Database::connectFromConfig();

        $rowProv = $dbInstance->selectOne(
            "SELECT COUNT(*) AS total FROM provider_profiles WHERE verification_status = 'pending'"
        );
        $pendingProviderCount = (int) ($rowProv['total'] ?? 0);

        $rowEvt = $dbInstance->selectOne(
            "SELECT COUNT(*) AS total FROM events WHERE status IN ('pending', 'changes_requested')"
        );
        $pendingEventCount = (int) ($rowEvt['total'] ?? 0);
    } catch (\Throwable) {
        $pendingProviderCount = 0;
        $pendingEventCount = 0;
    }
}
$adminNotifCount = $pendingProviderCount + $pendingEventCount;

if (PHP_SAPI !== 'cli') {
    if ($isOrganizer) {
        if ($currentPath === '/ajukan') {
            header('Location: ' . url('/organizer/events/create'));
            exit;
        }
        if (in_array($currentPath, ['/dasbor', '/tersimpan', '/masuk', '/daftar', '/organizer/login', '/organizer/register'], true)) {
            header('Location: ' . url('/organizer/dashboard'));
            exit;
        }
    } elseif ($isAdmin) {
        if ($currentPath === '/notifikasi') {
            header('Location: ' . url('/admin/notifications'));
            exit;
        }
        $forbiddenUserPaths = [
            '/dasbor',
            '/tersimpan',
            '/ajukan',
            '/lomba',
            '/webinar',
            '/seminar',
            '/penyelenggara',
            '/kegiatan',
        ];
        if (in_array($currentPath, $forbiddenUserPaths, true)) {
            header('Location: ' . url('/admin'));
            exit;
        }
    } elseif ($currentPath === '/ajukan') {
        header('Location: ' . url($currentUser !== null ? '/dasbor' : '/organizer/login'));
        exit;
    }
}

$navItems = [
    '/lomba' => 'Lomba',
    '/webinar' => 'Webinar',
    '/seminar' => 'Seminar',
    '/penyelenggara' => 'Penyelenggara',
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'CompHub') ?> — CompHub</title>
    <?php if (! empty($description)): ?>
        <meta name="description" content="<?= e($description) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>">
    <script src="<?= e(asset('/assets/js/app.js')) ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="site-header">
        <nav class="site-nav" aria-label="Navigasi utama">
            <?php if ($isAdmin): ?>
                <a class="brand" href="<?= e(url('/admin')) ?>"><img src="<?= e(asset('/assets/img/comphub-logo.png')) ?>" alt="CompHub" width="269" height="32"></a>
                <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">Menu</button>
                <div class="nav-links" id="primary-nav" data-nav>
                    <a href="<?= e(url('/admin')) ?>" <?= $currentPath === '/admin' ? 'aria-current="page"' : '' ?>>Dashboard Admin</a>
                    <a href="<?= e(url('/admin/notifications')) ?>" <?= $currentPath === '/admin/notifications' ? 'aria-current="page"' : '' ?>>
                        Notifikasi
                        <?php if ($adminNotifCount > 0): ?>
                            <span class="nav-badge"><?= $adminNotifCount ?></span>
                        <?php endif; ?>
                    </a>
                    <details class="profile-menu">
                        <summary><?= e($currentUser['name'] ?? 'Admin') ?></summary>
                        <div class="profile-menu-panel">
                            <div style="padding:0.5rem 0.75rem;border-bottom:1px solid rgba(255,255,255,0.1);margin-bottom:0.35rem;">
                                <strong style="display:block;font-size:0.9rem;"><?= e($currentUser['name'] ?? 'Administrator') ?></strong>
                                <span style="font-size:0.78rem;color:var(--text-secondary);">Administrator Sistem</span>
                            </div>
                            <a href="<?= e(url('/admin')) ?>">Dashboard Admin</a>
                            <a href="<?= e(url('/admin/notifications')) ?>">
                                Notifikasi
                                <?php if ($adminNotifCount > 0): ?>
                                    <span class="nav-badge"><?= $adminNotifCount ?></span>
                                <?php endif; ?>
                            </a>
                            <form method="post" action="<?= e(url('/keluar')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="link-button">Keluar</button>
                            </form>
                        </div>
                    </details>
                </div>
            <?php elseif ($isOrganizer): ?>
                <a class="brand" href="<?= e(url('/organizer/dashboard')) ?>"><img src="<?= e(asset('/assets/img/comphub-logo.png')) ?>" alt="CompHub" width="269" height="32"></a>
                <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">Menu</button>
                <div class="nav-links" id="primary-nav" data-nav>
                    <a href="<?= e(url('/organizer/dashboard')) ?>" <?= $currentPath === '/organizer/dashboard' ? 'aria-current="page"' : '' ?>>Dashboard Penyelenggara</a>
                    <a class="nav-cta" href="<?= e(url('/organizer/events/create')) ?>">+ Ajukan Kegiatan</a>
                    <a href="<?= e(url('/notifikasi')) ?>" <?= $currentPath === '/notifikasi' ? 'aria-current="page"' : '' ?>>Notifikasi<?php if ($notificationCount > 0): ?><span class="nav-badge"><?= $notificationCount ?></span><?php endif; ?></a>
                    <details class="profile-menu">
                        <summary><?= e($organizerLabel) ?></summary>
                        <div class="profile-menu-panel">
                            <a href="<?= e(url('/organizer/dashboard')) ?>">Dashboard Penyelenggara</a>
                            <a href="<?= e(url('/organizer/events/create')) ?>">Ajukan Kegiatan</a>
                            <a href="<?= e(url('/notifikasi')) ?>">Notifikasi</a>
                            <form method="post" action="<?= e(url('/keluar')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="link-button">Keluar</button>
                            </form>
                        </div>
                    </details>
                </div>
            <?php else: ?>
                <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('/assets/img/comphub-logo.png')) ?>" alt="CompHub" width="269" height="32"></a>
                <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">Menu</button>
                <div class="nav-links" id="primary-nav" data-nav>
                    <?php foreach ($navItems as $href => $label): ?>
                        <?php if (in_array($href, ['/lomba', '/webinar', '/seminar'], true)): ?>
                            <span class="nav-static" aria-disabled="true"><?= e($label) ?></span>
                        <?php else: ?>
                            <a href="<?= e(url($href)) ?>" <?= $currentPath === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <form class="nav-search" method="get" action="<?= e(url('/kegiatan')) ?>" role="search">
                        <label class="visually-hidden" for="nav-q">Cari kegiatan</label>
                        <input id="nav-q" name="q" type="search" placeholder="Cari kegiatan">
                        <button type="submit" class="button button-small">Cari</button>
                    </form>
                    <?php if ($currentUser !== null): ?>
                        <details class="profile-menu">
                            <summary><?= e($currentUser['name'] ?? 'Akun') ?></summary>
                            <div class="profile-menu-panel">
                                <a href="<?= e(url('/dasbor')) ?>">Dasbor</a>
                                <a href="<?= e(url('/tersimpan')) ?>">Tersimpan</a>
                                <a href="<?= e(url('/notifikasi')) ?>">Notifikasi<?php if ($notificationCount > 0): ?><span class="nav-badge"><?= $notificationCount ?></span><?php endif; ?></a>
                                <form method="post" action="<?= e(url('/keluar')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="link-button">Keluar</button>
                                </form>
                            </div>
                        </details>
                    <?php else: ?>
                        <a href="<?= e(url('/masuk')) ?>">Masuk</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </nav>
    </header>
    <main id="main" class="site-main">
        <?php
        $flashTypes = [
            'status'  => 'alert-success',
            'success' => 'alert-success',
            'warning' => 'alert-warning',
            'error'   => 'alert-error',
            'info'    => 'alert-info',
        ];

        foreach ($flashTypes as $type => $class):
            $message = function_exists('flash') ? flash($type) : null;
            if (! is_string($message) || $message === '') {
                $message = $_SESSION['_flash'][$type] ?? ($_SESSION['flash'][$type] ?? null);
            }

            if (isset($_SESSION['_flash'][$type])) {
                unset($_SESSION['_flash'][$type]);
            }
            if (isset($_SESSION['flash'][$type])) {
                unset($_SESSION['flash'][$type]);
            }

            if (is_string($message) && $message !== ''):
        ?>
            <div class="alert <?= e($class) ?>" role="status">
                <span><?= e($message) ?></span>
                <button type="button" class="alert-close alert-dismiss" data-dismiss aria-label="Tutup notifikasi">&times;</button>
            </div>
        <?php
            endif;
        endforeach;
        ?>
        <?= $content ?>
    </main>
    <footer class="site-footer">
        <p>CompHub — Akses mudah ke lomba dan kompetisi mahasiswa.</p>
    </footer>
</body>
</html>