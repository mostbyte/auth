## Mostbyte Auth

#### Mostbyte authorization system from identity service

## Versions

| Laravel   | Auth |
|:----------|:-----|
| < 10.x    | 2.x  |
| 11.x,12.x | 3.x  |

## Installation

To get the latest version of `Mostbyte auth`, simply require the project using [Composer](https://getcomposer.org)

```bash
composer require mostbyte/auth
```

Instead, you may of course manually update your require block and run `composer update` if you so choose:

```json
{
  "require": {
    "mostbyte/auth": "^3.0"
  }
}
```

## Publishing config files

```bash
php artisan vendor:publish --provider="Mostbyte\Auth\AuthServiceProvider"
```

> **Warning**
> `LOCAL_DEVELOPMENT=true` makes every request to the identity service return a fake
> success response, so **any token is accepted as a valid superUser**. The default is
> `false` (since 3.3.3): a service that never sets the variable is secure. Opt in
> explicitly with `LOCAL_DEVELOPMENT=true` in your local `.env` only.

## Using

### Using in routes

```php
use Mostbyte\Auth\Middleware\IdentityAuth;

Route::middleware(IdentityAuth::class)->get("foo", function () {
    return "bar";
});
```

or specify in `App\Http\Kernel.php`

```php
protected $middlewareAliases = [
    // other middlewares...
    "identity" => \Mostbyte\Auth\Middleware\IdentityAuth::class
];
```

and in routes

```php
Route::middleware('identity')->get("foo", function () {
    return "bar";
});
```

### Restricted Roles

Users whose Identity role (`role.name`, case-insensitive) is listed in
`mostbyte-auth.restricted_roles` (default `['courier']`, env `IDENTITY_RESTRICTED_ROLES`,
comma-separated, empty disables) are rejected on every route guarded by `auth:identity`
or `IdentityAuth`:

```json
HTTP 403
{"success": false, "message": "role_restricted"}
```

A route opts in explicitly with the `identity.allow` middleware (alias registered by
the package). Its position relative to the auth middleware does not matter, so it can
be set on an inner group while auth is on an outer one:

```php
use Mostbyte\Auth\Middleware\AllowRoles;

Route::middleware('auth:identity')->group(function () {
    Route::middleware('identity.allow:courier')->get('/courier/orders', ...);
    // or AllowRoles::using('courier')
});
```

If the service published `config/mostbyte-auth.php` before this option existed, the
package default `['courier']` applies; add `restricted_roles` there to change it.
Invalid tokens still get 401; only valid tokens of restricted roles get 403.
