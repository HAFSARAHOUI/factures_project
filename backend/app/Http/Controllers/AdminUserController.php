<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role as SpatieRole;

class AdminUserController extends Controller
{
    /**
     * Create a new application user and assign roles.
     * Only callable by admins (protected by middleware in routes).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role'     => ['nullable', 'string'], // Spatie role name
        ]);

        // Map frontend role (Spatie) to legacy enum column on users table
        $dbRole = match ($validated['role'] ?? null) {
            'admin'      => 'administrateur',
            'comptable'  => 'comptable',
            'utilisateur', null => 'utilisateur',
            default      => 'utilisateur',
        };

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => $dbRole,
        ]);

        if (!empty($validated['role'])) {
            // Ensure the Spatie role exists for the given guard
            SpatieRole::firstOrCreate([
                'name'       => $validated['role'],
                'guard_name' => 'web',
            ]);

            $user->syncRoles([$validated['role']]);
        }

        return response()->json([
            'message' => 'User created successfully',
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
        ], 201);
    }
}
