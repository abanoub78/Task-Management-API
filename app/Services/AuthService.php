<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    /**
     * Register a new tenant + admin user.
     */
    public function register(array $data): array
    {
        // Create tenant
        $tenant = Tenant::create([
            'name' => $data['tenant_name'],
            'slug' => Str::slug($data['tenant_name']) . '-' . Str::random(6),
        ]);

        // Create the first user as admin
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role'      => 'admin',
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'user'   => $user->load('tenant'),
            'token'  => $token,
        ];
    }

    /**
     * Register an additional member under an existing tenant.
     */
    public function registerMember(array $data, Tenant $tenant): array
    {
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'role'      => 'member',
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'user'  => $user->load('tenant'),
            'token' => $token,
        ];
    }

    /**
     * Authenticate an existing user and return token.
     *
     * @throws AuthenticationException
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        // Revoke old tokens for a single-session feel (optional)
        // $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'user'  => $user->load('tenant'),
            'token' => $token,
        ];
    }

    /**
     * Revoke the current user's token (logout).
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
