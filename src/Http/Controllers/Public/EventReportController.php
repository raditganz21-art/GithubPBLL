<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Enums\ReportReason;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\EventRepository;

final class EventReportController extends Controller
{
    private const MAX_DESCRIPTION_CHARS = 5000;

    public function __construct(
        View $view,
        private readonly EventRepository $events,
        private readonly Database $database,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function store(Request $request): Response
    {
        $user = $this->auth->user() ?? auth_user();
        if ($user === null || ($user['role'] ?? '') !== 'user') {
            app()->session()->flash('error', 'Fitur laporan kegiatan hanya dapat digunakan oleh akun Pengguna.');
            return $this->redirect(url('/masuk'));
        }

        $route = (array) $request->attribute('route', []);
        $eventId = (int) ($route['event'] ?? 0);
        $event = $this->events->findById($eventId);

        if ($event === null || ($event['status'] ?? '') !== 'approved') {
            $this->abort(404);
        }

        $reasonCode = trim((string) $request->input('reason_code', 'other'));
        if (! in_array($reasonCode, ReportReason::values(), true)) {
            $reasonCode = 'other';
        }

        $description = trim((string) $request->input('description', ''));
        if ($reasonCode === 'other' && mb_strlen($description, 'UTF-8') < 10) {
            app()->session()->flash('error', 'Untuk alasan Lainnya, tuliskan keluhan Anda secara jelas (minimal 10 karakter).');
            return $this->redirect(url('/kegiatan/' . $event['slug'] . '#form-laporan'));
        }

        if (mb_strlen($description, 'UTF-8') > self::MAX_DESCRIPTION_CHARS) {
            app()->session()->flash('error', 'Detail keluhan maksimal ' . self::MAX_DESCRIPTION_CHARS . ' karakter.');
            return $this->redirect(url('/kegiatan/' . $event['slug'] . '#form-laporan'));
        }

        if ($description === '') {
            $description = 'Laporan pengguna pada kegiatan yang ditayangkan.';
        }

        $this->database->execute(
            "INSERT INTO event_reports (event_id, reporter_user_id, reason_code, description, status, created_at)
             VALUES (:eid, :uid, :reason, :desc, 'open', now())",
            [
                'eid' => $eventId,
                'uid' => (int) $user['id'],
                'reason' => $reasonCode,
                'desc' => $description,
            ],
        );

        app()->session()->flash('status', 'Terima kasih. Laporan keluhan Anda telah dikirim dan masuk ke antrean peninjauan Admin.');

        return $this->redirect(url('/kegiatan/' . $event['slug']));
    }
}