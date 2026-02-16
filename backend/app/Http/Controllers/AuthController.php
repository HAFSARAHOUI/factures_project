<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role'     => 'sometimes|string|in:administrateur,utilisateur,comptable', // validate role
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role ?? 'utilisateur', // default role
        ]);

        $token = $user->createToken('user-token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user'    => $user,
            'token'   => $token
        ], 201);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        // delete old tokens (optional but recommended)
        $user->tokens()->delete();

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully',
            'user'    => $user,
            'token'   => $token
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    /**
     * Return current user's roles and permissions using Spatie helpers.
     */
    public function myRolesAndPermissions(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'user' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
            // All effective permissions (direct + via roles)
            'permissions' => $user->getAllPermissions()->pluck('name'),
            // All role names
            'roles'       => $user->getRoleNames(),
        ]);
    }

    /**
     * Example: edit an article with explicit permission and role checks.
     * This demonstrates how to use Spatie roles/permissions on the auth user.
     */
    public function editArticle(Article $article)
    {
        $user = auth()->user();

        // Check permission
        if (! $user->can('edit articles')) {
            abort(403, 'Unauthorized action.');
        }

        // Alternative syntax using the gate/authorization system
        // (Requires a corresponding policy/ability to be defined.)
        // $this->authorize('edit articles');

        // Example role checks
        if ($user->hasRole('admin')) {
            // Admin specific logic
        }

        if ($user->hasAnyRole(['admin', 'editor'])) {
            // Has at least one of the roles
        }

        if ($user->hasAllRoles(['admin', 'writer'])) {
            // Has all specified roles
        }

        // In a web app this would return a view; in API, return JSON instead.
        return response()->json([
            'message' => 'User is allowed to edit this article.',
            'article' => $article,
        ]);
    }
}
