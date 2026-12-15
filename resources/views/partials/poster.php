<?php
/** @var array<string, mixed> $event */
use App\Enums\EventType;

$type = EventType::tryFrom((string) ($event['event_type'] ?? ''));
$label = $type?->label() ?? 'Kegiatan';
$poster = trim((string) ($event['poster_path'] ?? ''));

// Poster statis untuk lomba tertentu (dipakai jika belum ada poster yang diunggah).
$staticPosters = [
    'open-recruitment-tangan-terbuka-2027' => 'assets/img/posters/open-recruitment-tangan-terbuka-2027.png',
    'kti-kebijakan-publik-2026-2027' => 'assets/img/posters/kti-kebijakan-publik-2026-2027.png',
    'dnroboco-summo-bot-2027' => 'assets/img/posters/dnroboco-2027.png',
    'dnroboco-soccer-bot-2027' => 'assets/img/posters/dnroboco-2027.png',
    'itc-ti-2027-ui-ux-design' => 'assets/img/posters/ui-ux-itc-ti-2027.png',
    'cyber-security-competition-darmajaya-2027' => 'assets/img/posters/cyber-security-darmajaya-2027.png',
    'itc-ti-2027-computer-network' => 'assets/img/posters/computer-network-itc-ti-2027.png',
    'itc-ti-2027-incident-response' => 'assets/img/posters/incident-response-itc-ti-2027.png',
    'cybersecurity-talks-tangenfest-1' => 'assets/img/posters/cybersecurity-talks-tangenfest-1.png',
    'web-development-itc-ti-2027' => 'assets/img/posters/web-development-itc-ti-2027.png',
    'data-science-competition-tangenfest-1' => 'assets/img/posters/data-science-tangenfest-1.png',
];
$staticPoster = $staticPosters[(string) ($event['slug'] ?? '')] ?? null;
?>
<div class="event-poster <?= $poster === '' && $staticPoster === null ? 'event-poster-placeholder' : '' ?>">
    <?php if ($poster !== ''): ?>
        <img src="<?= e(url('/media/poster/' . $event['id'])) ?>" alt="Poster <?= e($event['title'] ?? 'kegiatan') ?>" loading="lazy">
    <?php elseif ($staticPoster !== null): ?>
        <img src="<?= e(url('/' . $staticPoster)) ?>" alt="Poster <?= e($event['title'] ?? 'kegiatan') ?>" loading="lazy">
    <?php else: ?>
        <span class="poster-type"><?= e($label) ?></span>
        <span class="poster-mark">CompHub</span>
    <?php endif; ?>
</div>
