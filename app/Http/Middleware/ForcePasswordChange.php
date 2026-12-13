<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /** @var array<int, string> */
    protected array $allowedRoutes = [
        'security.edit',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'verification.notice',
        'verification.send',
        'verification.verify',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->mustChangePassword()) {
            return $next($request);
        }

        if ($request->routeIs(...$this->allowedRoutes)) {
            return $next($request);
        }

        return redirect()
            ->route('security.edit')
            ->with('status', 'must-change-password');
    }
}
