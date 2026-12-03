<?php

declare(strict_types=1);

namespace Mostbyte\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Mostbyte\Auth\Middleware\AllowRoles;
use Symfony\Component\HttpFoundation\Response;

/**
 * Запрет по умолчанию для ролей из mostbyte-auth.restricted_roles:
 * такой пользователь проходит аутентификацию только на маршрутах с AllowRoles (identity.allow:<роль>).
 */
final class RoleRestriction
{
    public const DEFAULT_ROLES = ['courier'];

    /** Атрибут запроса, который ставит AllowRoles */
    public const ATTRIBUTE = 'mostbyte-auth.allowed_roles';

    public const MESSAGE = 'role_restricted';

    /**
     * @return string[] имена ролей в нижнем регистре
     */
    public static function restrictedRoles(): array
    {
        // ключа может не быть в опубликованном конфиге сервиса: тогда действует значение по умолчанию
        $roles = config('mostbyte-auth.restricted_roles', self::DEFAULT_ROLES);

        return self::normalize(is_string($roles) ? explode(',', $roles) : (array)$roles);
    }

    /**
     * Пропустить ли пользователя с этими атрибутами check-token на текущий маршрут
     */
    public static function allows(Request $request, array $attributes): bool
    {
        $role = mb_strtolower(trim((string)Arr::get($attributes, 'role.name', '')));

        if ($role === '' || !in_array($role, self::restrictedRoles(), true)) {
            return true;
        }

        return in_array($role, self::allowedRoles($request), true);
    }

    public static function response(): Response
    {
        return response([
            'success' => false,
            'message' => self::MESSAGE,
        ], 403);
    }

    /**
     * Разрешения маршрута: атрибут от уже отработавшего AllowRoles и список middleware маршрута.
     * Второе нужно, когда auth стоит во внешней группе и выполняется раньше AllowRoles.
     *
     * @return string[]
     */
    private static function allowedRoles(Request $request): array
    {
        $roles = (array)$request->attributes->get(self::ATTRIBUTE, []);

        $route = $request->route();

        if ($route instanceof Route) {
            $prefix = AllowRoles::class . ':';

            foreach (app('router')->gatherRouteMiddleware($route) as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, $prefix)) {
                    array_push($roles, ...explode(',', substr($middleware, strlen($prefix))));
                }
            }
        }

        return self::normalize($roles);
    }

    /**
     * @return string[]
     */
    public static function normalize(array $roles): array
    {
        return array_values(array_filter(array_map(
            fn($role) => mb_strtolower(trim((string)$role)),
            $roles
        ), fn(string $role) => $role !== ''));
    }
}
