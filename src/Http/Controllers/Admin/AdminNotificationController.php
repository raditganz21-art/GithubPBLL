<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Controllers\Controller;

final class AdminNotificationController extends Controller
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
        $user = $this->auth->user() ?? auth_user();
        if (($user['role'] ?? '') !== 'admin') {
            return $this->redirect(url('/masuk'));
        }

        $pendingProviders = $this->database->select(
            "SELECT pp.*, u.name AS pic_name, u.email AS user_email
             FROM provider_profiles pp
             INNER JOIN users u ON u.id = pp.user_id
             WHERE pp.verification_status = 'pending'
             ORDER BY pp.created_at DESC, pp.id DESC"
        );

        $pendingEvents = $this->database->select(
            "SELECT e.*, c.name AS category_name, pp.organization_name AS provider_org_name
             FROM events e
             LEFT JOIN categories c ON c.id = e.category_id
             LEFT JOIN provider_profiles pp ON pp.id = e.provider_profile_id
             WHERE e.status IN ('pending', 'changes_requested')
             ORDER BY e.created_at DESC, e.id DESC"
        );

        return $this->renderPage('admin/notifications', [
            'title' => 'Notifikasi Admin',
            'pendingProviders' => $pendingProviders,
            'pendingEvents' => $pendingEvents,
        ]);
    }
}
