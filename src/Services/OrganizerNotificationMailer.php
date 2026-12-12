<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\BrevoMailer;

final class OrganizerNotificationMailer
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * 1. Notifikasi saat kegiatan berhasil di-upload / diajukan penyelenggara.
     *
     * @param array<string, mixed> $eventData
     * @param array<string, mixed> $profile
     */
    public function sendEventSubmitted(array $eventData, array $profile, string $fallbackEmail = ''): void
    {
        $recipients = $this->resolveRecipients(
            (int) ($profile['id'] ?? 0),
            (string) ($eventData['organizer_email'] ?? $fallbackEmail),
        );
        if ($recipients === []) {
            return;
        }

        $title = (string) ($eventData['title'] ?? 'Kegiatan');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeOrg = htmlspecialchars((string) ($profile['organization_name'] ?? 'Penyelenggara'), ENT_QUOTES, 'UTF-8');
        $dashUrl = url('/organizer/dashboard');

        $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:12px;font-weight:700;">Menunggu Moderasi Admin</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Pengajuan Kegiatan Berhasil Diterima</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeOrg}</strong>,</p>
    <p style="margin:0 0 16px;font-size:14px;">Kegiatan <strong>{$safeTitle}</strong> telah berhasil di-upload ke CompHub dan saat ini sedang dalam antrean peninjauan Administrator sebelum ditayangkan ke publik.</p>
    <a href="{$dashUrl}" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Pantau di Dashboard Penyelenggara</a>
</div>
HTML;

        $this->dispatchToAll($recipients, (string) ($profile['organization_name'] ?? 'Penyelenggara'), "[CompHub] Pengajuan Kegiatan Diterima: {$title}", $html);
    }

    /**
     * 2. Notifikasi saat kegiatan di-ACC (approved), ditolak (rejected), atau diminta revisi (changes_requested).
     */
    public function sendModerationDecision(int $eventId, string $decision, ?string $reason = null): void
    {
        $event = $this->database->selectOne(
            "SELECT e.*, pp.organization_name, pp.official_email, u.email AS user_email, u.name AS user_name
             FROM events e
             LEFT JOIN provider_profiles pp ON pp.id = e.provider_profile_id
             LEFT JOIN users u ON u.id = pp.user_id
             WHERE e.id = :id
             LIMIT 1",
            ['id' => $eventId],
        );

        if ($event === null) {
            return;
        }

        $recipients = $this->resolveRecipients(
            (int) ($event['provider_profile_id'] ?? 0),
            (string) ($event['organizer_email'] ?? ''),
        );
        if ($recipients === []) {
            return;
        }

        $title = (string) ($event['title'] ?? 'Kegiatan');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeOrg = htmlspecialchars((string) ($event['organization_name'] ?? ($event['organizer_name'] ?? 'Penyelenggara')), ENT_QUOTES, 'UTF-8');
        $safeReason = nl2br(htmlspecialchars(trim((string) $reason), ENT_QUOTES, 'UTF-8'));
        $dashUrl = url('/organizer/dashboard');
        $publicUrl = ! empty($event['slug']) ? url('/kegiatan/' . $event['slug']) : $dashUrl;

        if ($decision === 'approved') {
            $subject = "[CompHub] Kegiatan Di-ACC & Tayang: {$title}";
            $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#dcfce7;color:#166534;font-size:12px;font-weight:700;">Di-ACC Admin (Tayang)</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Selamat! Kegiatan Anda Sudah Tayang</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeOrg}</strong>,</p>
    <p style="margin:0 0 16px;font-size:14px;">Pengajuan kegiatan <strong>{$safeTitle}</strong> telah disetujui (di-ACC) oleh Administrator dan sekarang sudah tampil di katalog publik CompHub.</p>
    <a href="{$publicUrl}" style="display:inline-block;padding:10px 18px;background:#16a34a;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Lihat Halaman Kegiatan</a>
</div>
HTML;
        } elseif ($decision === 'rejected') {
            $reasonBlock = $safeReason !== ''
                ? "<div style=\"padding:12px;background:#fef2f2;border-left:4px solid #dc2626;border-radius:6px;margin-bottom:16px;font-size:14px;color:#7f1d1d;\"><strong>Alasan Penolakan:</strong><br>{$safeReason}</div>"
                : '';
            $subject = "[CompHub] Pengajuan Kegiatan Ditolak: {$title}";
            $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#fee2e2;color:#991b1b;font-size:12px;font-weight:700;">Ditolak Admin</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Pengajuan Kegiatan Tidak Disetujui</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeOrg}</strong>,</p>
    <p style="margin:0 0 14px;font-size:14px;">Mohon maaf, pengajuan kegiatan <strong>{$safeTitle}</strong> ditolak oleh Administrator CompHub.</p>
    {$reasonBlock}
    <a href="{$dashUrl}" style="display:inline-block;padding:10px 18px;background:#334155;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Buka Dashboard Penyelenggara</a>
</div>
HTML;
        } else {
            $reasonBlock = $safeReason !== ''
                ? "<div style=\"padding:12px;background:#fffbeb;border-left:4px solid #d97706;border-radius:6px;margin-bottom:16px;font-size:14px;color:#92400e;\"><strong>Catatan Perbaikan Admin:</strong><br>{$safeReason}</div>"
                : '';
            $subject = "[CompHub] Permintaan Revisi Kegiatan: {$title}";
            $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#fef3c7;color:#92400e;font-size:12px;font-weight:700;">Perlu Revisi</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Kegiatan Memerlukan Perbaikan Data</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeOrg}</strong>,</p>
    <p style="margin:0 0 14px;font-size:14px;">Administrator meminta revisi untuk pengajuan kegiatan <strong>{$safeTitle}</strong> sebelum dapat ditayangkan:</p>
    {$reasonBlock}
    <a href="{$dashUrl}" style="display:inline-block;padding:10px 18px;background:#d97706;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Cek Status di Dashboard</a>
</div>
HTML;
        }

        $this->dispatchToAll($recipients, (string) ($event['organization_name'] ?? 'Penyelenggara'), $subject, $html);
    }

    /**
     * 3. Pengecekan otomatis & pengiriman email sekali-saja ketika kegiatan penyelenggara sudah selesai (tenggat/waktu berakhir).
     */
    public function processEndedEvents(?int $onlyProfileId = null): int
    {
        $this->ensureLogTable();

        $tz = new \DateTimeZone('Asia/Jakarta');
        $now = new \DateTimeImmutable('now', $tz);

        $sql = "SELECT e.*, pp.organization_name, pp.official_email, u.email AS user_email
                FROM events e
                LEFT JOIN provider_profiles pp ON pp.id = e.provider_profile_id
                LEFT JOIN users u ON u.id = pp.user_id
                WHERE e.status IN ('approved', 'expired', 'archived')";
        $params = [];

        if ($onlyProfileId !== null && $onlyProfileId > 0) {
            $sql .= ' AND e.provider_profile_id = :pid';
            $params['pid'] = $onlyProfileId;
        }

        $events = $this->database->select($sql, $params);
        $sentEvents = 0;

        foreach ($events as $ev) {
            $eventId = (int) ($ev['id'] ?? 0);
            if ($eventId <= 0) {
                continue;
            }

            $endRaw = (string) ($ev['event_end_at'] ?? ($ev['registration_deadline'] ?? ''));
            if ($endRaw === '') {
                continue;
            }

            try {
                $endTime = (new \DateTimeImmutable($endRaw, $tz))->setTimezone($tz);
            } catch (\Throwable) {
                continue;
            }

            $isEnded = $endTime < $now || in_array((string) ($ev['status'] ?? ''), ['expired', 'archived'], true);
            if (! $isEnded) {
                continue;
            }

            $alreadySent = $this->database->selectOne(
                "SELECT id FROM organizer_event_email_logs WHERE event_id = :eid AND notice_type = 'event_ended' LIMIT 1",
                ['eid' => $eventId],
            );
            if ($alreadySent !== null) {
                continue;
            }

            $recipients = $this->resolveRecipients(
                (int) ($ev['provider_profile_id'] ?? 0),
                (string) ($ev['organizer_email'] ?? ''),
            );
            if ($recipients === []) {
                continue;
            }

            $title = (string) ($ev['title'] ?? 'Kegiatan');
            $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $safeOrg = htmlspecialchars((string) ($ev['organization_name'] ?? 'Penyelenggara'), ENT_QUOTES, 'UTF-8');
            $endFormatted = $endTime->format('d M Y, H:i') . ' WIB';
            $dashUrl = url('/organizer/dashboard');

            $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 12px;border-radius:999px;background:#e2e8f0;color:#334155;font-size:12px;font-weight:700;">Kegiatan Sudah Selesai</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Pelaksanaan Kegiatan Telah Berakhir</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeOrg}</strong>,</p>
    <p style="margin:0 0 16px;font-size:14px;">Kegiatan <strong>{$safeTitle}</strong> telah melewati jadwal/tenggat pelaksanaan (<strong>{$endFormatted}</strong>) dan kini berstatus <strong>Sudah Selesai</strong> di Dashboard Penyelenggara CompHub.</p>
    <a href="{$dashUrl}" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Lihat Ringkasan di Dashboard</a>
</div>
HTML;

            $ok = $this->dispatchToAll($recipients, (string) ($ev['organization_name'] ?? 'Penyelenggara'), "[CompHub] Kegiatan Sudah Selesai: {$title}", $html);
            if ($ok > 0) {
                try {
                    $this->database->execute(
                        "INSERT INTO organizer_event_email_logs (event_id, notice_type, recipient_email, sent_at)
                         VALUES (:eid, 'event_ended', :email, now())
                         ON CONFLICT (event_id, notice_type) DO NOTHING",
                        ['eid' => $eventId, 'email' => $recipients[0]],
                    );
                } catch (\Throwable) {
                }
                $sentEvents++;
            }
        }

        return $sentEvents;
    }

    /**
     * @return list<string>
     */
    private function resolveRecipients(int $profileId, string $extraEmail = ''): array
    {
        $map = [];

        if ($profileId > 0) {
            $row = $this->database->selectOne(
                'SELECT pp.official_email, u.email AS user_email
                 FROM provider_profiles pp
                 LEFT JOIN users u ON u.id = pp.user_id
                 WHERE pp.id = :pid
                 LIMIT 1',
                ['pid' => $profileId],
            );
            if ($row !== null) {
                foreach ([$row['user_email'] ?? '', $row['official_email'] ?? ''] as $addr) {
                    $clean = mb_strtolower(trim((string) $addr), 'UTF-8');
                    if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL) !== false) {
                        $map[$clean] = true;
                    }
                }
            }
        }

        $extraClean = mb_strtolower(trim($extraEmail), 'UTF-8');
        if ($extraClean !== '' && filter_var($extraClean, FILTER_VALIDATE_EMAIL) !== false) {
            $map[$extraClean] = true;
        }

        return array_keys($map);
    }

    /**
     * @param list<string> $recipients
     */
    private function dispatchToAll(array $recipients, string $toName, string $subject, string $html): int
    {
        $brevo = new BrevoMailer();
        $sent = 0;

        foreach ($recipients as $email) {
            try {
                $res = $brevo->sendTransactional($email, $toName, $subject, $html);
                if ($res['success']) {
                    $sent++;
                }
            } catch (\Throwable) {
            }
        }

        return $sent;
    }

    private function ensureLogTable(): void
    {
        try {
            $this->database->execute(
                "CREATE TABLE IF NOT EXISTS organizer_event_email_logs (
                    id BIGSERIAL PRIMARY KEY,
                    event_id BIGINT NOT NULL REFERENCES events(id) ON DELETE CASCADE,
                    notice_type VARCHAR(40) NOT NULL,
                    recipient_email VARCHAR(190) NOT NULL,
                    sent_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                    CONSTRAINT uq_org_event_notice UNIQUE (event_id, notice_type)
                )",
            );
        } catch (\Throwable) {
        }
    }
}
