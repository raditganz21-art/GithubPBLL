<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Core\View;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\AuditLogRepository;
use App\Repositories\Contracts\ProviderProfileRepository;
use App\Repositories\Contracts\UserRepository;

final class AdminUserController extends Controller
{
    public function __construct(
        View $view,
        private readonly UserRepository $users,
        private readonly ProviderProfileRepository $providers,
        private readonly Database $database,
        private readonly AuditLogRepository $audit,
        private readonly Auth $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'keyword' => $request->string('q'),
            'role' => UserRole::User->value,
            'status' => $request->string('status'),
            'page' => max(1, (int) $request->input('page', 1)),
        ];

        return $this->renderPage('admin/users/index', [
            'title' => 'Pengguna',
            'users' => $this->users->paginateForAdmin($filters, 20),
            'filters' => $filters,
            'statuses' => AccountStatus::values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->renderPage('admin/users/form', [
            'title' => 'Tambah pengguna',
            'user' => null,
            'statuses' => AccountStatus::values(),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validateUser($request, null);

        $user = $this->database->transaction(function () use ($data): array {
            $user = $this->users->create(
                (string) $data['name'],
                (string) $data['email'],
                password_hash((string) $data['password'], PASSWORD_DEFAULT),
                UserRole::User,
            );

            if (($data['status'] ?? 'active') === 'suspended') {
                $this->users->updateStatus((int) $user['id'], AccountStatus::Suspended, 'Dinonaktifkan administrator.');
            }

            return $user;
        });

        $this->audit($request, 'user.create', (int) $user['id'], ['role' => UserRole::User->value]);
        app()->session()->flash('status', 'Pengguna dibuat.');

        return $this->redirect(url('/admin/pengguna'));
    }

    public function edit(Request $request): Response
    {
        $user = $this->findPureUser($request);

        return $this->renderPage('admin/users/form', [
            'title' => 'Ubah pengguna',
            'user' => $user,
            'statuses' => AccountStatus::values(),
        ]);
    }

    public function update(Request $request): Response
    {
        $user = $this->findPureUser($request);
        $data = $this->validateUser($request, $user);
        $status = AccountStatus::from((string) $data['status']);

        $this->database->transaction(function () use ($user, $data, $status): void {
            $this->users->updateProfile((int) $user['id'], [
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
            ]);
            $this->users->updateRole((int) $user['id'], UserRole::User);
            $this->users->updateStatus(
                (int) $user['id'],
                $status,
                $status === AccountStatus::Suspended ? 'Dinonaktifkan administrator.' : null,
            );
        });

        $this->audit($request, 'user.update', (int) $user['id'], [
            'role' => UserRole::User->value,
            'status' => $status->value,
        ]);
        app()->session()->flash('status', 'Data pengguna diperbarui.');

        return $this->redirect(url('/admin/pengguna'));
    }

    public function destroy(Request $request): Response
    {
        $user = $this->findPureUser($request);

        if ((int) $user['id'] === (int) $this->auth->id()) {
            return $this->fail('Anda tidak dapat menghapus akun sendiri.');
        }

        $this->audit($request, 'user.delete', (int) $user['id'], ['email' => $user['email']]);
        $this->users->delete((int) $user['id']);
        app()->session()->flash('status', 'Pengguna dihapus.');

        return $this->redirect(url('/admin/pengguna'));
    }

    /** @return array<string, mixed> */
    private function findPureUser(Request $request): array
    {
        $id = (int) (($request->attribute('route', []))['user'] ?? 0);
        $user = $this->users->findById($id);

        if ($user === null || (string) ($user['role'] ?? '') !== UserRole::User->value) {
            $this->abort(404);
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function validateUser(Request $request, ?array $user): array
    {
        $id = $user === null ? null : (int) $user['id'];
        $rules = [
            'name' => 'required|string|min:2|max:255',
            'email' => 'required|email|max:190|unique:users,email' . ($id === null ? '' : ',' . $id),
            'status' => 'required|in:' . implode(',', AccountStatus::values()),
        ];

        if ($user === null) {
            $rules['password'] = 'required|string|min:8|max:255|confirmed';
        }

        try {
            return (new Validator($request->all(), [], $rules, [], [
                'name' => 'nama',
                'email' => 'email',
                'status' => 'status',
                'password' => 'kata sandi',
            ]))->validate();
        } catch (ValidationException $exception) {
            throw new ValidationException($exception->errors(), $this->oldInput($request));
        }
    }

    /** @return array<string, mixed> */
    private function oldInput(Request $request): array
    {
        $old = $request->all();
        unset($old['_token'], $old['password'], $old['password_confirmation']);

        return $old;
    }

    /** @param array<string, mixed> $metadata */
    private function audit(Request $request, string $action, int $targetId, array $metadata): void
    {
        $this->audit->record(
            $this->auth->id(),
            UserRole::Admin->value,
            $action,
            'user',
            $targetId,
            $metadata,
            $request->ip(),
            $request->header('user-agent'),
        );
    }
}