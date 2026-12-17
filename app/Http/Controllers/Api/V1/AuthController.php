<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DriverResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function driverLogin(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:120'],
        ]);

        $user = User::query()->where('email', strtolower($credentials['email']))->first();
        $hasDriverRole = $user?->memberships()
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('slug', 'driver'))
            ->exists() ?? false;

        if (! $user || ! Hash::check($credentials['password'], $user->password)
            || $user->status !== 'active' || $user->account_locked || ! $hasDriverRole) {
            throw ValidationException::withMessages(['email' => ['The provided driver credentials are incorrect.']]);
        }

        $driver = $user->driverProfiles()
            ->where('status', 'active')
            ->with(['agency:id,name,phone', 'region:id,name'])
            ->first();

        if (! $driver) {
            throw ValidationException::withMessages(['email' => ['This account does not have an active driver profile.']]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($credentials['device_name'] ?? 'KasiEV Driver App');

        return response()->json([
            'message' => 'Driver signed in successfully.',
            'data' => [
                'token' => $token->plainTextToken,
                'user' => ['id' => $user->getKey(), 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone],
                'driver' => new DriverResource($driver),
            ],
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:120'],
        ]);

        $user = User::query()->where('email', strtolower($credentials['email']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || $user->status !== 'active' || $user->account_locked) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }

        $memberships = $user->memberships()
            ->where('status', 'active')
            ->with(['organisation:id,name,slug', 'agency:id,name', 'roles:id,name,slug', 'roles.permissions:id,code'])
            ->get();

        if ($memberships->isEmpty()) {
            throw ValidationException::withMessages(['email' => ['This account does not have an active role.']]);
        }

        $permissions = $memberships->flatMap(fn ($m) => $m->roles->flatMap(fn ($r) => $r->permissions->pluck('code')))->unique()->values()->all();

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken($credentials['device_name'] ?? 'KasiEV app');

        return response()->json([
            'message' => 'Signed in successfully.',
            'data' => [
                'token' => $token->plainTextToken,
                'user' => [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'permissions' => $permissions,
                    'memberships' => $memberships->map(fn ($membership): array => [
                        'organisation' => $membership->organisation,
                        'agency' => $membership->agency,
                        'roles' => $membership->roles->map(fn ($role): array => [
                            'id' => $role->getKey(),
                            'name' => $role->name,
                            'slug' => $role->slug,
                        ]),
                    ]),
                ],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('memberships.organisation:id,name,slug', 'memberships.agency:id,name', 'memberships.roles:id,name,slug', 'memberships.roles.permissions:id,code');
        $permissions = $user->memberships->where('status', 'active')
            ->flatMap(fn ($m) => $m->roles->flatMap(fn ($r) => $r->permissions->pluck('code')))
            ->unique()->values()->all();
        $user->setAttribute('permissions', $permissions);

        return response()->json(['data' => $user]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out successfully.']);
    }
}
