<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class UserPermissionController extends Controller
{
    /**
     * List all users with their roles and permissions.
     */
    public function index()
    {
        $users = User::all();

        $data = $users->map(function (User $user) {
            return [
                'id'          => $user->id,
                'name'        => $user->name,
                'email'       => $user->email,
                'roles'       => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Get roles/permissions for a specific user, plus all available roles/permissions.
     */
    public function show(User $user)
    {
        return response()->json([
            'data' => [
                'id'                  => $user->id,
                'name'                => $user->name,
                'email'               => $user->email,
                'roles'               => $user->getRoleNames(),
                'permissions'         => $user->getAllPermissions()->pluck('name'),
                'direct_permissions'  => $user->getDirectPermissions()->pluck('name'),
                'permissions_via_roles' => $user->getPermissionsViaRoles()->pluck('name'),
            ],
            'available_roles'       => Role::pluck('name'),
            'available_permissions' => Permission::pluck('name'),
        ]);
    }

    /**
     * Update a user's roles and direct permissions.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles'        => ['sometimes', 'array'],
            'roles.*'      => ['string', 'exists:roles,name'],
            'permissions'  => ['sometimes', 'array'],
            'permissions.*'=> ['string', 'exists:permissions,name'],
        ]);

        if (array_key_exists('roles', $validated)) {
            $user->syncRoles($validated['roles']);
        }

        if (array_key_exists('permissions', $validated)) {
            $user->syncPermissions($validated['permissions']);
        }

        // Return updated state
        return $this->show($user);
    }
}
