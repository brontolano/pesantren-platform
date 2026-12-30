<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PlatformNavigation;
use App\Support\RoleLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class PlatformAccessController extends Controller
{
    public function editorPage(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $this->guard($request, $request->query('type') === 'role' ? 'manage_roles' : 'manage_users');
        $page = base_path('frontend/central/out/platform/access-editor/index.html');
        abort_unless(is_file($page), 404);
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
        return response($html)->header('Cache-Control', 'private, no-store');
    }

    public function editorData(Request $request): JsonResponse
    {
        $type = $request->query('type') === 'role' ? 'role' : 'user';
        $actor = $this->guard($request, $type === 'role' ? 'manage_roles' : 'manage_users');
        if ($type === 'role') {
            $record = $request->filled('id') ? Role::query()->where('guard_name', 'web')->findOrFail($request->integer('id')) : null;
            return response()->json(['ok' => true, 'data' => ['record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'permissions' => $record->permissions()->where('guard_name', 'web')->pluck('name')->values()] : null, 'permissions' => Permission::query()->where('guard_name', 'web')->whereIn('name', $this->delegablePermissionNames($actor))->orderBy('name')->get(['name'])->map(fn (Permission $p): array => ['name' => $p->name, 'label' => $this->permissionLabel($p->name)])->values()]]);
        }
        $record = $request->filled('id') ? User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($request->integer('id')) : null;
        return response()->json(['ok' => true, 'data' => ['record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'email' => $record->email, 'roles' => $record->roles()->where('guard_name', 'web')->pluck('name')->values()] : null, 'roles' => $this->roleOptions($actor)]]);
    }
    /** @var list<string> */
    private const HIDDEN_ROLE_NAMES = ['santri', 'wali', 'jemaah', 'peserta', 'keuangan'];

    /** @var list<string> */
    private const CENTRAL_DELEGABLE_PERMISSION_NAMES = [
        'central_blog.write',
        'central_blog.preview',
        'central_blog.publish',
        'central_chat.operator',
    ];

    public function users(Request $request): Response
    {
        $actor = $this->guard($request, 'manage_users');
        $page = base_path('frontend/central/out/platform/users/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $query = User::withoutGlobalScopes()->whereNull('tenant_id')->with(['roles' => fn ($roles) => $roles->where('guard_name', 'web')]);
        if (! $actor->isPlatformSuperAdmin()) {
            $assignableRoleNames = $this->assignableRoles($actor)->pluck('name')->all();
            $query->whereDoesntHave('roles', fn ($roles) => $roles->where('guard_name', 'web')->whereNotIn('name', $assignableRoleNames));
        }
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        if ($search !== '') {
            $query->where(static function ($builder) use ($search): void {
                $builder->where('name', 'ilike', '%'.$search.'%')->orWhere('email', 'ilike', '%'.$search.'%');
            });
        }
        if ($role !== '') {
            $query->whereHas('roles', static fn ($builder) => $builder->where('guard_name', 'web')->where('name', $role));
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString()->through(fn (User $user): array => $this->userRow($user));

        return $this->page('Platform/Users', $actor, 'users', [
            'filters' => ['q' => $search, 'role' => $role],
            'users' => $users,
            'roles' => $this->roleOptions($actor),
            'actions' => ['create' => url('/platform/users/create'), 'edit_base' => url('/platform/users')],
        ]);
    }

    public function usersData(Request $request): JsonResponse
    {
        $actor=$this->guard($request,'manage_users'); $search=trim((string)$request->query('q','')); $role=trim((string)$request->query('role','')); $query=User::withoutGlobalScopes()->whereNull('tenant_id')->with(['roles'=>fn($roles)=>$roles->where('guard_name','web')]);
        if($search!=='')$query->where(fn($q)=>$q->where('name','ilike','%'.$search.'%')->orWhere('email','ilike','%'.$search.'%')); if($role!=='')$query->whereHas('roles',fn($q)=>$q->where('guard_name','web')->where('name',$role));
        return response()->json(['ok'=>true,'data'=>['users'=>$query->orderBy('name')->limit(100)->get()->map(fn(User $u):array=>$this->userRow($u))->values(),'roles'=>$this->roleOptions($actor)]])->header('Cache-Control','private,no-store');
    }

    public function createUser(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/access-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/access-editor?type=user'));
        return $this->userEditor($request, null);
    }

    public function editUser(Request $request, int $user): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/access-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/access-editor?type=user&id='.$user));
        $actor = $this->guard($request, 'manage_users');
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);
        $this->assertManageableUser($actor, $record);

        return $this->userEditor($request, $record);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_users');
        $data = $this->validateUser($request, $actor);
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $data): void {
            $record = User::withoutGlobalScopes()->create([
                'name' => trim($data['name']), 'email' => Str::lower(trim($data['email'])),
                'password' => Hash::make($data['password']), 'tenant_id' => null,
            ]);
            $this->syncWebRoles($record, $data['roles']);

            app(AuditLogger::class)->log('platform_user.created', $actor, $record, [
                'roles' => array_values($data['roles']),
                'source' => 'platform_theme_1',
            ]);
        });

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat berhasil dibuat.');
    }

    public function updateUser(Request $request, int $user): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_users');
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);
        $this->assertManageableUser($actor, $record);
        $data = $this->validateUser($request, $actor, $record);
        $before = [
            'name' => (string) $record->name,
            'email' => (string) $record->email,
            'roles' => $record->roles()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all(),
        ];
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $data, $before, $record): void {
            $record->forceFill(['name' => trim($data['name']), 'email' => Str::lower(trim($data['email']))])->save();
            if (filled($data['password'] ?? null)) {
                $record->forceFill(['password' => Hash::make($data['password'])])->save();
            }
            $this->syncWebRoles($record, $data['roles']);

            $afterRoles = $record->roles()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
            $changedFields = [];
            if ($before['name'] !== (string) $record->name) {
                $changedFields[] = 'name';
            }
            if ($before['email'] !== (string) $record->email) {
                $changedFields[] = 'email';
            }
            if ($before['roles'] !== $afterRoles) {
                $changedFields[] = 'roles';
            }
            if (filled($data['password'] ?? null)) {
                $changedFields[] = 'password';
            }

            app(AuditLogger::class)->log('platform_user.updated', $actor, $record, [
                'changed_fields' => $changedFields,
                'roles_before' => $before['roles'],
                'roles_after' => $afterRoles,
                'source' => 'platform_theme_1',
            ]);
        });

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat berhasil diperbarui.');
    }

    public function destroyUser(Request $request, int $user): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_users');
        $record = User::withoutGlobalScopes()->whereNull('tenant_id')->findOrFail($user);
        abort_if((int) $record->getKey() === (int) $actor->getKey(), 422, 'Sesi pengguna yang sedang dipakai tidak dapat dihapus.');
        $this->assertManageableUser($actor, $record);
        $roles = $record->roles()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $record, $roles): void {
            app(AuditLogger::class)->log('platform_user.deleted', $actor, $record, [
                'roles' => $roles,
                'source' => 'platform_theme_1',
            ]);
            $record->delete();
        });

        return redirect()->to(url('/platform/users'))->with('success', 'Pengguna pusat dihapus.');
    }

    public function roles(Request $request): Response
    {
        $actor = $this->guard($request, 'manage_roles');
        $page = base_path('frontend/central/out/platform/roles/index.html');
        if (is_file($page) && ! $request->header('X-Inertia')) {
            $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', file_get_contents($page));
            return response($html)->header('Cache-Control', 'private, no-store');
        }
        $search = trim((string) $request->query('q', ''));
        $query = Role::query()->where('guard_name', 'web')->with(['permissions' => fn ($permissions) => $permissions->where('guard_name', 'web')])->withCount('users');
        if ($search !== '') {
            $query->where('name', 'ilike', '%'.$search.'%');
        }

        if (! $actor->isPlatformSuperAdmin()) {
            $delegablePermissions = $this->delegablePermissionNames($actor);
            $query->whereNotIn('name', array_keys(RoleLabel::LABELS))
                ->whereDoesntHave('permissions', fn ($permissions) => $permissions->where('guard_name', '!=', 'web')->orWhereNotIn('name', $delegablePermissions));
        }

        $roles = $query->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->orderBy('name')->paginate(20)->withQueryString()->through(fn (Role $role): array => $this->roleRow($role));

        return $this->page('Platform/Roles', $actor, 'roles', [
            'filters' => ['q' => $search], 'roles' => $roles,
            'actions' => ['create' => url('/platform/roles/create'), 'edit_base' => url('/platform/roles')],
        ]);
    }

    public function rolesData(Request $request): JsonResponse
    {
        $actor=$this->guard($request,'manage_roles'); $search=trim((string)$request->query('q','')); $query=Role::query()->where('guard_name','web')->with(['permissions'=>fn($p)=>$p->where('guard_name','web')])->withCount('users')->whereNotIn('name',self::HIDDEN_ROLE_NAMES)->when($search!=='',fn($q)=>$q->where('name','ilike','%'.$search.'%'));
        return response()->json(['ok'=>true,'data'=>['roles'=>$query->orderBy('name')->limit(100)->get()->map(fn(Role $r):array=>$this->roleRow($r))->values()]])->header('Cache-Control','private,no-store');
    }

    public function createRole(Request $request): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/access-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/access-editor?type=role'));
        return $this->roleEditor($request, null);
    }

    public function editRole(Request $request, int $role): Response|\Symfony\Component\HttpFoundation\Response
    {
        if (is_file(base_path('frontend/central/out/platform/access-editor/index.html')) && ! $request->header('X-Inertia')) return redirect()->to(url('/platform/access-editor?type=role&id='.$role));
        $actor = $this->guard($request, 'manage_roles');
        $record = Role::query()->where('guard_name', 'web')->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->findOrFail($role);
        $this->assertManageableRole($actor, $record);

        return $this->roleEditor($request, $record);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_roles');
        $data = $this->validateRole($request, $actor);
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $data): void {
            $record = Role::create(['name' => Str::lower(trim($data['name'])), 'guard_name' => 'web']);
            $record->syncPermissions($data['permissions'] ?? []);

            app(AuditLogger::class)->log('platform_role.created', $actor, $record, [
                'permissions' => $record->permissions()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all(),
                'source' => 'platform_theme_1',
            ]);
        });

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran berhasil dibuat.');
    }

    public function updateRole(Request $request, int $role): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_roles');
        $record = Role::query()->where('guard_name', 'web')->whereNotIn('name', self::HIDDEN_ROLE_NAMES)->findOrFail($role);
        $this->assertManageableRole($actor, $record);
        $data = $this->validateRole($request, $actor, $record);
        $beforeName = (string) $record->name;
        $beforePermissions = $record->permissions()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $beforeName, $beforePermissions, $data, $record): void {
            $record->update(['name' => Str::lower(trim($data['name']))]);
            $record->syncPermissions($data['permissions'] ?? []);
            $afterPermissions = $record->permissions()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();

            app(AuditLogger::class)->log('platform_role.updated', $actor, $record, [
                'name_before' => $beforeName,
                'name_after' => (string) $record->name,
                'permissions_before' => $beforePermissions,
                'permissions_after' => $afterPermissions,
                'source' => 'platform_theme_1',
            ]);
        });

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran berhasil diperbarui.');
    }

    public function destroyRole(Request $request, int $role): RedirectResponse
    {
        $actor = $this->guard($request, 'manage_roles');
        $record = Role::query()->where('guard_name', 'web')->whereNotIn('name', ['super_admin', ...self::HIDDEN_ROLE_NAMES])->findOrFail($role);
        $this->assertManageableRole($actor, $record);
        abort_if($record->users()->exists(), 422, 'Peran yang masih dipakai pengguna tidak dapat dihapus.');
        $permissions = $record->permissions()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        DB::connection(config('tenancy.database.central_connection', config('database.default')))->transaction(function () use ($actor, $permissions, $record): void {
            app(AuditLogger::class)->log('platform_role.deleted', $actor, $record, [
                'permissions' => $permissions,
                'source' => 'platform_theme_1',
            ]);
            $record->delete();
        });

        return redirect()->to(url('/platform/roles'))->with('success', 'Peran dihapus.');
    }

    private function userEditor(Request $request, ?User $record): Response
    {
        $actor = $this->guard($request, 'manage_users');
        if ($record !== null) {
            $this->assertManageableUser($actor, $record);
        }

        return $this->page('Platform/UserEditor', $actor, 'users', [
            'mode' => $record ? 'edit' : 'create',
            'record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'email' => $record->email, 'roles' => $record->roles()->where('guard_name', 'web')->pluck('name')->values()->all()] : null,
            'roles' => $this->roleOptions($actor),
            'actions' => ['list' => url('/platform/users'), 'store' => url('/platform/users'), 'update' => $record ? url('/platform/users/'.$record->getKey()) : null],
        ]);
    }

    private function roleEditor(Request $request, ?Role $record): Response
    {
        $actor = $this->guard($request, 'manage_roles');
        if ($record !== null) {
            $this->assertManageableRole($actor, $record);
        }

        return $this->page('Platform/RoleEditor', $actor, 'roles', [
            'mode' => $record ? 'edit' : 'create',
            'record' => $record ? ['id' => $record->getKey(), 'name' => $record->name, 'permissions' => $record->permissions()->where('guard_name', 'web')->pluck('name')->values()->all()] : null,
            'permissions' => Permission::query()->where('guard_name', 'web')->whereIn('name', $this->delegablePermissionNames($actor))->orderBy('name')->get(['id', 'name'])->map(fn (Permission $permission): array => ['id' => $permission->getKey(), 'name' => $permission->name, 'label' => $this->permissionLabel($permission->name)])->values()->all(),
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
    private function roleOptions(User $actor): array
    {
        return $this->assignableRoles($actor)->map(fn (Role $role): array => ['name' => $role->name, 'label' => RoleLabel::for($role->name)])->values()->all();
    }

    /** @return array<string, mixed> */
    private function validateUser(Request $request, User $actor, ?User $record = null): array
    {
        $assignableRoleNames = $this->assignableRoles($actor)->pluck('name')->all();

        return $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record?->getKey())], 'password' => [$record ? 'nullable' : 'required', 'string', 'min:8', 'max:255'], 'roles' => ['required', 'array', 'min:1'], 'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web'), Rule::in($assignableRoleNames)]]);
    }

    /** @return array<string, mixed> */
    private function validateRole(Request $request, User $actor, ?Role $record = null): array
    {
        $request->merge(['name' => Str::lower(trim((string) $request->input('name', '')))]);

        return $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*$/i', Rule::notIn(['super_admin', ...self::HIDDEN_ROLE_NAMES]), Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($record?->getKey())], 'permissions' => ['nullable', 'array'], 'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web'), Rule::in($this->delegablePermissionNames($actor))]]);
    }

    /** @param list<string> $roleNames */
    private function syncWebRoles(User $user, array $roleNames): void
    {
        $user->getConnection()->transaction(function () use ($user, $roleNames): void {
            $currentWebRoles = $user->roles()->where('guard_name', 'web')->get();
            if ($currentWebRoles->isNotEmpty()) {
                $user->removeRole($currentWebRoles);
            }

            $webRoles = Role::query()->where('guard_name', 'web')->whereIn('name', $roleNames)->get();
            $user->assignRole($webRoles);
        });
    }

    /** @return Collection<int, Role> */
    private function assignableRoles(User $actor)
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions')
            ->whereNotIn('name', self::HIDDEN_ROLE_NAMES)
            ->orderBy('name')
            ->get();

        if ($actor->isPlatformSuperAdmin()) {
            return $roles;
        }

        $delegablePermissions = $this->delegablePermissionNames($actor);

        return $roles->filter(function (Role $role) use ($delegablePermissions): bool {
            if ($role->name === 'super_admin' || array_key_exists($role->name, RoleLabel::LABELS)) {
                return false;
            }

            return $role->permissions->every(fn ($permission): bool => $permission->guard_name === 'web' && in_array($permission->name, $delegablePermissions, true));
        })->values();
    }

    /** @return list<string> */
    private function delegablePermissionNames(User $actor): array
    {
        if ($actor->isPlatformSuperAdmin()) {
            return Permission::query()->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        }

        $heldPermissions = $actor->getAllPermissions()->where('guard_name', 'web')->pluck('name')->all();

        return array_values(array_intersect(self::CENTRAL_DELEGABLE_PERMISSION_NAMES, $heldPermissions));
    }

    private function assertManageableUser(User $actor, User $record): void
    {
        if ($actor->isPlatformSuperAdmin()) {
            return;
        }

        $assignableRoleNames = $this->assignableRoles($actor)->pluck('name')->all();
        abort_unless(
            ! $record->hasRole('super_admin')
                && ! $record->roles()->where('guard_name', 'web')->whereNotIn('name', $assignableRoleNames)->exists(),
            403,
        );
    }

    private function assertManageableRole(User $actor, Role $record): void
    {
        abort_unless($record->guard_name === 'web', 403);

        if ($actor->isPlatformSuperAdmin()) {
            return;
        }

        $delegablePermissions = $this->delegablePermissionNames($actor);
        abort_unless(
            ! array_key_exists($record->name, RoleLabel::LABELS)
                && $record->permissions()->where(fn ($permissions) => $permissions->where('guard_name', '!=', 'web')->orWhereNotIn('name', $delegablePermissions))->doesntExist(),
            403,
        );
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
