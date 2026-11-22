<?php

declare(strict_types=1);

namespace Mostbyte\Auth;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Mostbyte\Auth\Exceptions\InvalidTokenException;
use Mostbyte\Auth\Traits\LoginUser;

class Guard
{
    use LoginUser;

    public function __construct(
        protected Factory $auth,
        protected         $provider = null,
        protected bool    $no_domain = false
    ) {}

    public function __invoke(Request $request): ?Models\User
    {
        $token = $this->getTokenFromRequest($request);

        if (!$token) {
            return null;
        }

        $args = $this->no_domain ? 'no-domain' : null;

        try {
            $attributes = $this->prepareAttributesForLogin($token, $args);
        } catch (ConnectionException|InvalidTokenException $e) {
            $this->clearCache($token, $args);
            report($e);

            return null;
        }

        // роль из restricted_roles без разрешения маршрута: 403, а не 401 (токен действителен)
        if (!RoleRestriction::allows($request, $attributes)) {
            throw new HttpResponseException(RoleRestriction::response());
        }

        return $this->getUser($attributes);
    }

    private function getTokenFromRequest(Request $request): ?string
    {
        return $request->bearerToken();
    }
}