<?php
return [
    /*
    |----------------------------------------------
    | This is identity service API configurations
    |----------------------------------------------
    |
     */
    'identity' => [
        /*
        |-----------------------------------------
        | Identity service base url
        |-----------------------------------------
        |
        |
         */
        'base_url' => env('IDENTITY_BASE_URL', 'https://auth.mostbyte.uz'),

        /*
        |-----------------------------------------
        | API version
        |-----------------------------------------
         */
        'version' => 'v1',

        /*
        |-----------------------------------------
        | Headers
        |-----------------------------------------
        |
         */
        'headers' => [
            'Accept' => 'application/json',
        ],
    ],

    /*
     |--------------------------------------------
     | Guard
     |--------------------------------------------
     |
     | Authorization guard
     |
     */
    'guard' => ['identity'],

    /*
    |---------------------------------------------
    | Authorization duration time
    |---------------------------------------------
    |
    | Authorization duration time in seconds, in default it is 2 hours, given in seconds
    |
     */
    'ttl' => 60 * 60 * 2,

    /*
    |----------------------------------------------
    | Local development
    |----------------------------------------------
    |
    | If local development is "true", all auth check requests are answered with
    | fake responses — every token is accepted as a valid superUser. Because that
    | is a full authorization bypass, the default is "false": a service that never
    | sets LOCAL_DEVELOPMENT stays secure. Opt in explicitly with
    | LOCAL_DEVELOPMENT=true in your local .env, and never in a deployed .env.
    |
     */
    'local_development' => env('LOCAL_DEVELOPMENT', false),

    /*
    |----------------------------------------------
    | Restricted roles
    |----------------------------------------------
    |
    | Identity role names (role.name, case-insensitive) that are denied by default.
    | A user with such a role gets 403 "role_restricted" on every route guarded by
    | auth:identity or IdentityAuth, unless the route explicitly allows the role:
    | Route::middleware(['identity.allow:courier', 'auth:identity']).
    | Override with IDENTITY_RESTRICTED_ROLES (comma-separated, empty to disable).
    |
     */
    'restricted_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string)env('IDENTITY_RESTRICTED_ROLES', 'courier'))
    ))),
];