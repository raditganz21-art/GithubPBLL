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
    'seminar-personal-branding-umsu-2026' => 'assets/img/posters/seminar-personal-branding-umsu-2026.jpg',
    'seminar-iot-esp32-micropython-2027' => 'assets/img/posters/seminar-iot-esp32-micropython-2027.jpg',
    'seminar-nasional-unm-claude-notebooklm-2026' => 'assets/img/posters/seminar-nasional-unm-claude-notebooklm-2026.jpg',
    'seminar-nasional-k3-galaksi-6-2026' => 'assets/img/posters/seminar-nasional-k3-galaksi-6-2026.jpg',
    'seminar-internasional-fkip-umc-2026' => 'assets/img/posters/seminar-internasional-fkip-umc-2026.jpg',
    'seminar-energy-power-pnj-2026' => 'assets/img/posters/seminar-energy-power-pnj-2026.jpg',
    'seminar-nasional-sinergi-2027' => 'assets/img/posters/seminar-nasional-sinergi-2027.jpg',
    'seminar-training-solidworks-2026' => 'assets/img/posters/seminar-training-solidworks-2026.jpg',
    'seminar-nasional-humatika-unriyo-2026' => 'assets/img/posters/seminar-nasional-humatika-unriyo-2026.jpg',
    'seminar-ai-for-industry-101-2026' => 'assets/img/posters/seminar-ai-for-industry-101-2026.jpg',
    'webinar-membaca-selera-pasar-fnb-2026' => 'assets/img/posters/webinar-membaca-selera-pasar-fnb-2026.jpg',
    'webinar-pengelolaan-sampah-kualitas-air-2026' => 'assets/img/posters/webinar-pengelolaan-sampah-kualitas-air-2026.jpg',
    'webinar-teknik-mesin-engineering-the-future-2026' => 'assets/img/posters/webinar-teknik-mesin-engineering-the-future-2026.jpg',
    'webinar-agentic-ai-engineering-moses-2026' => 'assets/img/posters/webinar-agentic-ai-engineering-moses-2026.jpg',
    'webinar-cyber-security-esa-unggul-2026' => 'assets/img/posters/webinar-cyber-security-esa-unggul-2026.jpg',
    'webinar-solidworks-3d-mechanical-design-2026' => 'assets/img/posters/webinar-solidworks-3d-mechanical-design-2026.jpg',
    'webinar-fundamental-drilling-simulation-2027' => 'assets/img/posters/webinar-fundamental-drilling-simulation-2027.jpg',
    'webinar-ai-policy-kursus-2026' => 'assets/img/posters/webinar-ai-policy-kursus-2026.jpg',
    'webinar-cybersecurity-101-ubsi-tegal-2026' => 'assets/img/posters/webinar-cybersecurity-101-ubsi-tegal-2026.jpg',
    'webinar-career-ai-era-utb-2026' => 'assets/img/posters/webinar-career-ai-era-utb-2026.jpg',
    'lomba-poster-nasional-4-2026' => 'assets/img/posters/lomba-poster-nasional-4-2026.jpg',
    'lomba-ipbest-business-plan-2026' => 'assets/img/posters/lomba-ipbest-business-plan-2026.jpg',
    'lomba-civil-nation-expo-2027' => 'assets/img/posters/lomba-civil-nation-expo-2027.jpg',
    'lomba-hexnusa-ctf-2026' => 'assets/img/posters/lomba-hexnusa-ctf-2026.jpg',
    'lomba-sayembara-desain-logo-belitung-timur-2026' => 'assets/img/posters/lomba-sayembara-desain-logo-belitung-timur-2026.jpg',
    'lomba-lkti-bem-unma-2026' => 'assets/img/posters/lomba-lkti-bem-unma-2026.jpg',
    'lomba-poster-k3-stikes-yky-2027' => 'assets/img/posters/lomba-poster-k3-stikes-yky-2027.jpg',
    'lomba-stamp-design-mleb-2026' => 'assets/img/posters/lomba-stamp-design-mleb-2026.jpg',
    'lomba-gala-indonesia-bercerita-2026' => 'assets/img/posters/lomba-gala-indonesia-bercerita-2026.jpg',
    'lomba-olimpiade-sains-kimia-unri-2027' => 'assets/img/posters/lomba-olimpiade-sains-kimia-unri-2027.jpg',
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
