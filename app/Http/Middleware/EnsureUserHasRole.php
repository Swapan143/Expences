<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request only for the given roles.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_values(array_filter(array_map(
            fn (string $role): ?UserRole => UserRole::tryFrom($role),
            $roles,
        )));

        if ($user === null || ! in_array($user->role, $allowed, true)) {
            abort(403);
        }

        return $next($request);
    }
}
