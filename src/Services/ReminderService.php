<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Repositories\Pdo\PdoReminderRepository;
use App\Support\BrevoMailer;
use App\Support\Mailer;

final class ReminderService
{
    private const REMINDER_DAYS = [
        7 => 'H-7',
        5 => 'H-5',
        3 => 'H-3',
        1 => 'H-1',
    ];

    public function __construct(
        private PdoReminderRepository $reminders,
        private Mailer $mailer
    ) {
    }

    /**
     * Memproses seluruh pengingat H-7, H-5, H-3, H-1 secara idempotent pada zona waktu Asia/Jakarta.
     *
     * @return array{checked: int, sent: int, skipped: int, failed: int}
     */
    public function processDueReminders(?\DateTimeImmutable $nowOverride = null): array
    {
        $tz = new \DateTimeZone('Asia/Jakarta');
        $now = $nowOverride ? $nowOverride->setTimezone($tz) : new \DateTimeImmutable('now', $tz);
        $today = $now->setTime(0, 0, 0);
        $todayStr = $today->format('Y-m-d');

        $rows = $this->reminders->getActiveBookmarkedDeadlines($todayStr);
        $stats = [
            'checked' => count($rows),
            'sent' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($rows as $row) {
            $deadlineRaw = (string) ($row['registration_deadline'] ?? '');
            if ($deadlineRaw === '') {
                $stats['skipped']++;
                continue;
            }

            $deadlineDateOnly = (new \DateTimeImmutable($deadlineRaw, $tz))
                ->setTimezone($tz)
                ->setTime(0, 0, 0);

            $diffDays = (int) $today->diff($deadlineDateOnly)->format('%r%a');

            if (!isset(self::REMINDER_DAYS[$diffDays])) {
                $stats['skipped']++;
                continue;
            }

            $reminderType = self::REMINDER_DAYS[$diffDays];
            $targetDeadlineStr = $deadlineDateOnly->format('Y-m-d');
            $userId = (int) $row['user_id'];
            $eventId = (int) $row['event_id'];

            if ($this->reminders->hasAlreadySent($userId, $eventId, $reminderType, $targetDeadlineStr)) {
                $stats['skipped']++;
                continue;
            }

            $subject = sprintf('[CompHub] Pengingat Pendaftaran Kegiatan %s', $reminderType);
            $htmlBody = $this->renderEmailHtml($row, $reminderType, $diffDays, $tz);

            if ($this->mailer instanceof BrevoMailer) {
                $result = $this->mailer->sendTransactional(
                    (string) $row['user_email'],
                    (string) $row['user_name'],
                    $subject,
                    $htmlBody
                );

                $status = $result['success'] ? 'sent' : 'failed';
                $this->reminders->recordLog(
                    $userId,
                    $eventId,
                    $reminderType,
                    $targetDeadlineStr,
                    (string) $row['user_email'],
                    $status,
                    $result['message_id'],
                    $result['http_code'],
                    $result['error'],
                    $now->format('Y-m-d H:i:sP')
                );

                if ($result['success']) {
                    $stats['sent']++;
                } else {
                    $stats['failed']++;
                }
            } else {
                // Fake/LogMailer untuk automated testing tanpa mengirim email sungguhan
                $this->mailer->send((string) $row['user_email'], $subject, $htmlBody);
                $this->reminders->recordLog(
                    $userId,
                    $eventId,
                    $reminderType,
                    $targetDeadlineStr,
                    (string) $row['user_email'],
                    'sent',
                    'fake-test-message-id',
                    201,
                    null,
                    $now->format('Y-m-d H:i:sP')
                );
                $stats['sent']++;
            }
        }

        return $stats;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function renderEmailHtml(
        array $row,
        string $reminderType,
        int $daysRemaining,
        \DateTimeZone $tz
    ): string {
        $appUrl = rtrim((string) Env::get('APP_URL', 'https://comphub.up.railway.app'), '/');
        $slugOrId = (string) (($row['event_slug'] ?? '') !== '' ? $row['event_slug'] : $row['event_id']);
        $detailUrl = $appUrl . '/kegiatan/' . rawurlencode($slugOrId);
        $regUrl = trim((string) ($row['registration_url'] ?? ''));

        $deadlineDt = (new \DateTimeImmutable((string) $row['registration_deadline'], $tz))->setTimezone($tz);
        $deadlineFormatted = $deadlineDt->format('d F Y, H:i');

        $userName = htmlspecialchars((string) $row['user_name'], ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars((string) $row['event_title'], ENT_QUOTES, 'UTF-8');
        $type = htmlspecialchars(ucfirst((string) $row['event_type']), ENT_QUOTES, 'UTF-8');
        $organizer = htmlspecialchars((string) $row['organizer_name'], ENT_QUOTES, 'UTF-8');
        $topic = htmlspecialchars((string) ($row['topic'] ?? 'Umum/Lainnya'), ENT_QUOTES, 'UTF-8');

        $regButton = $regUrl !== ''
            ? '<a href="' . htmlspecialchars($regUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;margin-top:8px;margin-left:8px;padding:12px 20px;background:#1E293B;color:#F5F7FA;text-decoration:none;border-radius:10px;font-weight:600;border:1px solid #334155;">Tautan Pendaftaran Resmi</a>'
            : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:24px;background-color:#080B14;font-family:Arial,Helvetica,sans-serif;color:#F5F7FA;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#101827;border:1px solid #263248;border-radius:16px;overflow:hidden;">
    <tr>
      <td style="padding:24px 28px;background:linear-gradient(135deg,#1D4ED8,#0F172A);border-bottom:1px solid #263248;">
        <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;color:#93C5FD;font-weight:700;">CompHub Reminder &bull; {$reminderType}</div>
        <h1 style="margin:8px 0 0;font-size:20px;color:#FFFFFF;">Pengingat Penutupan Pendaftaran</h1>
      </td>
    </tr>
    <tr>
      <td style="padding:28px;">
        <p style="margin:0 0 16px;font-size:15px;color:#E2E8F0;">Halo <strong>{$userName}</strong>,</p>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#AAB4C5;">
          Kegiatan yang Anda simpan di CompHub akan segera menutup pendaftaran dalam <strong>{$daysRemaining} hari ({$reminderType})</strong>. Berikut detail kegiatannya:
        </p>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="background:#0B1220;border:1px solid #1E293B;border-radius:12px;font-size:14px;margin-bottom:24px;">
          <tr><td style="color:#94A3B8;width:38%;">Judul Kegiatan</td><td style="color:#F8FAFC;font-weight:700;">{$title}</td></tr>
          <tr><td style="color:#94A3B8;">Jenis Kegiatan</td><td style="color:#F8FAFC;">{$type}</td></tr>
          <tr><td style="color:#94A3B8;">Penyelenggara</td><td style="color:#F8FAFC;">{$organizer}</td></tr>
          <tr><td style="color:#94A3B8;">Topik</td><td style="color:#F8FAFC;">{$topic}</td></tr>
          <tr><td style="color:#94A3B8;">Batas Pendaftaran</td><td style="color:#60A5FA;font-weight:700;">{$deadlineFormatted} WIB</td></tr>
          <tr><td style="color:#94A3B8;">Sisa Waktu</td><td style="color:#FBBF24;font-weight:700;">{$daysRemaining} Hari Lagi ({$reminderType})</td></tr>
        </table>
        <div style="text-align:left;">
          <a href="{$detailUrl}" style="display:inline-block;margin-top:8px;padding:12px 22px;background:#2563EB;color:#FFFFFF;text-decoration:none;border-radius:10px;font-weight:700;">Lihat Detail Kegiatan</a>
          {$regButton}
        </div>
      </td>
    </tr>
    <tr>
      <td style="padding:16px 28px;background:#080B14;border-top:1px solid #1E293B;font-size:12px;color:#64748B;">
        Anda menerima email ini karena menyimpan kegiatan ini pada fitur Bookmark CompHub.
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}