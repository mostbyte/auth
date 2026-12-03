# Mostbyte Auth

Authorization package for Laravel applications using Mostbyte Identity Service.

## Requirements

| Dependency | Version    |
|:-----------|:-----------|
| PHP        | >= 8.4     |
| Laravel    | 11.x, 12.x |

## Version Compatibility

| Laravel Version | Package Version |
|:----------------|:----------------|
| < 10.x          | 2.x             |
| 11.x, 12.x      | 3.x             |

## Installation

Install via [Composer](https://getcomposer.org):

```bash
composer require mostbyte/auth
```

Or add manually to `composer.json`:

```json
{
  "require": {
    "mostbyte/auth": "^3.0"
  }
}
```

Then run:

```bash
composer update
```

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --provider="Mostbyte\Auth\AuthServiceProvider"
```

### Environment Variables

| Variable | Description | Default |
|:---------|:------------|:--------|
| `IDENTITY_BASE_URL` | Identity service URL | `https://auth.mostbyte.uz` |
| `LOCAL_DEVELOPMENT` | Enable mock responses | `false` |
| `IDENTITY_RESTRICTED_ROLES` | Comma-separated role names denied by default (empty disables) | `courier` |

> **Warning**
> `LOCAL_DEVELOPMENT=true` makes every request to the identity service return a fake
> success response, so **any token is accepted as a valid superUser**. It is an
> authorization bypass, not a convenience flag. The default is `false` so that a
> service which never sets the variable is secure; opt in explicitly in your local
> `.env` only.
>
> Changed in **4.3.3** — previously the default was `true`, which meant a deploy that
> forgot to set `LOCAL_DEVELOPMENT=false` ran with authorization disabled. If you are
> upgrading and relied on the old default for local work, add
> `LOCAL_DEVELOPMENT=true` to your local `.env`.

## Usage

### Basic Middleware Usage

```php
use Mostbyte\Auth\Middleware\IdentityAuth;

Route::middleware(IdentityAuth::class)->get('/foo', function () {
    return 'bar';
});
```

### With No-Domain Parameter

```php
use Mostbyte\Auth\Middleware\IdentityAuth;

Route::middleware(IdentityAuth::using('no-domain'))->get('/foo', function () {
    return 'bar';
});
```

### Register as Alias

In `bootstrap/app.php` (Laravel 11+):

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'identity' => \Mostbyte\Auth\Middleware\IdentityAuth::class,
    ]);
})
```

Then use in routes:

```php
Route::middleware('identity')->get('/foo', function () {
    return 'bar';
});
```

### Restricted Roles

Users whose Identity role (`role.name`, case-insensitive) is listed in
`mostbyte-auth.restricted_roles` (default `['courier']`) are rejected on every route
guarded by `auth:identity` or `IdentityAuth`:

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

Invalid tokens still get 401; only valid tokens of restricted roles get 403.

### Accessing Authenticated User

```php
// Get authenticated user
$user = auth()->user();

// Access relationships
$company = auth()->user()->company;
$role = auth()->user()->role;

// Get token
$token = auth()->user()->getToken();
```

## License

MIT
