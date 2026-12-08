<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\AuditLogRepository;
use App\Repositories\Contracts\ProviderProfileRepository;

final class AdminProviderController extends Controller
{
    public function __construct(
        View $view,
        private readonly ProviderProfileRepository $providers,
        private readonly AuditLogRepository $audit,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $status = $request->string('status');
        $keyword = trim($request->string('q'));

        return $this->renderPage('admin/providers/index', [
            'title' => 'Penyelenggara',
            'providers' => $this->providers->paginateForAdmin(
                $keyword,
                in_array($status, VerificationStatus::values(), true) ? $status : '',
                20,
                max(1, (int) $request->input('page', 1)),
            ),
            'filters' => ['q' => $keyword, 'status' => $status],
            'statuses' => VerificationStatus::values(),
        ]);
    }

    public function edit(Request $request): Response
    {
        return $this->renderPage('admin/providers/form', [
            'title' => 'Verifikasi Penyelenggara',
            'provider' => $this->findProvider($request),
            'statuses' => VerificationStatus::values(),
        ]);
    }

    public function update(Request $request): Response
    {
        $provider = $this->findProvider($request);
        $data = (new Validator($request->all(), [], [
            'organization_name' => 'required|string|min:2|max:150',
            'campus_name' => 'nullable|string|max:150',
            'official_email' => 'required|email|max:190',
            'website_url' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:3000',
            'verification_status' => 'required|in:' . implode(',', VerificationStatus::values()),
            'verification_note' => 'nullable|string|max:2000',
        ], [], [
            'organization_name' => 'nama organisasi',
            'campus_name' => 'nama kampus',
            'official_email' => 'email resmi',
            'website_url' => 'situs web',
            'verification_status' => 'status verifikasi',
        ]))->validate();

        $status = VerificationStatus::from((string) $data['verification_status']);
        $attributes = [
            'organization_name' => trim((string) $data['organization_name']),
            'campus_name' => trim((string) ($data['campus_name'] ?? '')) ?: '-',
            'official_email' => trim((string) $data['official_email']),
            'website_url' => $data['website_url'] ?? null,
            'description' => $data['description'] ?? null,
            'verification_status' => $status->value,
            'verification_note' => $data['verification_note'] ?? null,
        ];

        if ($status === VerificationStatus::Verified) {
            $attributes['verified_by'] = $this->auth->id();
        }

        $this->providers->update((int) $provider['id'], $attributes);

        try {
            $db = Database::connectFromConfig();
            $targetUserId = (int) ($provider['user_id'] ?? 0);
            if ($targetUserId > 0) {
                $newAccountStatus = $status === VerificationStatus::Rejected ? 'suspended' : 'active';
                $db->execute(
                    'UPDATE users SET account_status = :acc_status WHERE id = :uid',
                    ['acc_status' => $newAccountStatus, 'uid' => $targetUserId],
                );
            }
            if ($status === VerificationStatus::Rejected) {
                $db->execute(
                    'UPDATE provider_profiles SET rejection_reason = :reason WHERE id = :pid',
                    ['reason' => $data['verification_note'] ?? 'Ditangguhkan oleh Administrator.', 'pid' => (int) $provider['id']],
                );
            }
        } catch (\Throwable) {
        }

        $this->audit->record(
            $this->auth->id(),
            UserRole::Admin->value,
            'provider.update',
            'provider',
            (int) $provider['id'],
            ['verification_status' => $status->value],
            $request->ip(),
            $request->header('user-agent'),
        );

        app()->session()->flash('status', 'Status verifikasi penyelenggara diperbarui.');

        return $this->redirect(url('/admin/penyedia'));
    }

    public function destroy(Request $request): Response
    {
        $provider = $this->findProvider($request);
        $providerId = (int) $provider['id'];
        $userId = (int) ($provider['user_id'] ?? 0);
        $orgName = (string) ($provider['organization_name'] ?? '-');

        // Hapus berkas dokumen keabsahan jika ada
        if (! empty($provider['verification_document_path'])) {
            $safeFile = basename((string) $provider['verification_document_path']);
            $root = dirname(__DIR__, 4);
            foreach ([
                $root . '/storage/private/verification_docs/' . $safeFile,
                $root . '/storage/uploads/verification_docs/' . $safeFile,
            ] as $candidate) {
                if (is_file($candidate)) {
                    @unlink($candidate);
                }
            }
        }

        $db = Database::connectFromConfig();
        $db->transaction(function (Database $tx) use ($providerId, $userId): void {
            // Hapus profil penyelenggara (events terkait ikut terhapus via ON DELETE CASCADE)
            $tx->execute('DELETE FROM provider_profiles WHERE id = :pid', ['pid' => $providerId]);

            // Hapus akun login penyelenggara jika bukan admin
            if ($userId > 0) {
                $tx->execute(
                    "DELETE FROM users WHERE id = :uid AND role = 'provider'",
                    ['uid' => $userId],
                );
            }
        });

        $this->audit->record(
            $this->auth->id(),
            UserRole::Admin->value,
            'provider.delete',
            'provider',
            $providerId,
            ['organization_name' => $orgName, 'user_id' => $userId],
            $request->ip(),
            $request->header('user-agent'),
        );

        app()->session()->flash('status', 'Akun penyelenggara "' . $orgName . '" beserta seluruh datanya berhasil dihapus.');

        return $this->redirect(url('/admin/penyedia'));
    }

    public function streamVerificationDocument(Request|int $requestOrId): Response
    {
        if ($requestOrId instanceof Request) {
            $route = (array) $requestOrId->attribute('route', []);
            $profileId = (int) ($route['provider'] ?? ($route['id'] ?? 0));
        } else {
            $profileId = $requestOrId;
        }

        if ($profileId <= 0) {
            return new Response('ID penyelenggara tidak valid.', 404);
        }

        $db = Database::connectFromConfig();
        $profile = $db->selectOne(
            'SELECT verification_document_path, verification_document_original_name
             FROM provider_profiles
             WHERE id = :id
             LIMIT 1',
            ['id' => $profileId],
        );

        if ($profile === null || empty($profile['verification_document_path'])) {
            return new Response('Dokumen keabsahan tidak ditemukan.', 404);
        }

        $rawPath = (string) $profile['verification_document_path'];
        $safeFile = basename($rawPath);
        $root = dirname(__DIR__, 4);

        $candidates = [
            $root . '/storage/private/verification_docs/' . $safeFile,
            $root . '/storage/uploads/verification_docs/' . $safeFile,
            $root . '/storage/' . ltrim($rawPath, '/'),
            $root . '/public/' . ltrim($rawPath, '/'),
        ];

        $fullPath = null;
        foreach ($candidates as $path) {
            if (is_file($path)) {
                $fullPath = $path;
                break;
            }
        }

        if ($fullPath === null) {
            return new Response('Berkas fisik PDF tidak ditemukan di penyimpanan server.', 404);
        }

        $originalName = basename((string) ($profile['verification_document_original_name'] ?? 'surat-keabsahan.pdf'));
        $binary = (string) file_get_contents($fullPath);

        return new Response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $originalName) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /** @return array<string, mixed> */
    private function findProvider(Request $request): array
    {
        $route = (array) $request->attribute('route', []);
        $id = (int) ($route['provider'] ?? ($route['id'] ?? 0));
        $provider = $this->providers->findById($id);

        if ($provider === null) {
            $this->abort(404);
        }

        return $provider;
    }
}