<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->with('roles');
        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return UserResource::collection($query->latest()->paginate(min(max((int) $request->query('per_page', 20), 1), 100)));
    }

    public function roles(Request $request)
    {
        $query = Role::with('permissions')->withCount('users')->orderBy('name');
        if ($request->filled('search')) {
            $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$request->string('search').'%')->orWhere('slug', 'like', '%'.$request->string('search').'%'));
        }
        $roles = $query->paginate(min(max((int) $request->query('per_page', 100), 1), 100));

        return response()->json(['data' => $roles->items(), 'meta' => ['current_page' => $roles->currentPage(), 'last_page' => $roles->lastPage(), 'total' => $roles->total(), 'per_page' => $roles->perPage()]]);
    }

    public function permissions()
    {
        return response()->json(['data' => Permission::query()->orderBy('slug')->get(['id', 'name', 'slug'])]);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:roles,slug'], 'permission_ids' => ['sometimes', 'array'], 'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id']]);
        abort_if(in_array($data['slug'], ['super-admin', 'customer'], true), 422, 'System roles cannot be created through this endpoint.');
        $role = Role::create(['name' => $data['name'], 'slug' => $data['slug']]);
        $role->permissions()->sync($data['permission_ids'] ?? []);
        $this->audit($request, 'role.created', $role);

        return response()->json(['data' => $role->load('permissions')], 201);
    }

    public function updateRole(Request $request, int $role)
    {
        $model = Role::findOrFail($role);
        abort_if(in_array($model->slug, ['super-admin', 'customer'], true), 422, 'System roles cannot be edited through this endpoint.');
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:120'], 'permission_ids' => ['sometimes', 'array'], 'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id']]);
        $model->update(['name' => $data['name'] ?? $model->name]);
        if (array_key_exists('permission_ids', $data)) {
            $model->permissions()->sync($data['permission_ids']);
        }
        $this->audit($request, 'role.updated', $model, ['permission_ids' => $data['permission_ids'] ?? null]);

        return response()->json(['data' => $model->fresh()->load('permissions')]);
    }

    public function destroyRole(Request $request, int $role)
    {
        $model = Role::findOrFail($role);
        abort_if(in_array($model->slug, ['super-admin', 'customer'], true), 422, 'System roles cannot be deleted.');
        abort_if($model->users()->exists(), 422, 'Remove assigned users before deleting this role.');
        $this->audit($request, 'role.deleted', $model);
        $model->delete();

        return response()->json(['data' => null, 'message' => 'Role deleted.']);
    }

    public function effectivePermissions(Request $request, int $user)
    {
        $model = User::with('roles.permissions')->findOrFail($user);

        return response()->json(['data' => ['user' => UserResource::make($model), 'permissions' => $model->roles->flatMap->permissions->unique('id')->values()]]);
    }

    public function roleHistory(Request $request, int $role)
    {
        Role::findOrFail($role);

        return response()->json(['data' => AuditLog::with('user')->where('auditable_type', Role::class)->where('auditable_id', $role)->latest()->paginate(min(max((int) $request->query('per_page', 30), 1), 100))]);
    }

    public function store(AdminUserRequest $request)
    {
        $data = $request->validated();
        $roleIds = $data['role_ids'];
        unset($data['role_ids']);
        $roleIds = $this->assertAdministratorRoleIds($request, $roleIds);
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);
        $user->roles()->sync($roleIds);
        $this->audit($request, 'user.created', $user);

        return UserResource::make($user->load('roles'))->response()->setStatusCode(201);
    }

    public function update(AdminUserRequest $request, int $user)
    {
        $model = User::findOrFail($user);
        $data = $request->validated();
        $roleIds = $data['role_ids'];
        unset($data['role_ids']);
        $roleIds = $this->assertAdministratorRoleIds($request, $roleIds);
        if ((int) $request->user()->id === $model->id) {
            abort_if(collect($roleIds)->sort()->values()->all() !== $model->roles()->pluck('roles.id')->sort()->values()->all(), 422, 'You cannot change your own administrator roles.');
            abort_if(($data['status'] ?? $model->status) !== $model->status, 422, 'You cannot change your own account status.');
        }
        $wasSuperAdmin = $model->hasRole('super-admin');
        $willBeSuperAdmin = Role::whereIn('id', $roleIds)->where('slug', 'super-admin')->exists();
        abort_if($wasSuperAdmin && ! $willBeSuperAdmin && User::whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))->count() <= 1, 422, 'The final Super Administrator cannot be removed.');
        abort_if($wasSuperAdmin && ($data['status'] ?? $model->status) !== 'active' && User::whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))->where('status', 'active')->count() <= 1, 422, 'The final active Super Administrator cannot be suspended.');
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $model->update($data);
        $model->roles()->sync($roleIds);
        $this->audit($request, 'user.updated', $model);

        return UserResource::make($model->load('roles'));
    }

    public function destroy(Request $request, int $user)
    {
        abort_if((int) $request->user()->id === $user, 422, 'You cannot delete your own administrator account.');
        $model = User::findOrFail($user);
        abort_if($model->hasRole('super-admin') && User::whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))->count() <= 1, 422, 'The final Super Administrator cannot be deleted.');
        $model->delete();
        $this->audit($request, 'user.deleted', $model);

        return response()->json(['data' => null, 'message' => 'Administrator deleted.']);
    }

    private function audit(Request $request, string $action, Model $model, array $metadata = []): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => $model::class, 'auditable_id' => $model->getKey(), 'action' => $action, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => $metadata]);
    }

    /** @return array<int> */
    private function assertAdministratorRoleIds(Request $request, array $roleIds): array
    {
        $roles = Role::with('permissions')->whereIn('id', $roleIds)->get();
        abort_unless($roles->contains(fn (Role $role) => $role->slug !== 'customer' && $role->permissions->isNotEmpty()), 422, 'Select at least one role with administrator permissions.');
        abort_if($roles->contains(fn (Role $role) => $role->slug === 'super-admin') && ! $request->user()->hasRole('super-admin'), 403, 'Only a Super Administrator can grant the Super Administrator role.');

        // A client/customer account becomes an administrator account when an
        // administrator role is assigned. Do not leave the customer role
        // attached, otherwise the account has two conflicting identity roles.
        return $roles
            ->reject(fn (Role $role) => $role->slug === 'customer')
            ->pluck('id')
            ->values()
            ->all();
    }
}
