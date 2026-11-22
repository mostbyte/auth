<?php

declare(strict_types=1);

namespace Mostbyte\Auth\Middleware;

use Closure;
use Illuminate\Http\Request;
use Mostbyte\Auth\RoleRestriction;

/**
 * Разрешает маршрут ролям из restricted_roles: identity.allow:courier или AllowRoles::using('courier').
 * Порядок относительно auth не важен: guard читает и атрибут запроса, и middleware маршрута.
 */
class AllowRoles
{
    public static function using(string ...$roles): string
    {
        return static::class . ':' . implode(',', $roles);
    }

    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $request->attributes->set(RoleRestriction::ATTRIBUTE, RoleRestriction::normalize([
            ...(array)$request->attributes->get(RoleRestriction::ATTRIBUTE, []),
            ...$roles,
        ]));

        return $next($request);
    }
}
