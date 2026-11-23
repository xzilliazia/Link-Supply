<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtTokenService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AuthenticateJwt
{
    public function __construct(private readonly JwtTokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return $this->unauthorized();
        }

        try {
            $payload = $this->tokens->decode($token);
        } catch (Throwable) {
            return $this->unauthorized();
        }

        $user = User::query()->find($payload->sub);

        if ($user === null) {
            return $this->unauthorized();
        }

        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('jwt_token', $token);
        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated.',
        ], 401);
    }
}
