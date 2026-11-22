<?php

declare(strict_types=1);

namespace Mostbyte\Auth;

use Illuminate\Auth\RequestGuard;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Mostbyte\Auth\Middleware\AllowRoles;
use Mostbyte\Auth\Models\Branch;
use Mostbyte\Auth\Models\Company;
use Mostbyte\Auth\Models\Role;
use Mostbyte\Auth\Models\User;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        config([
            'auth.guards.identity' => array_merge([
                'driver' => 'identity',
                'provider' => null,
            ], config('auth.guards.identity', [])),
            'auth.guards.identity-no-domain' => array_merge([
                'driver' => 'identity-no-domain',
                'provider' => null,
            ], config('auth.guards.identity-no-domain', [])),
        ]);

        if (!$this->app->configurationIsCached()) {
            $this->mergeConfigFrom(__DIR__ . "/../config/mostbyte-auth.php", "mostbyte-auth");
        }

        $this->registerHelpers();

        $this->app->singleton('identity', function ($app) {
            return new Identity($app['request']);
        });
    }

    protected function registerHelpers(): void
    {
        foreach (glob(__DIR__ . "/../helpers/*.php") as $helper) {
            require $helper;
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->registerPublishes();
        }
        $this->configureGuard();
        $this->registerFakeResponse();
        $this->app['router']->aliasMiddleware('identity.allow', AllowRoles::class);
    }

    protected function registerPublishes(): void
    {
        $this->publishes([
            __DIR__ . "/../config/mostbyte-auth.php" => config_path("mostbyte-auth.php"),
        ], "config");
    }

    protected function configureGuard(): void
    {
        Auth::resolved(function (Factory $auth) {
            $auth->extend('identity', function ($app, $name, array $config) use ($auth) {
                return tap($this->createGuard($auth, $config), function ($guard) {
                    app()->refresh('request', $guard, 'setRequest');
                });
            });
        });

        Auth::resolved(function (Factory $auth) {
            $auth->extend('identity-no-domain', function ($app, $name, array $config) use ($auth) {
                return tap($this->createGuard($auth, $config, true), function ($guard) {
                    app()->refresh('request', $guard, 'setRequest');
                });
            });
        });
    }

    protected function createGuard(Factory $auth, array $config, bool $no_domain = false): RequestGuard
    {
        return new RequestGuard(
            new Guard(
                $auth,
                $config['provider'],
                $no_domain
            ),
            request(),
            $auth->createUserProvider($config['provider'] ?? null)
        );
    }

    protected function registerFakeResponse(): void
    {
        if (config('mostbyte-auth.local_development')) {
            Http::fake([
                identity("auth/check-token") . "*" => Http::response($this->fakeResponse()),
            ]);
        }
    }

    /**
     * Get a fake response for check token route
     *
     * @return array
     */
    private function fakeResponse(): array
    {
        return [
            "success" => true,
            "message" => "Token is valid!",
            "data" => [
                "token" => app(User::class)->getToken(),
                "refreshToken" => "xsdRkyecDBbCdgchEbAc7X3RKiA3xH2UYzLf3ClW03gvoKrsGFPmYKBZwgWJMD1QSd3TeEiIEyzjtwERv8Sjdw==",
                "tokenExpires" => now()->addHours(2)->toISOString(),
                "user" => [
                    ...User::attributes(),
                    "company" => Company::attributes(),
                    "branch" => [
                        ...Branch::attributes(),
                        'company' => Company::attributes(),
                    ],
                    "role" => Role::attributes(),

                ],
            ],
        ];
    }
}