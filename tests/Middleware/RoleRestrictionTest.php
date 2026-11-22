<?php

namespace MATests\Middleware;

use Illuminate\Support\Facades\Http;
use MATests\TestCase;
use Mostbyte\Auth\Middleware\AllowRoles;
use Mostbyte\Auth\Middleware\IdentityAuth;
use Mostbyte\Auth\Models\Branch;
use Mostbyte\Auth\Models\Company;
use Mostbyte\Auth\Models\Role;
use Mostbyte\Auth\Models\User;

class RoleRestrictionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $router = $this->app['router'];
        $ok = fn() => response()->json(['id' => auth('identity')->user()?->uuid ?? auth()->user()?->uuid]);

        // IdentityAuth
        $router->get('mw/plain', $ok)->middleware(['api', IdentityAuth::class]);
        $router->get('mw/allowed', $ok)->middleware(['api', 'identity.allow:courier', IdentityAuth::class]);
        // разрешение после auth: auth во внешней группе
        $router->middleware(['api', IdentityAuth::class])->group(function () use ($router, $ok) {
            $router->get('mw/inner', $ok)->middleware('identity.allow:courier');
        });

        // auth:identity
        $router->get('guard/plain', $ok)->middleware(['api', 'auth:identity']);
        $router->middleware(['api', 'auth:identity'])->group(function () use ($router, $ok) {
            $router->get('guard/inner', $ok)->middleware(AllowRoles::using('courier'));
            $router->get('guard/other', $ok)->middleware('identity.allow:waiter');
        });
    }

    private function fakeRole(string $name, int $id = 14): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(fn() => Http::response([
            'success' => true,
            'data' => [
                'tokenExpires' => now()->addHours(2)->toISOString(),
                'user' => [
                    ...User::attributes(),
                    'company' => Company::attributes(),
                    'branch' => [...Branch::attributes(), 'company' => Company::attributes()],
                    'role' => [...Role::attributes(), 'id' => $id, 'name' => $name],
                ],
            ],
        ]));
    }

    private function callAs(string $path)
    {
        return $this->getJson($path, ['Authorization' => 'Bearer tok-courier']);
    }

    public function test_courier_is_denied_by_default(): void
    {
        $this->fakeRole('courier');

        foreach (['mw/plain', 'guard/plain', 'guard/other'] as $path) {
            $this->callAs($path)
                ->assertForbidden()
                ->assertExactJson(['success' => false, 'message' => 'role_restricted']);
        }
    }

    public function test_courier_passes_allowed_routes(): void
    {
        $this->fakeRole('courier');

        foreach (['mw/allowed', 'mw/inner', 'guard/inner'] as $path) {
            $this->callAs($path)->assertOk()->assertJson(['id' => User::attributes()['uuid']]);
        }
    }

    public function test_role_name_is_case_insensitive(): void
    {
        $this->fakeRole(' Courier ');

        $this->callAs('guard/plain')->assertForbidden();
        $this->callAs('guard/inner')->assertOk();
    }

    public function test_other_roles_are_not_affected(): void
    {
        $this->fakeRole('owner', 2);

        foreach (['mw/plain', 'mw/allowed', 'guard/plain', 'guard/inner'] as $path) {
            $this->callAs($path)->assertOk();
        }
    }

    public function test_restriction_can_be_disabled(): void
    {
        config(['mostbyte-auth.restricted_roles' => []]);
        $this->fakeRole('courier');

        // auth:identity делает identity гвардом по умолчанию, поэтому IdentityAuth раньше
        $this->callAs('mw/plain')->assertOk();
        $this->callAs('guard/plain')->assertOk();
    }

    public function test_missing_config_key_falls_back_to_courier(): void
    {
        config(['mostbyte-auth' => array_diff_key(config('mostbyte-auth'), ['restricted_roles' => true])]);
        $this->fakeRole('courier');

        $this->callAs('guard/plain')->assertForbidden();
    }

    public function test_invalid_token_is_still_unauthorized(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(fn() => Http::response(['success' => false], 401));

        $this->callAs('guard/inner')->assertUnauthorized();
        $this->callAs('mw/allowed')->assertUnauthorized();
    }
}
