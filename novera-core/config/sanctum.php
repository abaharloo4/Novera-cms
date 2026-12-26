<?php

use Illuminate\Routing\Middleware\SubstituteBindings;

return [

    /*
    |--------------------------------------------------------------------------
    | Sanctum Stateguard
    |--------------------------------------------------------------------------
    |
    | This "stateful" configuration defines which domains may authenticate
    | using Sanctum's stateful token guard. These domains should be your
    | frontend application URLs that need to authenticate via cookies.
    |
    */

    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,127.0.0.1')),

    /*
    |--------------------------------------------------------------------------
    | API Guard Middleware
    |--------------------------------------------------------------------------
    |
    | This middleware protects your API routes. By default it uses the `throttle`
    | middleware to limit requests. You may add any additional middleware you
    | wish to run against your API / Sanctum authentication guard.
    |
    */

    'middleware' => [
        'bindings',
        'throttle:api',
        SubstituteBindings::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Expiration Minutes
    |--------------------------------------------------------------------------
    |
    | This value controls the number of minutes that an issued token should be
    | considered valid before it must be re-authenticated by the user.
    |
    */

    'expiration' => env('SANCTUM_EXPIRATION', 525600),

    /*
    |--------------------------------------------------------------------------
    | Token Prefix
    |--------------------------------------------------------------------------
    |
    | This value controls the prefix applied to the plain-text token value
    | that is displayed to the user when they create a new personal access
    | token. This prefix is only used for display purposes.
    |
    */

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'nvr_'),

];
