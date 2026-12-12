<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\AuditLogRepository;
use App\Repositories\Contracts\ReportRepository;

final class AdminReportController extends Controller
{
    public function __construct(
        View $view,
        private readonly ReportRepository $reports,
        private readonly AuditLogRepository $audit,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $eventCategory = mb_strtolower(trim($request->string('event_category')), 'UTF-8');
        $topic = mb_strtolower(trim($request->string('topic')), 'UTF-8');
        $reason = trim($request->string('reason'));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 20;

        $allowedEventCategories = ['lomba', 'seminar', 'webinar'];
        $allowedTopics = ['umum', 'teknologi', 'bisnis', 'akademik'];

        $filters = [
            'event_category' => in_array($eventCategory, $allowedEventCategories, true) ? $eventCategory : '',
            'topic' => in_array($topic, $allowedTopics, true) ? $topic : '',
            'reason' => in_array($reason, ReportReason::values(), true) ? $reason : '',
            'page' => $page,
        ];

        $db = Database::connectFromConfig();
        $where = ['1 = 1'];
        $params = [];

        if ($filters['event_category'] !== '') {
            if ($filters['event_category'] === 'lomba') {
                $where[] = "LOWER(COALESCE(e.event_type, '')) IN ('lomba', 'competition')";
            } else {
                $where[] = "LOWER(COALESCE(e.event_type, '')) = :etype";
                $params['etype'] = $filters['event_category'];
            }
        }

        if ($filters['topic'] !== '') {
            $where[] = "LOWER(COALESCE(c.slug, '')) = :tslug";
            $params['tslug'] = $filters['topic'];
        }

        if ($filters['reason'] !== '') {
            $where[] = 'r.reason_code = :reason';
            $params['reason'] = $filters['reason'];
        }

        $clause = implode(' AND ', $where);

        $totalRow = $db->selectOne(
            "SELECT COUNT(*) AS total
             FROM event_reports r
             INNER JOIN events e ON e.id = r.event_id
             LEFT JOIN categories c ON c.id = e.category_id
             WHERE {$clause}",
            $params,
        );
        $total = (int) ($totalRow['total'] ?? 0);
        $offset = ($page - 1) * $perPage;

        $items = $db->select(
            "SELECT r.*,
                    e.title AS event_title,
                    e.event_type AS event_type,
                    c.name AS topic_name,
                    c.slug AS topic_slug,
                    u.name AS reporter_name,
                    u.email AS reporter_email
             FROM event_reports r
             INNER JOIN events e ON e.id = r.event_id
             LEFT JOIN categories c ON c.id = e.category_id
             INNER JOIN users u ON u.id = r.reporter_user_id
             WHERE {$clause}
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params,
        );

        $paginator = new Paginator(
            $items,
            $total,
            $perPage,
            $page,
            '/admin/laporan',
            array_filter([
                'event_category' => $filters['event_category'],
                'topic' => $filters['topic'],
                'reason' => $filters['reason'],
            ], static fn (string $v): bool => $v !== ''),
        );

        return $this->renderPage('admin/reports/index', [
            'title' => 'Laporan',
            'reports' => $paginator,
            'filters' => $filters,
            'statuses' => ReportStatus::values(),
            'reasons' => ReportReason::values(),
        ]);
    }

    public function update(Request $request): Response
    {
        $id = (int) (($request->attribute('route', []))['report'] ?? 0);
        $report = $this->reports->findById($id);

        if ($report === null) {
            $this->abort(404);
        }

        $data = (new Validator($request->all(), [], [
            'status' => 'required|in:' . implode(',', ReportStatus::values()),
            'resolution_note' => 'nullable|string|max:2000',
        ], [], [
            'status' => 'tindakan laporan',
            'resolution_note' => 'catatan penyelesaian',
        ]))->validate();

        $status = ReportStatus::from((string) $data['status']);
        $this->reports->updateStatus(
            (int) $report['id'],
            $status,
            (int) $this->auth->id(),
            $data['resolution_note'] ?? null,
        );
        $this->audit->record(
            $this->auth->id(),
            UserRole::Admin->value,
            'report.update',
            'report',
            (int) $report['id'],
            ['status' => $status->value],
            $request->ip(),
            $request->header('user-agent'),
        );

        app()->session()->flash('status', 'Laporan diperbarui.');

        return $this->redirect(url('/admin/laporan'));
    }
}