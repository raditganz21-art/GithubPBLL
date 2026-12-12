<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\Contracts\EventRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\BookmarkReminderService;

final class NotificationController extends Controller
{
    public function __construct(
        View $view,
        private readonly EventRepository $events,
        private readonly UserRepository $users,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }

        $user = $this->auth->user() ?? auth_user();
        $role = (string) ($user['role'] ?? '');
        $isOrganizer = $role === 'provider' || ! empty($_SESSION['organizer_user_id']);

        if ($role === 'admin') {
            return $this->redirect(url('/admin/notifications'));
        }

        $db = Database::connectFromConfig();

        if ($isOrganizer) {
            $userId = (int) ($_SESSION['organizer_user_id'] ?? ($user['id'] ?? 0));
            $profile = $db->selectOne(
                'SELECT id, organization_name FROM provider_profiles WHERE user_id = :uid LIMIT 1',
                ['uid' => $userId],
            );

            $organizerUpdates = [];
            if ($profile !== null) {
                try { (new \App\Services\OrganizerNotificationMailer($db))->processEndedEvents((int) $profile['id']); } catch (\Throwable) {}
                $organizerUpdates = $db->select(
                    "SELECT e.*, c.name AS category_name
                     FROM events e
                     LEFT JOIN categories c ON c.id = e.category_id
                     WHERE e.provider_profile_id = :pid
                     ORDER BY e.updated_at DESC, e.id DESC",
                    ['pid' => (int) $profile['id']],
                );
            }

            return $this->renderPage('notifications/index', [
                'title' => 'Notifikasi Penyelenggara',
                'mode' => 'organizer',
                'organizerUpdates' => $organizerUpdates,
                'reminders' => [],
            ]);
        }

        // Peran Pengguna (User): hanya pengingat kegiatan tersimpan H-7, H-5, H-3, H-1
        $userId = (int) ($user['id'] ?? 0);
        $reminderService = new BookmarkReminderService($db);
        $reminders = $reminderService->processForUser($userId);

        return $this->renderPage('notifications/index', [
            'title' => 'Notifikasi Pengingat Kegiatan',
            'mode' => 'user',
            'organizerUpdates' => [],
            'reminders' => $reminders,
        ]);
    }

    public function markRead(Request $request): Response
    {
        $userId = (int) ($this->auth->id() ?? 0);
        if ($userId > 0) {
            $this->users->markEventsSeen($userId);
            $this->auth->refresh();
        }
        app()->session()->flash('status', 'Notifikasi ditandai sudah dibaca.');

        return $this->redirect(url('/notifikasi'));
    }
}