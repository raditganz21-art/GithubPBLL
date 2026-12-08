<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;

final class EventAnalyticsService
{
    private const DEDUP_WINDOW_SECONDS = 1800; // 30 menit per sesi per event_id

    public function __construct(private Database $database)
    {
    }

    /**
     * Mencatat pembukaan halaman detail kegiatan (Total Page Views + Unique Visitors harian).
     */
    public function recordEventDetailView(
        int $eventId,
        ?int $userId,
        string $ipAddress,
        string $userAgent
    ): void {
        if ($eventId <= 0) {
            return;
        }

        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }

        $sessionKey = 'viewed_event_' . $eventId;
        $lastViewedAt = (int) ($_SESSION[$sessionKey] ?? 0);
        $nowTs = time();

        if ($lastViewedAt > 0 && ($nowTs - $lastViewedAt) < self::DEDUP_WINDOW_SECONDS) {
            return;
        }

        $tz = new \DateTimeZone('Asia/Jakarta');
        $now = new \DateTimeImmutable('now', $tz);
        $salt = (string) Env::get('APP_KEY', 'comphub-analytics-salt');
        $identity = $userId !== null && $userId > 0
            ? 'user:' . $userId
            : 'anon:' . $ipAddress . '|' . $userAgent;
        $visitorHash = hash('sha256', $salt . '|' . $identity . '|' . $now->format('Y-m-d'));

        try {
            $this->database->execute(
                'INSERT INTO event_views (event_id, user_id, visitor_hash, view_date, viewed_at)
                 VALUES (:event_id, :user_id, :visitor_hash, :view_date, :viewed_at)',
                [
                    'event_id' => $eventId,
                    'user_id' => $userId,
                    'visitor_hash' => $visitorHash,
                    'view_date' => $now->format('Y-m-d'),
                    'viewed_at' => $now->format('Y-m-d H:i:sP'),
                ],
            );
        } catch (\Throwable) {
            // Tetap perbarui view_count pada events meski tabel event_views belum dibuat
        }

        $this->database->execute(
            'UPDATE events SET view_count = view_count + 1 WHERE id = :id',
            ['id' => $eventId],
        );

        if (PHP_SAPI !== 'cli') {
            $_SESSION[$sessionKey] = $nowTs;
        }
    }

    /**
     * @return array<string, int>
     */
    public function getAdminOverviewStats(): array
    {
        $row = $this->database->selectOne(
            "SELECT
                (SELECT COUNT(*) FROM users WHERE role = 'user') AS total_users,
                (SELECT COUNT(*) FROM events) AS total_events,
                (SELECT COUNT(*) FROM events WHERE status = 'approved' AND archived_at IS NULL) AS active_events,
                (SELECT COUNT(*) FROM events WHERE status IN ('pending', 'changes_requested')) AS pending_events,
                (SELECT COUNT(*) FROM provider_profiles) AS total_providers,
                (SELECT COUNT(*) FROM provider_profiles WHERE verification_status = 'pending') AS pending_providers,
                (SELECT COUNT(*) FROM bookmarks) AS total_bookmarks,
                COALESCE((SELECT SUM(view_count) FROM events), 0) AS total_page_views"
        );

        $uniqueClicks = 0;
        try {
            $uniqRow = $this->database->selectOne(
                "SELECT COUNT(DISTINCT (event_id::text || ':' || visitor_hash)) AS total_unique_clicks FROM event_views"
            );
            $uniqueClicks = (int) ($uniqRow['total_unique_clicks'] ?? 0);
        } catch (\Throwable) {
            $uniqueClicks = (int) ($row['total_page_views'] ?? 0);
        }

        return [
            'total_users' => (int) ($row['total_users'] ?? 0),
            'total_events' => (int) ($row['total_events'] ?? 0),
            'active_events' => (int) ($row['active_events'] ?? 0),
            'pending_events' => (int) ($row['pending_events'] ?? 0),
            'total_providers' => (int) ($row['total_providers'] ?? 0),
            'pending_providers' => (int) ($row['pending_providers'] ?? 0),
            'total_bookmarks' => (int) ($row['total_bookmarks'] ?? 0),
            'total_page_views' => (int) ($row['total_page_views'] ?? 0),
            'total_unique_clicks' => $uniqueClicks,
        ];
    }

    /**
     * Mengembalikan daftar kegiatan beserta jumlah klik (total_views, unique_visitors) dan jumlah simpan (total_bookmarks).
     *
     * @return list<array<string, mixed>>
     */
    public function getEventVisitRanking(int $limit = 50): array
    {
        $safeLimit = max(1, min(200, $limit));

        try {
            return $this->database->select(
                "SELECT
                    e.id,
                    e.title,
                    e.slug,
                    e.event_type,
                    e.status,
                    e.event_start_at,
                    e.registration_deadline,
                    COALESCE(NULLIF(e.organizer_name, ''), p.organization_name, 'Admin CompHub') AS organizer_name,
                    GREATEST(COALESCE(v.total_views, 0), COALESCE(e.view_count, 0)) AS total_views,
                    COALESCE(v.unique_visitors, 0) AS unique_visitors,
                    COALESCE(bm.total_bookmarks, COALESCE(e.bookmark_count, 0)) AS total_bookmarks
                 FROM events e
                 LEFT JOIN provider_profiles p ON p.id = e.provider_profile_id
                 LEFT JOIN (
                     SELECT event_id, COUNT(*) AS total_views, COUNT(DISTINCT visitor_hash) AS unique_visitors
                     FROM event_views
                     GROUP BY event_id
                 ) v ON v.event_id = e.id
                 LEFT JOIN (
                     SELECT event_id, COUNT(*) AS total_bookmarks
                     FROM bookmarks
                     GROUP BY event_id
                 ) bm ON bm.event_id = e.id
                 ORDER BY total_views DESC, total_bookmarks DESC, e.created_at DESC
                 LIMIT " . $safeLimit
            );
        } catch (\Throwable) {
            return $this->database->select(
                "SELECT
                    e.id,
                    e.title,
                    e.slug,
                    e.event_type,
                    e.status,
                    e.event_start_at,
                    e.registration_deadline,
                    COALESCE(NULLIF(e.organizer_name, ''), p.organization_name, 'Admin CompHub') AS organizer_name,
                    COALESCE(e.view_count, 0) AS total_views,
                    0 AS unique_visitors,
                    COALESCE(bm.total_bookmarks, COALESCE(e.bookmark_count, 0)) AS total_bookmarks
                 FROM events e
                 LEFT JOIN provider_profiles p ON p.id = e.provider_profile_id
                 LEFT JOIN (
                     SELECT event_id, COUNT(*) AS total_bookmarks
                     FROM bookmarks
                     GROUP BY event_id
                 ) bm ON bm.event_id = e.id
                 ORDER BY total_views DESC, total_bookmarks DESC, e.created_at DESC
                 LIMIT " . $safeLimit
            );
        }
    }
}