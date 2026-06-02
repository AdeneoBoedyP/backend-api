<?php

namespace App\Http\Middleware;

use App\Services\OwnerContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwner
{
    public function __construct(
        private readonly OwnerContextService $ownerContext,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
                'data' => [],
            ], 401);
        }

        try {
            $this->ownerContext->requireOwner($user);
        } catch (\RuntimeException $exception) {
            $status = $exception->getCode() >= 400 ? $exception->getCode() : 403;

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => [],
            ], $status);
        }

        return $next($request);
    }
}
