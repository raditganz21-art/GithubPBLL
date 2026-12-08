<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\BrevoMailer;

final class BookmarkReminderService
{
    /** @var array<int, string> */
    private const MILESTONES = [
        7 => 'H-7',
        5 => 'H-5',
        3 => 'H-3',
        1 => 'H-1',
    ];

    public function __construct(
        private readonly Database $database,
    ) {
    }

    /**
     * Memproses pengingat email otomatis H-7, H-5, H-3, H-1 untuk kegiatan tersimpan (User saja).
     *
     * @return list<array<string, mixed>> Daftar item notifikasi pengingat untuk tampilan web user
     */
    public function processForUser(?int $onlyUserId = null): array
    {
        $tz = new \DateTimeZone('Asia/Jakarta');
        $today = new \DateTimeImmutable('today', $tz);

        $sql = "SELECT b.user_id, b.event_id, b.created_at AS bookmarked_at,
                       u.name AS user_name, u.email AS user_email,
                       e.title, e.slug, e.event_type, e.mode, e.registration_deadline, e.event_start_at,
                       c.name AS category_name, pp.organization_name
                FROM bookmarks b
                INNER JOIN users u ON u.id = b.user_id
                INNER JOIN events e ON e.id = b.event_id
                LEFT JOIN categories c ON c.id = e.category_id
                LEFT JOIN provider_profiles pp ON pp.id = e.provider_profile_id
                WHERE u.role = 'user'
                  AND u.account_status = 'active'
                  AND e.status = 'approved'
                  AND e.archived_at IS NULL";

        $params = [];
        if ($onlyUserId !== null && $onlyUserId > 0) {
            $sql .= ' AND b.user_id = :uid';
            $params['uid'] = $onlyUserId;
        }
        $sql .= ' ORDER BY e.registration_deadline ASC';

        $rows = $this->database->select($sql, $params);
        $brevo = new BrevoMailer();
        $inAppItems = [];

        foreach ($rows as $row) {
            $deadlineRaw = (string) ($row['registration_deadline'] ?? '');
            if ($deadlineRaw === '') {
                continue;
            }

            try {
                $deadline = (new \DateTimeImmutable($deadlineRaw, $tz))->setTimezone($tz);
            } catch (\Throwable) {
                continue;
            }

            $deadlineDay = $deadline->setTime(0, 0, 0);
            $diffDays = (int) $today->diff($deadlineDay)->format('%r%a');

            // Tampilkan di notifikasi in-app jika tenggat 0..7 hari lagi
            if ($diffDays >= 0 && $diffDays <= 7) {
                $badge = $diffDays === 0 ? 'Hari Ini Ditutup' : 'H-' . $diffDays;
                $row['days_left'] = $diffDays;
                $row['reminder_badge'] = $badge;
                $inAppItems[] = $row;
            }

            // Kirim email otomatis Brevo tepat pada H-7, H-5, H-3, dan H-1
            if (! isset(self::MILESTONES[$diffDays])) {
                continue;
            }

            $reminderType = self::MILESTONES[$diffDays];
            $targetDate = $deadlineDay->format('Y-m-d');
            $userId = (int) $row['user_id'];
            $eventId = (int) $row['event_id'];
            $recipientEmail = (string) $row['user_email'];

            $alreadyLogged = $this->database->selectOne(
                "SELECT id FROM bookmark_reminder_logs
                 WHERE user_id = :uid
                   AND event_id = :eid
                   AND reminder_type = :rtype
                   AND target_deadline_date = :tdate
                   AND status = 'sent'
                 LIMIT 1",
                [
                    'uid' => $userId,
                    'eid' => $eventId,
                    'rtype' => $reminderType,
                    'tdate' => $targetDate,
                ],
            );

            if ($alreadyLogged !== null) {
                continue;
            }

            $eventUrl = url('/kegiatan/' . $row['slug']);
            $deadlineFormatted = $deadline->format('d M Y, H:i') . ' WIB';
            $safeUser = htmlspecialchars((string) $row['user_name'], ENT_QUOTES, 'UTF-8');
            $safeTitle = htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8');

            $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;color:#0f172a;">
    <span style="display:inline-block;padding:4px 10px;border-radius:999px;background:#dbeafe;color:#1d4ed8;font-size:12px;font-weight:700;">Pengingat Tenggat {$reminderType}</span>
    <h2 style="margin:12px 0 8px;color:#0f172a;">Pendaftaran {$safeTitle} Segera Ditutup</h2>
    <p style="margin:0 0 14px;font-size:14px;color:#475569;">Halo <strong>{$safeUser}</strong>,</p>
    <p style="margin:0 0 14px;font-size:14px;">Kegiatan yang Anda simpan di CompHub akan menutup pendaftaran dalam <strong>{$diffDays} hari lagi ({$reminderType})</strong>:</p>
    <div style="padding:14px;background:#f8fafc;border-left:4px solid #2563eb;border-radius:6px;margin-bottom:18px;font-size:14px;">
        <div><strong>Kegiatan:</strong> {$safeTitle}</div>
        <div><strong>Batas Pendaftaran:</strong> {$deadlineFormatted}</div>
    </div>
    <a href="{$eventUrl}" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Lihat Detail Kegiatan</a>
</div>
HTML;

            $sendResult = $brevo->sendTransactional(
                $recipientEmail,
                (string) $row['user_name'],
                "[Pengingat {$reminderType}] Pendaftaran {$row['title']} Segera Ditutup",
                $html,
            );

            try {
                $this->database->execute(
                    "INSERT INTO bookmark_reminder_logs
                        (user_id, event_id, reminder_type, target_deadline_date, recipient_email, status, brevo_message_id, http_status_code, error_message, sent_at)
                     VALUES
                        (:uid, :eid, :rtype, :tdate, :email, :status, :mid, :code, :err, now())
                     ON CONFLICT (user_id, event_id, reminder_type, target_deadline_date)
                     DO UPDATE SET
                        status = EXCLUDED.status,
                        brevo_message_id = EXCLUDED.brevo_message_id,
                        http_status_code = EXCLUDED.http_status_code,
                        error_message = EXCLUDED.error_message,
                        sent_at = now()",
                    [
                        'uid' => $userId,
                        'eid' => $eventId,
                        'rtype' => $reminderType,
                        'tdate' => $targetDate,
                        'email' => $recipientEmail,
                        'status' => $sendResult['success'] ? 'sent' : 'failed',
                        'mid' => $sendResult['message_id'],
                        'code' => $sendResult['http_code'],
                        'err' => $sendResult['error'],
                    ],
                );
            } catch (\Throwable) {
                // Tetap lanjutkan iterasi berikutnya
            }
        }

        return $inAppItems;
    }
}