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
    <style>
        .floating-report-dock {
            position: fixed;
            right: 1.5rem;
            bottom: 1.5rem;
            z-index: 950;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.75rem;
        }
        .floating-report-trigger {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.72rem 1.05rem;
            border-radius: 14px;
            border: 1px solid rgba(248, 113, 113, 0.55);
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.9rem;
            letter-spacing: 0.01em;
            cursor: pointer;
            box-shadow: 0 12px 28px rgba(220, 38, 38, 0.38), 0 2px 8px rgba(0, 0, 0, 0.45);
            transition: transform 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
        }
        .floating-report-trigger:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            box-shadow: 0 16px 32px rgba(239, 68, 68, 0.46), 0 4px 12px rgba(0, 0, 0, 0.5);
        }
        .floating-report-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 7px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.45);
            font-weight: 800;
            font-size: 0.88rem;
            line-height: 1;
        }
        .floating-report-card {
            width: min(350px, calc(100vw - 2rem));
            padding: 1.25rem;
            border-radius: 16px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: rgba(11, 17, 32, 0.96);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            box-shadow: 0 22px 48px rgba(0, 0, 0, 0.65);
            color: #f8fafc;
            display: none;
        }
        .floating-report-card.is-open {
            display: block;
            animation: reportCardSlideUp 0.18s ease-out;
        }
        @keyframes reportCardSlideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .floating-report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.7rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        }
        .floating-report-header h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #f8fafc;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .floating-report-header h3 span {
            color: #f87171;
        }
        .floating-report-actions-top {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }
        .floating-report-reset {
            background: none;
            border: none;
            padding: 0;
            color: #38bdf8;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
        }
        .floating-report-reset:hover {
            text-decoration: underline;
        }
        .floating-report-close {
            background: rgba(148, 163, 184, 0.14);
            border: 1px solid rgba(148, 163, 184, 0.25);
            color: #cbd5e1;
            width: 1.65rem;
            height: 1.65rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            line-height: 1;
        }
        .floating-report-field {
            margin-bottom: 0.95rem;
        }
        .floating-report-field label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 0.4rem;
        }
        .floating-report-select,
        .floating-report-textarea {
            width: 100%;
            border-radius: 10px;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: #0f172a;
            color: #f8fafc;
            padding: 0.62rem 0.78rem;
            font-size: 0.88rem;
            font-family: inherit;
        }
        .floating-report-select:focus,
        .floating-report-textarea:focus {
            outline: none;
            border-color: #f87171;
            box-shadow: 0 0 0 2px rgba(248, 113, 113, 0.22);
        }
        .floating-report-textarea {
            resize: vertical;
            min-height: 92px;
        }
        .floating-report-submit {
            width: 100%;
            padding: 0.68rem 1rem;
            border-radius: 10px;
            border: 1px solid rgba(248, 113, 113, 0.5);
            background: #dc2626;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .floating-report-submit:hover {
            background: #b91c1c;
        }
    </style>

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

    <script>
        (function () {
            const dock = document.getElementById('floating-report-dock');
            const trigger = document.getElementById('floating-report-trigger');
            const card = document.getElementById('floating-report-card');
            const closeBtn = document.getElementById('floating-report-close');
            const resetBtn = document.getElementById('floating-report-reset');
            const form = document.getElementById('floating-report-form');
            const reasonSelect = document.getElementById('report-reason');
            const descInput = document.getElementById('report-description');
            const descLabel = document.getElementById('report-description-label');

            if (!dock || !trigger || !card || !form || !reasonSelect || !descInput) return;

            function syncComplaintField() {
                const isOther = reasonSelect.value === 'other';
                descInput.required = isOther;
                descInput.minLength = isOther ? 10 : 0;
                if (descLabel) {
                    descLabel.textContent = isOther
                        ? 'Keluhan Kegiatan *'
                        : 'Detail Keluhan Tambahan (Opsional)';
                }
                descInput.placeholder = isOther
                    ? 'Ketikkan keluhan Anda mengenai kegiatan ini (minimal 10 karakter)...'
                    : 'Tambahkan keterangan pendukung jika diperlukan...';
            }

            function toggleCard(forceOpen) {
                const nextState = typeof forceOpen === 'boolean' ? forceOpen : !card.classList.contains('is-open');
                card.classList.toggle('is-open', nextState);
                trigger.setAttribute('aria-expanded', nextState ? 'true' : 'false');
                if (nextState) {
                    syncComplaintField();
                    setTimeout(() => descInput.focus(), 60);
                }
            }

            trigger.addEventListener('click', () => toggleCard());
            closeBtn?.addEventListener('click', () => toggleCard(false));
            resetBtn?.addEventListener('click', () => {
                form.reset();
                reasonSelect.value = 'other';
                syncComplaintField();
                descInput.focus();
            });
            reasonSelect.addEventListener('change', syncComplaintField);

            document.addEventListener('click', (e) => {
                if (card.classList.contains('is-open') && !dock.contains(e.target)) {
                    toggleCard(false);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && card.classList.contains('is-open')) {
                    toggleCard(false);
                }
            });

            if (window.location.hash === '#form-laporan') {
                toggleCard(true);
            } else {
                syncComplaintField();
            }
        })();
    </script>
<?php endif; ?>