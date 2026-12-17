<?php

namespace App\Livewire\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RoutePermissionSynchronizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\PermissionRegistrar;

#[Layout('layouts.back-office')]
class RoleManager extends Component
{
    use WithPagination;

    public string $activeTab = 'roles'; // 'roles', 'matrix', 'permissions', 'users'

    public string $flashMessage = '';

    public string $flashType = 'success';

    // Role state
    public string $roleSearch = '';

    public bool $showRoleModal = false;

    #[Locked]
    public ?int $roleIdBeingEdited = null;

    public string $roleName = '';

    // Permission state
    public string $permissionSearch = '';

    public string $permissionGroupFilter = '';

    public bool $showPermissionModal = false;

    public string $permissionName = '';

    public string $permissionGroup = '';

    // Matrix state
    #[Locked]
    public ?int $selectedRoleId = null;

    /** @var array<int, string> */
    #[Locked]
    public array $selectedPermissions = [];

    public string $matrixSearch = '';

    // User management state
    public string $userSearch = '';

    public string $userRoleFilter = '';

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'roleName' => ['required', 'string', 'min:2', 'max:50'],
            'permissionName' => ['required', 'string', 'min:3', 'max:100'],
            'permissionGroup' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Roles the application depends on by name; they cannot be renamed or deleted.
     */
    public const PROTECTED_ROLES = ['admin', 'artist', 'customer'];

    /**
     * Livewire update requests do not re-run the route's permission middleware,
     * so every entry point checks its own ability.
     */
    protected function authorizeAbility(string $ability): void
    {
        abort_unless(Auth::user()?->can($ability), 403);
    }

    protected function authorizeAdminOnly(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAbility('roles.view');

        $firstRole = Role::first();
        if ($firstRole) {
            $this->selectRoleForMatrix($firstRole->id);
        }
    }

    public function setTab(string $tab): void
    {
        $this->authorizeAbility('roles.view');

        $this->activeTab = $tab;
        $this->resetPage();
    }

    // --- Role Management ---

    public function openCreateRoleModal(): void
    {
        $this->authorizeAbility('roles.create');

        $this->resetValidation();
        $this->roleIdBeingEdited = null;
        $this->roleName = '';
        $this->showRoleModal = true;
    }

    public function openEditRoleModal(int $id): void
    {
        $this->authorizeAbility('roles.edit');

        $this->resetValidation();
        $role = Role::findOrFail($id);
        $this->roleIdBeingEdited = $role->id;
        $this->roleName = $role->name;
        $this->showRoleModal = true;
    }

    public function saveRole(): void
    {
        $this->authorizeAbility($this->roleIdBeingEdited ? 'roles.edit' : 'roles.create');

        $this->validate([
            'roleName' => [
                'required',
                'string',
                'min:2',
                'max:50',
                Rule::unique('roles', 'name')->ignore($this->roleIdBeingEdited),
            ],
        ]);

        $normalizedName = strtolower(trim($this->roleName));

        if ($this->roleIdBeingEdited) {
            $role = Role::findOrFail($this->roleIdBeingEdited);

            if (in_array($role->name, self::PROTECTED_ROLES, true) && $normalizedName !== $role->name) {
                $this->notify("The '{$role->name}' role cannot be renamed.", 'error');
                $this->showRoleModal = false;

                return;
            }

            $role->update(['name' => $normalizedName]);

            $this->notify("Role '{$normalizedName}' updated successfully.");
        } else {
            $role = Role::create([
                'name' => $normalizedName,
                'guard_name' => 'web',
            ]);

            $this->notify("Role '{$role->name}' created successfully.");
        }

        $this->showRoleModal = false;
        $this->roleName = '';
        $this->roleIdBeingEdited = null;
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function deleteRole(int $id): void
    {
        $this->authorizeAbility('roles.delete');

        $role = Role::findOrFail($id);

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            $this->notify("The '{$role->name}' role cannot be deleted.", 'error');

            return;
        }

        $assignedUsersCount = $role->users()->count();
        if ($assignedUsersCount > 0) {
            $this->notify("Cannot delete role '{$role->name}' because it is assigned to {$assignedUsersCount} user(s).", 'error');

            return;
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($this->selectedRoleId === $id) {
            $this->selectedRoleId = Role::first()?->id;
            if ($this->selectedRoleId) {
                $this->selectRoleForMatrix($this->selectedRoleId);
            }
        }

        $this->notify('Role deleted successfully.');
    }

    // --- Role Permissions Matrix ---

    public function selectRoleForMatrix(int $roleId): void
    {
        $this->authorizeAbility('roles.view');

        $this->selectedRoleId = $roleId;
        $role = Role::find($roleId);
        if ($role) {
            $this->selectedPermissions = $role->permissions()->pluck('name')->toArray();
        } else {
            $this->selectedPermissions = [];
        }
    }

    public function togglePermission(string $permissionName): void
    {
        $this->authorizeAbility('roles.assign-permissions');

        if (in_array($permissionName, $this->selectedPermissions)) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, [$permissionName]));
        } else {
            $this->selectedPermissions[] = $permissionName;
        }

        $this->saveRolePermissions();
    }

    public function toggleGroup(string $groupName): void
    {
        $this->authorizeAbility('roles.assign-permissions');

        if (! $this->selectedRoleId) {
            return;
        }

        $groupPermissions = Permission::all()
            ->filter(fn (Permission $p) => $p->group_display === $groupName)
            ->pluck('name')
            ->toArray();

        $allChecked = count(array_intersect($groupPermissions, $this->selectedPermissions)) === count($groupPermissions);

        if ($allChecked) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $groupPermissions));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $groupPermissions)));
        }

        $this->saveRolePermissions();
    }

    public function saveRolePermissions(): void
    {
        if (! $this->selectedRoleId) {
            return;
        }

        $this->authorizeAbility('roles.assign-permissions');

        $role = Role::findOrFail($this->selectedRoleId);

        // Only an admin may change what the admin role (and thus every admin) can do.
        if ($role->name === 'admin') {
            $this->authorizeAdminOnly();
        }

        $role->syncPermissions($this->selectedPermissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->notify("Permissions for role '{$role->name}' updated.");
    }

    // --- Permission Management ---

    public function openCreatePermissionModal(): void
    {
        $this->authorizeAbility('permissions.create');

        $this->resetValidation();
        $this->permissionName = '';
        $this->permissionGroup = '';
        $this->showPermissionModal = true;
    }

    public function syncRoutes(RoutePermissionSynchronizer $synchronizer): void
    {
        $this->authorizeAbility('permissions.create');

        $result = $synchronizer->sync();
        $count = count($result['created']);

        if ($count > 0) {
            $this->notify("Successfully synced {$count} new permission(s) from application routes.");
        } else {
            $this->notify('All route permissions are already up to date.', 'info');
        }

        $this->resetPage();
    }

    public function savePermission(): void
    {
        $this->authorizeAbility('permissions.create');

        $this->validate([
            'permissionName' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('permissions', 'name'),
            ],
            'permissionGroup' => ['nullable', 'string', 'max:50'],
        ]);

        $normalizedName = strtolower(trim($this->permissionName));
        $group = ! empty($this->permissionGroup) ? trim($this->permissionGroup) : null;

        Permission::create([
            'name' => $normalizedName,
            'guard_name' => 'web',
            'group_name' => $group,
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->showPermissionModal = false;
        $this->permissionName = '';
        $this->permissionGroup = '';
        $this->notify("Permission '{$normalizedName}' created successfully.");
    }

    public function deletePermission(int $id): void
    {
        $this->authorizeAbility('permissions.delete');

        $permission = Permission::findOrFail($id);
        $permission->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Refresh selected permissions array if open in matrix
        $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, [$permission->name]));

        $this->notify('Permission deleted successfully.');
    }

    // --- User Roles Assignment ---

    public function updateUserRole(int $userId, ?int $roleId): void
    {
        $this->authorizeAbility('users.assign-role');

        $actor = Auth::user();
        $user = User::findOrFail($userId);
        $role = $roleId ? Role::findOrFail($roleId) : null;

        if ($user->is($actor)) {
            $this->notify('You cannot change your own role.', 'error');

            return;
        }

        // Granting or removing admin is itself an admin-only operation.
        if ($role?->name === 'admin' || $user->hasRole('admin')) {
            $this->authorizeAdminOnly();
        }

        if ($user->hasRole('admin') && $role?->name !== 'admin' && User::role('admin')->count() <= 1) {
            $this->notify('The last administrator cannot lose the admin role.', 'error');

            return;
        }

        $user->syncRoles($role ? [$role] : []);

        $roleName = $role->name ?? 'No role';
        $this->notify("User '{$user->name}' role updated to '{$roleName}'.");
    }

    // --- Utilities ---

    public function notify(string $message, string $type = 'success'): void
    {
        $this->flashMessage = $message;
        $this->flashType = $type;
    }

    public function clearNotification(): void
    {
        $this->flashMessage = '';
    }

    public function render(): View
    {
        $this->authorizeAbility('roles.view');

        $rolesQuery = Role::withCount('assignedUsers', 'permissions')
            ->when($this->roleSearch, fn ($q) => $q->where('name', 'like', "%{$this->roleSearch}%"));

        $roles = $rolesQuery->get();

        $allPermissions = Permission::when($this->permissionSearch, fn ($q) => $q->where('name', 'like', "%{$this->permissionSearch}%"))
            ->when($this->permissionGroupFilter, fn ($q) => $q->where('group_name', $this->permissionGroupFilter))
            ->get();

        $groupedPermissions = Permission::when($this->matrixSearch, fn ($q) => $q->where('name', 'like', "%{$this->matrixSearch}%"))
            ->get()
            ->groupBy(fn (Permission $p) => $p->group_display);

        $availableGroups = Permission::whereNotNull('group_name')
            ->distinct()
            ->pluck('group_name')
            ->toArray();

        $users = User::with('roles')
            ->when($this->userSearch, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', "%{$this->userSearch}%")
                        ->orWhere('email', 'like', "%{$this->userSearch}%");
                });
            })
            ->when($this->userRoleFilter, function ($q) {
                if ($this->userRoleFilter === 'none') {
                    $q->doesntHave('roles');
                } else {
                    $q->whereHas('roles', fn ($r) => $r->where('roles.id', $this->userRoleFilter));
                }
            })
            ->paginate(15);

        return view('livewire.admin.role-manager', [
            'roles' => $roles,
            'allRoles' => Role::all(),
            'allPermissions' => $allPermissions,
            'groupedPermissions' => $groupedPermissions,
            'availableGroups' => $availableGroups,
            'users' => $users,
            'selectedRole' => $this->selectedRoleId ? Role::find($this->selectedRoleId) : null,
        ]);
    }
}
