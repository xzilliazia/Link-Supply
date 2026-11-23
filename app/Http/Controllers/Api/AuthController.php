<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class AuthController extends Controller
{
    public function login(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials are incorrect.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                ...$tokens->issue((int) $user->getKey()),
                'user' => $this->userData($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['user' => $this->userData($request->user())],
        ]);
    }

    public function refresh(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $tokens->revoke($request->attributes->get('jwt_payload'));

        return response()->json([
            'success' => true,
            'message' => 'Token refreshed.',
            'data' => $tokens->issue((int) $request->user()->getKey()),
        ]);
    }

    public function logout(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $tokens->revoke($request->attributes->get('jwt_payload'));

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /** @return array{id: int|string, name: string, email: string} */
    private function userData(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
