<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        // Return Spatie roles with their attached permissions so the frontend
        // can display the real authorization roles/permissions from the DB.
        //
        // NOTE: We use getPermissionNames() instead of $role->permissions to
        // avoid clashing with the legacy `permissions` text column on the
        // custom roles table.

        $allPermissionCount = SpatiePermission::count();

        // IMPORTANT: we cannot use $role->getPermissionNames() here because
        // the legacy roles table has a text column named `permissions`, which
        // conflicts with Spatie's `permissions` relation and causes
        // "Call to a member function pluck() on null".
        // Instead, we fetch permission names via SpatiePermission->roles.

        $roles = SpatieRole::all()->map(function ($role) use ($allPermissionCount) {
            $permissionNames = SpatiePermission::whereHas('roles', function ($query) use ($role) {
                $query->where('roles.id', $role->id);
            })->pluck('name');

            return [
                'id'                   => $role->id,
                'name'                 => $role->name,
                'description'          => $role->description ?? null,
                'permissions'          => $permissionNames->values(), // array of names
                'has_all_permissions'  => $permissionNames->count() === $allPermissionCount,
            ];
        });

        return response()->json(['data' => $roles]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'nullable|string',
        ]);

        $role = Role::create([
            'user_id' => Auth::id(),
            ...$validated
        ]);

        return response()->json(['data' => $role], 201);
    }

    public function show(Role $role)
    {
        return response()->json(['data' => $role]);
    }

    public function update(Request $request, Role $role)
    {
        $this->authorize('update', $role);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'nullable|string',
        ]);

        $role->update($validated);

        return response()->json(['data' => $role]);
    }

    public function destroy(Role $role)
    {
        $this->authorize('delete', $role);
        $role->delete();

        return response()->json(['message' => 'Rôle supprimé']);
    }
}
