<?php
/** @var array<string, mixed> $event */
use App\Enums\EventType;
use App\Support\DateHelper;

$dates ??= new DateHelper();
$start = !empty($event['event_start_at']) ? new DateTimeImmutable((string) $event['event_start_at']) : null;
$end = !empty($event['event_end_at']) ? new DateTimeImmutable((string) $event['event_end_at']) : null;

$organizer = (string) (($event['organizer_name'] ?? '') ?: ($event['organization_name'] ?? 'Penyelenggara Terverifikasi'));
$detailPath = '/kegiatan/' . ($event['slug'] ?? $event['id']);
$isUser = auth_user() !== null;
$detailUrl = $isUser ? url($detailPath) : url('/masuk?next=' . rawurlencode($detailPath));

$type = EventType::tryFrom((string) ($event['event_type'] ?? ''));
$typeLabel = $type?->label() ?? ucfirst((string) ($event['event_type'] ?? 'Kegiatan'));
$categoryLabel = (string) (($event['category_name'] ?? '') ?: ($event['topic'] ?? 'Umum/Lainnya'));

$description = trim((string) preg_replace('/\s+/', ' ', (string) ($event['description'] ?? '')));
$excerpt = mb_substr($description, 0, 110) . (mb_strlen($description) > 110 ? '…' : '');
$savedState = ($isSaved ?? false) || in_array((int) ($event['id'] ?? 0), $savedIds ?? [], true);
?>
<article class="glass-card event-card" tabindex="0" data-event-id="<?= (int) ($event['id'] ?? 0) ?>">
    <a class="event-poster-link" href="<?= e($detailUrl) ?>" aria-label="Lihat detail <?= e((string) ($event['title'] ?? 'kegiatan')) ?>">
        <?php require __DIR__ . '/poster.php'; ?>
    </a>

    <div class="card-body event-card-body">
        <div class="event-card-head">
            <span class="badge-glass event-type"><?= e($typeLabel) ?></span>
            <span class="badge-glass badge-topic event-category"><?= e($categoryLabel) ?></span>
        </div>

        <h3 class="card-title">
            <a href="<?= e($detailUrl) ?>"><?= e((string) ($event['title'] ?? 'Tanpa Judul')) ?></a>
        </h3>

        <p class="card-meta event-organizer"><?= e($organizer) ?></p>

        <?php if ($start !== null && $end !== null): ?>
            <p class="event-meta"><?= e($dates->range($start, $end)) ?></p>
        <?php endif; ?>

        <p class="deadline-tag event-deadline"><?php require __DIR__ . '/deadline.php'; ?></p>

        <?php if ($excerpt !== ''): ?>
            <p class="event-excerpt"><?= e($excerpt) ?></p>
        <?php endif; ?>

        <div class="card-footer event-card-actions">
            <a class="btn btn-primary button button-small" href="<?= e($detailUrl) ?>">
                <?= $isUser ? 'Lihat detail' : 'Masuk untuk detail' ?>
            </a>

            <?php if ($isUser): ?>
                <form class="bookmark-form" method="post" action="<?= e(url('/kegiatan/' . $event['id'] . '/bookmark')) ?>">
                    <?= csrf_field() ?>
                    <?php if ($savedState): ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="bookmark-button is-saved" aria-label="Hapus dari simpanan" title="Hapus dari simpanan">★</button>
                    <?php else: ?>
                        <button type="submit" class="bookmark-button" aria-label="Simpan kegiatan" title="Simpan kegiatan">☆</button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <a class="bookmark-button" href="<?= e(url('/masuk?next=' . rawurlencode($detailPath))) ?>" aria-label="Masuk untuk menyimpan kegiatan" title="Masuk untuk menyimpan kegiatan">☆</a>
            <?php endif; ?>

            <?php if (empty($hideReportButton)): ?>
                <?php if ($isUser): ?>
                    <a class="card-report-button" href="<?= e($detailUrl) ?>#form-laporan" title="Laporkan kegiatan ini">Laporkan</a>
                <?php else: ?>
                    <a class="card-report-button" href="<?= e(url('/masuk?next=' . rawurlencode($detailPath))) ?>" title="Masuk untuk melaporkan kegiatan">Laporkan</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>