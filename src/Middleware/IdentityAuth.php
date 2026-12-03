<?php

declare(strict_types=1);

namespace Mostbyte\Auth\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Mostbyte\Auth\Exceptions\InvalidTokenException;
use Mostbyte\Auth\Models\Branch;
use Mostbyte\Auth\Models\Company;
use Mostbyte\Auth\Models\Role;
use Mostbyte\Auth\Models\User;
use Mostbyte\Auth\RoleRestriction;
use Mostbyte\Auth\Traits\LoginUser;
use Throwable;

class IdentityAuth
{
    use LoginUser;

    public static function using(?string $args = null): string
    {
        return static::class . ($args ? ":$args" : '');
    }

    /**
     * Handle an incoming request.
     *
     * @param Request     $request
     * @param Closure     $next
     * @param string|null $args
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next, ?string $args = null): mixed
    {
        $token = $request->header('Authorization');

        try {
            $attributes = $this->prepareAttributesForLogin($token, $args);

            if (!RoleRestriction::allows($request, $attributes)) {
                return RoleRestriction::response();
            }

            $this->login($attributes, $token);
        } catch (InvalidTokenException $e) {
            $this->clearCache($token, $args);

            report($e);

            return response([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        } catch (ConnectionException $e) {
            report($e);

            return response([
                'success' => false,
                'message' => 'Auth service is not responding',
            ], 401);
        } catch (Throwable $e) {
            report($e);

            return response([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        return $next($request);
    }
}
