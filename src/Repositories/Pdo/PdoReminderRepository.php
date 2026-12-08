<?php

declare(strict_types=1);

namespace App\Repositories\Pdo;

final class PdoReminderRepository extends PdoRepository
{
    /**
     * Mengambil daftar bookmark aktif untuk kegiatan yang sudah disetujui (approved),
     * tidak diarsipkan, dan batas pendaftarannya belum lewat pada zona waktu Asia/Jakarta.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveBookmarkedDeadlines(string $todayJakarta): array
    {
        $sql = "
            SELECT
                b.user_id,
                b.event_id,
                u.name AS user_name,
                u.email AS user_email,
                e.slug AS event_slug,
                e.title AS event_title,
                e.event_type,
                c.name AS topic,
                e.registration_deadline,
                e.registration_url,
                COALESCE(NULLIF(e.organizer_name, ''), p.organization_name, 'Penyelenggara CompHub') AS organizer_name
            FROM bookmarks b
            INNER JOIN users u ON u.id = b.user_id AND u.status = 'active'
            INNER JOIN events e ON e.id = b.event_id
            INNER JOIN categories c ON c.id = e.category_id
            INNER JOIN provider_profiles p ON p.id = e.provider_profile_id
            WHERE e.status = 'approved'
              AND e.archived_at IS NULL
              AND p.verification_status = 'verified'
              AND e.registration_deadline IS NOT NULL
              AND (e.registration_deadline AT TIME ZONE 'Asia/Jakarta')::date >= :today
        ";

        return $this->database->select($sql, [
            'today' => $todayJakarta,
        ]);
    }

    public function hasAlreadySent(
        int $userId,
        int $eventId,
        string $reminderType,
        string $targetDeadlineDate
    ): bool {
        $sql = "
            SELECT 1 AS found
            FROM bookmark_reminder_logs
            WHERE user_id = :user_id
              AND event_id = :event_id
              AND reminder_type = :reminder_type
              AND target_deadline_date = :target_deadline_date
              AND status = 'sent'
            LIMIT 1
        ";

        $row = $this->database->selectOne($sql, [
            'user_id' => $userId,
            'event_id' => $eventId,
            'reminder_type' => $reminderType,
            'target_deadline_date' => $targetDeadlineDate,
        ]);

        return $row !== null;
    }

    public function recordLog(
        int $userId,
        int $eventId,
        string $reminderType,
        string $targetDeadlineDate,
        string $recipientEmail,
        string $status,
        ?string $brevoMessageId,
        ?int $httpStatusCode,
        ?string $errorMessage,
        string $sentAtJakarta
    ): void {
        $sql = "
            INSERT INTO bookmark_reminder_logs (
                user_id,
                event_id,
                reminder_type,
                target_deadline_date,
                recipient_email,
                status,
                brevo_message_id,
                http_status_code,
                error_message,
                sent_at
            ) VALUES (
                :user_id,
                :event_id,
                :reminder_type,
                :target_deadline_date,
                :recipient_email,
                :status,
                :brevo_message_id,
                :http_status_code,
                :error_message,
                :sent_at
            )
            ON CONFLICT (user_id, event_id, reminder_type, target_deadline_date)
            DO UPDATE SET
                status = EXCLUDED.status,
                brevo_message_id = EXCLUDED.brevo_message_id,
                http_status_code = EXCLUDED.http_status_code,
                error_message = EXCLUDED.error_message,
                sent_at = EXCLUDED.sent_at
        ";

        $this->database->execute($sql, [
            'user_id' => $userId,
            'event_id' => $eventId,
            'reminder_type' => $reminderType,
            'target_deadline_date' => $targetDeadlineDate,
            'recipient_email' => $recipientEmail,
            'status' => $status,
            'brevo_message_id' => $brevoMessageId,
            'http_status_code' => $httpStatusCode,
            'error_message' => $errorMessage,
            'sent_at' => $sentAtJakarta,
        ]);
    }
}