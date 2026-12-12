<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizer;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Controllers\Controller;

final class OrganizerDashboardController extends Controller
{
    public function __construct(
        View $view,
        private readonly Database $database,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        try {
            if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
                @session_start();
            }

            $user = null;
            try {
                $user = $this->auth->user() ?? auth_user();
            } catch (\Throwable) {
                $user = null;
            }

            $userId = (int) ($_SESSION['organizer_user_id'] ?? ($user['id'] ?? ($_SESSION['user_id'] ?? 0)));

            if ($userId <= 0) {
                return $this->redirect(url('/organizer/login'));
            }

            $profile = $this->database->selectOne(
                'SELECT * FROM provider_profiles WHERE user_id = :uid LIMIT 1',
                ['uid' => $userId],
            );

            if ($profile === null || ($profile['verification_status'] ?? '') !== 'verified') {
                unset($_SESSION['organizer_user_id'], $_SESSION['organizer_profile_id'], $_SESSION['organizer_name']);
                try {
                    $this->auth->logout();
                } catch (\Throwable) {
                }
                $_SESSION['_flash']['warning'] = 'Akses dashboard hanya tersedia untuk penyelenggara yang telah terverifikasi.';
                return $this->redirect(url('/organizer/login'));
            }

            $_SESSION['organizer_user_id'] = $userId;
            $_SESSION['organizer_profile_id'] = (int) $profile['id'];
            $_SESSION['organizer_name'] = (string) ($profile['organization_name'] ?? 'Penyelenggara');

            $profileId = (int) $profile['id'];
            try { (new \App\Services\OrganizerNotificationMailer($this->database))->processEndedEvents($profileId); } catch (\Throwable) {}
            $rawEvents = $this->fetchOrganizerEvents($profileId, $userId);

            $viewsByEvent = [];
            try {
                $viewRows = $this->database->select(
                    'SELECT event_id, COUNT(id) AS total_views, COUNT(DISTINCT visitor_hash) AS unique_visitors
                     FROM event_views
                     GROUP BY event_id',
                );
                foreach ($viewRows as $vr) {
                    $viewsByEvent[(int) $vr['event_id']] = [
                        'total_views' => (int) ($vr['total_views'] ?? 0),
                        'unique_visitors' => (int) ($vr['unique_visitors'] ?? 0),
                    ];
                }
            } catch (\Throwable) {
            }

            $bookmarksByEvent = [];
            try {
                $bookmarkRows = $this->database->select(
                    'SELECT event_id, COUNT(*) AS total_bookmarks FROM bookmarks GROUP BY event_id',
                );
                foreach ($bookmarkRows as $br) {
                    $bookmarksByEvent[(int) $br['event_id']] = (int) ($br['total_bookmarks'] ?? 0);
                }
            } catch (\Throwable) {
            }

            $tz = new \DateTimeZone('Asia/Jakarta');
            $now = new \DateTimeImmutable('now', $tz);

            $counts = [
                'all' => 0,
                'verified' => 0,
                'ongoing' => 0,
                'closed' => 0,
                'pending' => 0,
                'rejected' => 0,
            ];

            $enrichedEvents = [];
            foreach ($rawEvents as $item) {
                $eventId = (int) ($item['id'] ?? 0);
                $dbStatus = (string) ($item['status'] ?? 'pending');
                $archivedAt = $item['archived_at'] ?? null;
                $deadlineRaw = (string) ($item['registration_deadline'] ?? '');

                $deadline = null;
                if ($deadlineRaw !== '') {
                    try {
                        $deadline = (new \DateTimeImmutable($deadlineRaw, $tz))->setTimezone($tz);
                    } catch (\Throwable) {
                        $deadline = null;
                    }
                }

                $isVerified = in_array($dbStatus, ['approved', 'archived'], true);
                $isDeadlinePassed = ($deadline !== null && $deadline < $now) || $archivedAt !== null || $dbStatus === 'archived';

                if ($dbStatus === 'rejected') {
                    $group = 'rejected';
                    $label = 'Ditolak Admin';
                } elseif (in_array($dbStatus, ['pending', 'changes_requested'], true)) {
                    $group = 'pending';
                    $label = $dbStatus === 'changes_requested' ? 'Menunggu Revisi' : 'Menunggu Verifikasi';
                } elseif ($isVerified && $isDeadlinePassed) {
                    $group = 'closed';
                    $label = 'Sudah Ditutup (Tenggat Lewat)';
                } else {
                    $group = 'ongoing';
                    $label = 'Diverifikasi & Berlangsung';
                }

                $counts['all']++;
                if ($isVerified) {
                    $counts['verified']++;
                }
                $counts[$group]++;

                $item['is_verified'] = $isVerified;
                $item['is_deadline_passed'] = $isDeadlinePassed;
                $item['computed_group'] = $group;
                $item['computed_label'] = $label;
                $item['total_views'] = $viewsByEvent[$eventId]['total_views'] ?? (int) ($item['view_count'] ?? 0);
                $item['unique_visitors'] = $viewsByEvent[$eventId]['unique_visitors'] ?? 0;
                $item['total_bookmarks'] = $bookmarksByEvent[$eventId] ?? (int) ($item['bookmark_count'] ?? 0);

                $enrichedEvents[] = $item;
            }

            $activeTab = (string) $request->input('tab', 'all');
            if (! array_key_exists($activeTab, $counts)) {
                $activeTab = 'all';
            }

            $filteredEvents = match ($activeTab) {
                'all' => $enrichedEvents,
                'verified' => array_values(array_filter(
                    $enrichedEvents,
                    static fn (array $ev): bool => (bool) ($ev['is_verified'] ?? false),
                )),
                default => array_values(array_filter(
                    $enrichedEvents,
                    static fn (array $ev): bool => $ev['computed_group'] === $activeTab,
                )),
            };

            return $this->renderPage('organizer/dashboard', [
                'title' => 'Dashboard Penyelenggara',
                'profile' => $profile,
                'events' => $filteredEvents,
                'counts' => $counts,
                'activeTab' => $activeTab,
            ]);
        } catch (\Throwable $e) {
            $logDir = dirname(__DIR__, 4) . '/storage/logs';
            if (! is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            @file_put_contents(
                $logDir . '/app.log',
                sprintf("[%s] Organizer dashboard error: %s in %s:%d\n", date('Y-m-d H:i:s'), $e->getMessage(), $e->getFile(), $e->getLine()),
                FILE_APPEND,
            );
            throw $e;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchOrganizerEvents(int $profileId, int $userId): array
    {
        $cols = $this->database->select(
            "SELECT column_name
             FROM information_schema.columns
             WHERE table_schema = 'public' AND table_name = 'events'",
        );
        $colNames = array_map(static fn (array $r): string => (string) $r['column_name'], $cols);

        $conditions = [];
        $params = [];

        if (in_array('provider_profile_id', $colNames, true)) {
            $conditions[] = 'e.provider_profile_id = :profile_id';
            $params['profile_id'] = $profileId;
        }
        if (in_array('provider_id', $colNames, true)) {
            $conditions[] = 'e.provider_id = :profile_id_alt';
            $params['profile_id_alt'] = $profileId;
        }
        if (in_array('submitted_by', $colNames, true)) {
            $conditions[] = 'e.submitted_by = :user_id';
            $params['user_id'] = $userId;
        } elseif (in_array('user_id', $colNames, true)) {
            $conditions[] = 'e.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        if ($conditions === []) {
            return [];
        }

        $orderBy = in_array('created_at', $colNames, true) ? 'e.created_at DESC, e.id DESC' : 'e.id DESC';

        return $this->database->select(
            'SELECT e.*, c.name AS category_name
             FROM events e
             LEFT JOIN categories c ON c.id = e.category_id
             WHERE (' . implode(' OR ', $conditions) . ')
             ORDER BY ' . $orderBy,
            $params,
        );
    }
}