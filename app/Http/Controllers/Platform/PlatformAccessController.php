<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PlatformNavigation;
use App\Support\RoleLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class PlatformAccessController extends Controller
{
    /** @var list<string> */
    private const HIDDEN_ROLE_NAMES = ['santri', 'wali', 'jemaah', 'peserta', 'keuangan'];

    public function users(Request $request): Response
    {
        $actor = $this->guard($request, 'manage_users');
        $query = User::withoutGlobalScopes()->whereNull('tenant_id')->with('roles');
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        if ($search !== '') {
            $query->where(static function ($builder) use ($search): void {
                $builder->where('name', 'ilike', '%'.$search.'%')->orWhere('email', 'ilike', '%'.$search.'%');
            });
        }
        if ($role !== '') {
            $query->whereHas('roles', static fn ($builder) => $builder->where('name', $role));
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString()->through(fn (User $user): array => $this->userRow($user));

        return $this->page('Platform/Users', $actor, 'users', [
            'filters' => ['q' => $search, 'role' => $role],
            'users' => $users,
            'roles' => $this->roleOptions(),
            'actions' => ['create' => url('/platform/users/create'), 'edit_base' => url('/platform/users')],
        ]);
    }

    public function createUser(Request $request): Response
    {
        return $this->userEditor($request, null);
    }

    public function editUser(Request $request, int $user): Response
    {
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);

        return $this->userEditor($request, $record);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $this->guard($request, 'manage_users');
        $data = $this->validateUser($request);
        $record = User::withoutGlobalScopes()->create([
            'name' => trim($data['name']), 'email' => Str::lower(trim($data['email'])),
            'password' => Hash::make($data['password']), 'tenant_id' => null,
        ]);
        $record->syncRoles($data['roles']);

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat berhasil dibuat.');
    }

    public function updateUser(Request $request, int $user): RedirectResponse
    {
        $this->guard($request, 'manage_users');
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);
        $data = $this->validateUser($request, $record);
        $record->forceFill(['name' => trim($data['name']), 'email' => Str::lower(trim($data['email']))])->save();
        if (filled($data['password'] ?? null)) {
            $record->forceFill(['password' => Hash::make($data['password'])])->save();
        }
        $record->syncRoles($data['roles']);

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat berhasil diperbarui.');
    }

    public function destroyUser(Request $request, int $user): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_users');
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);
        abort_if((int) $record->getKey() === (int) $actor->getKey(), 422, 'Sesi pengguna yang sedang dipakai tidak dapat dihapus.');
        $record->delete();

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat dihapus.');
    }

    public function roles(Request $request): Response
    {
        $actor = $this->guard($request, 'manage_roles');
        $search = trim((string) $request->query('q', ''));
        $query = Role::query()->with('permissions')->withCount('users');
        if ($search !== '') {
            $query->where('name', 'ilike', '%'.$search.'%');
        }

        $roles = $query->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->orderBy('name')->paginate(20)->withQueryString()->through(fn (Role $role): array => $this->roleRow($role));

        return $this->page('Platform/Roles', $actor, 'roles', [
            'filters' => ['q' => $search], 'roles' => $roles,
            'actions' => ['create' => url('/platform/roles/create'), 'edit_base' => url('/platform/roles')],
        ]);
    }

    public function createRole(Request $request): Response
    {
        return $this->roleEditor($request, null);
    }

    public function editRole(Request $request, int $role): Response
    {
        $record = Role::query()->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->findOrFail($role);

        return $this->roleEditor($request, $record);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $this->guard($request, 'manage_roles');
        $data = $this->validateRole($request);
        $record = Role::create(['name' => Str::lower(trim($data['name'])), 'guard_name' => 'web']);
        $record->syncPermissions($data['permissions'] ?? []);

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran berhasil dibuat.');
    }

    public function updateRole(Request $request, int $role): RedirectResponse
    {
        $this->guard($request, 'manage_roles');
        $record = Role::query()->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->findOrFail($role);
        $data = $this->validateRole($request, $record);
        $record->update(['name' => Str::lower(trim($data['name']))]);
        $record->syncPermissions($data['permissions'] ?? []);

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran berhasil diperbarui.');
    }

    public function destroyRole(Request $request, int $role): RedirectResponse
    {
        $this->guard($request, 'manage_roles');
        $record = Role::query()->whereNotIn('name', ['super_admin', ...self::HIDDEN_ROLE_NAMES])->findOrFail($role);
        abort_if($record->users()->exists(), 422, 'Peran yang masih dipakai pengguna tidak dapat dihapus.');
        $record->delete();

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran dihapus.');
    }

    private function userEditor(Request $request, ?User $record): Response
    {
        $actor = $this->guard($request, 'manage_users');

        return $this->page('Platform/UserEditor', $actor, 'users', [
            'mode' => $record ? 'edit' : 'create',
            'record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'email' => $record->email, 'roles' => $record->roles()->pluck('name')->values()->all()] : null,
            'roles' => $this->roleOptions(),
            'actions' => ['list' => url('/platform/users'), 'store' => url('/platform/users'), 'update' => $record ? url('/platform/users/'.$record->getKey()) : null],
        ]);
    }

    private function roleEditor(Request $request, ?Role $record): Response
    {
        $actor = $this->guard($request, 'manage_roles');

        return $this->page('Platform/RoleEditor', $actor, 'roles', [
            'mode' => $record ? 'edit' : 'create',
            'record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'permissions' => $record->permissions()->pluck('name')->values()->all()] : null,
            'permissions' => Permission::query()->where('guard_name', 'web')->orderBy('name')->get(['id', 'name'])->map(fn (Permission $permission): array => ['id' => $permission->getKey(), 'name' => $permission->name, 'label' => $this->permissionLabel($permission->name)])->values()->all(),
            'actions' => ['list' => url('/platform/roles'), 'store' => url('/platform/roles'), 'update' => $record ? url('/platform/roles/'.$record->getKey()) : null],
        ]);
    }

    /** @param array<string, mixed> $extra */
    private function page(string $component, User $actor, string $active, array $extra): Response
    {
        return Inertia::render($component, ['operator' => PlatformNavigation::operator($actor), 'navigation' => PlatformNavigation::items($active, $actor), 'legacyPanelUrl' => PlatformNavigation::legacyPanelUrl($actor), ...$extra]);
    }

    /** @return array{id: int|string, name: string, email: string, roles: list<string>} */
    private function userRow(User $user): array
    {
        return ['id' => $user->getKey(), 'name' => $user->name, 'email' => $user->email, 'roles' => $user->roles->pluck('name')->map(fn (string $name): string => RoleLabel::for($name))->values()->all()];
    }

    /** @return array{id: int|string, name: string, label: string, users_count: int, permissions: list<string>} */
    private function roleRow(Role $role): array
    {
        return ['id' => $role->getKey(), 'name' => $role->name, 'label' => RoleLabel::for($role->name), 'users_count' => (int) ($role->users_count ?? 0), 'permissions' => $role->permissions->pluck('name')->map(fn (string $name): string => $this->permissionLabel($name))->values()->all()];
    }

    /** @return list<array{name: string, label: string}> */
    private function roleOptions(): array
    {
        return Role::query()->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->orderBy('name')->get(['name'])->map(fn (Role $role): array => ['name' => $role->name, 'label' => RoleLabel::for($role->name)])->values()->all();
    }

    /** @return array<string, mixed> */
    private function validateUser(Request $request, ?User $record = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record?->getKey())], 'password' => [$record ? 'nullable' : 'required', 'string', 'min:8', 'max:255'], 'roles' => ['required', 'array', 'min:1'], 'roles.*' => ['string', Rule::exists('roles', 'name'), Rule::notIn(self::HIDDEN_ROLE_NAMES)]]);
    }

    /** @return array<string, mixed> */
    private function validateRole(Request $request, ?Role $record = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*$/i', Rule::notIn(['super_admin', ...self::HIDDEN_ROLE_NAMES]), Rule::unique('roles', 'name')->ignore($record?->getKey())], 'permissions' => ['nullable', 'array'], 'permissions.*' => ['string', Rule::exists('permissions', 'name')]]);
    }

    private function permissionLabel(string $permission): string
    {
        return Str::of($permission)->replace(['central_', '.', '_'], ['Pusat ', ' · ', ' '])->headline()->toString();
    }

    private function guard(Request $request, string $permission): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->tenant_id === null && ($user->isPlatformSuperAdmin() || $user->can($permission)), 403);

        return $user;
    }
}
