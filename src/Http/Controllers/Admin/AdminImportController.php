<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Controllers\Controller;
use App\Services\EventImporter;

final class AdminImportController extends Controller
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    public function __construct(
        View $view,
        private readonly EventImporter $importer,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        return $this->renderPage('admin/import/index', [
            'title' => 'Impor Kegiatan',
            'report' => null,
            'error' => null,
        ]);
    }

    public function store(Request $request): Response
    {
        $file = $request->file('berkas');
        $dryRun = (string) $request->input('dry_run', '') === '1';

        if ($file === null
            || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || empty($file['tmp_name'])
            || ! is_uploaded_file((string) $file['tmp_name'])
        ) {
            return $this->renderPage('admin/import/index', [
                'title' => 'Impor Kegiatan',
                'report' => null,
                'error' => 'Pilih berkas JSON terlebih dahulu.',
            ], 422);
        }

        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return $this->renderPage('admin/import/index', [
                'title' => 'Impor Kegiatan',
                'report' => null,
                'error' => 'Ukuran berkas maksimal 2 MB.',
            ], 422);
        }

        $report = $this->importer->import((string) $file['tmp_name'], $dryRun);

        return $this->renderPage('admin/import/index', [
            'title' => 'Impor Kegiatan',
            'report' => $report,
            'error' => null,
        ]);
    }
}
