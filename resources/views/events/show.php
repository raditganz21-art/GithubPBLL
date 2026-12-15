<?php
/** @var array<string, mixed> $event */
/** @var bool $isBookmarked */
/** @var string $registrationUrl */
/** @var string $sourceUrl */
/** @var string $sourceDomain */
use App\Enums\EventType;
use App\Support\DateHelper;

$dates = new DateHelper();
$type = EventType::tryFrom((string) ($event['event_type'] ?? ''));
$start = new DateTimeImmutable((string) $event['event_start_at']);
$end = new DateTimeImmutable((string) $event['event_end_at']);
$organizer = (string) ($event['organizer_name'] ?: $event['organization_name']);
$currentUser = auth_user();
$isRegularUser = is_array($currentUser) && ($currentUser['role'] ?? '') === 'user';
$isApprovedEvent = ($event['status'] ?? '') === 'approved';
?>
<article class="event-detail">
    <nav class="breadcrumb" aria-label="Remah roti">
        <a href="<?= e(url('/kegiatan')) ?>">Kegiatan</a>
        <span aria-hidden="true">/</span>
        <span><?= e($event['title']) ?></span>
    </nav>

    <div class="detail-head">
        <?php require dirname(__DIR__) . '/partials/event-status.php'; ?>
        <span class="event-type"><?= e($type?->label() ?? 'Kegiatan') ?></span>
        <span class="event-category"><?= e($event['category_name']) ?></span>
    </div>
    <?php require dirname(__DIR__) . '/partials/poster.php'; ?>
    <h1><?= e($event['title']) ?></h1>
    <p class="event-organizer"><?= e($organizer) ?> &middot; <?= e($event['campus_name']) ?></p>

    <dl class="detail-facts">
        <div><dt>Tenggat pendaftaran</dt><dd><?php require dirname(__DIR__) . '/partials/deadline.php'; ?></dd></div>
        <div><dt>Hitung mundur</dt><dd><span data-countdown="<?= e((new DateTimeImmutable((string) $event['registration_deadline']))->format(DATE_ATOM)) ?>">—</span></dd></div>
        <div><dt>Mode</dt><dd><?= e(ucfirst((string) $event['mode'])) ?></dd></div>
        <?php if (! empty($event['location_text'])): ?>
            <div><dt>Lokasi</dt><dd><?= e($event['location_text']) ?></dd></div>
        <?php endif; ?>
        <?php if (! empty($event['platform_url'])): ?>
            <div><dt>Platform</dt><dd><a href="<?= e($event['platform_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($event['platform_url']) ?></a></dd></div>
        <?php endif; ?>
        <div><dt>Topik</dt><dd><?= e($event['category_name']) ?></dd></div>
    </dl>

    <section class="detail-section">
        <h2>Deskripsi</h2>
        <p><?= nl2br(e($event['description'])) ?></p>
    </section>

    <?php if (! empty($event['requirements'])): ?>
        <section class="detail-section">
            <h2>Syarat</h2>
            <p><?= nl2br(e($event['requirements'])) ?></p>
        </section>
    <?php endif; ?>

    <section class="detail-section source-note">
        <h2>Catatan sumber</h2>
        <?php if ($sourceDomain !== ''): ?>
            <p>Sumber: <strong><?= e($sourceDomain) ?></strong></p>
        <?php endif; ?>
        <?php if (! empty($event['source_checked_at'])): ?>
            <p>Diperiksa <?= e($dates->date(new DateTimeImmutable((string) $event['source_checked_at']))) ?></p>
        <?php endif; ?>
        <?php if (! empty($event['source_note'])): ?>
            <p><?= e($event['source_note']) ?></p>
        <?php endif; ?>
    </section>

    <section class="cta-panel">
        <h2>Lanjutkan pendaftaran</h2>
        <p>Tautan resmi membuka situs di luar CompHub.</p>
        <a class="button" href="<?= e($registrationUrl) ?>" target="_blank" rel="noopener noreferrer">Lanjut ke pendaftaran</a>
        <?php if ($isRegularUser): ?>
            <a class="card-report-button" href="#form-laporan">Laporkan kegiatan</a>
        <?php elseif (! is_array($currentUser)): ?>
            <a class="card-report-button" href="<?= e(url('/masuk?next=' . rawurlencode('/kegiatan/' . ($event['slug'] ?? $event['id'])))) ?>">Laporkan kegiatan</a>
        <?php endif; ?>
        <?php if ($isBookmarked): ?>
            <p class="saved-note">Kegiatan ini tersimpan.</p>
            <form method="post" action="<?= e(url('/kegiatan/' . $event['id'] . '/bookmark')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="button button-secondary">Hapus dari tersimpan</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('/kegiatan/' . $event['id'] . '/bookmark')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="button button-secondary">Simpan kegiatan</button>
            </form>
        <?php endif; ?>
    </section>
</article>

<?php if ($isRegularUser && $isApprovedEvent): ?>
<link rel="stylesheet" href="<?= e(asset('/assets/css/report-dock.css')) ?>">

    <div class="floating-report-dock" id="floating-report-dock">
        <div class="floating-report-card" id="floating-report-card" role="dialog" aria-labelledby="floating-report-title">
            <div class="floating-report-header">
                <h3 id="floating-report-title"><span>!</span> Laporkan Kegiatan</h3>
                <div class="floating-report-actions-top">
                    <button type="button" class="floating-report-reset" id="floating-report-reset">Reset</button>
                    <button type="button" class="floating-report-close" id="floating-report-close" aria-label="Tutup panel laporan">&times;</button>
                </div>
            </div>

            <form id="floating-report-form" method="post" action="<?= e(url('/kegiatan/' . $event['id'] . '/report')) ?>">
                <?= csrf_field() ?>

                <div class="floating-report-field">
                    <label for="report-reason">Alasan Laporan</label>
                    <select id="report-reason" name="reason_code" class="floating-report-select" required>
                        <option value="other" selected>Lainnya (Tulis keluhan)</option>
                        <option value="misleading_info">Informasi menyesatkan</option>
                        <option value="broken_link">Tautan rusak</option>
                        <option value="spam">Spam</option>
                        <option value="scam">Penipuan</option>
                        <option value="duplicate">Duplikat</option>
                    </select>
                </div>

                <div class="floating-report-field" id="report-complaint-wrap">
                    <label for="report-description" id="report-description-label">Keluhan Kegiatan *</label>
                    <textarea
                        id="report-description"
                        name="description"
                        class="floating-report-textarea"
                        placeholder="Ketikkan keluhan Anda mengenai kegiatan ini..."
                        required
                        minlength="10"
                        maxlength="5000"
                    ></textarea>
                </div>

                <button type="submit" class="floating-report-submit">Kirim Laporan</button>
            </form>
        </div>

        <button
            type="button"
            class="floating-report-trigger"
            id="floating-report-trigger"
            aria-expanded="false"
            aria-controls="floating-report-card"
            title="Laporkan kegiatan ini"
        >
            <span class="floating-report-badge" aria-hidden="true">!</span>
            <span>Report</span>
        </button>
    </div>

<script src="<?= e(asset('/assets/js/report-dock.js')) ?>" defer></script>
<?php endif; ?>