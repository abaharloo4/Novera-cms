<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Ensure .env and APP_KEY exist before middleware bootstrap on fresh installs...
$envFile = __DIR__.'/../.env';
$envExample = __DIR__.'/../.env.example';
if (! is_file($envFile) && is_file($envExample)) {
    @copy($envExample, $envFile);
}
if (is_file($envFile)) {
    $envContent = @file_get_contents($envFile);
    if (is_string($envContent) && preg_match('/^\s*APP_KEY\s*=\s*$/m', $envContent) === 1) {
        $generatedKey = 'base64:'.base64_encode(random_bytes(32));
        $updatedEnv = preg_replace('/^\s*APP_KEY\s*=\s*$/m', 'APP_KEY='.$generatedKey, $envContent, 1);
        if (is_string($updatedEnv)) {
            @file_put_contents($envFile, $updatedEnv);
        }
    }
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
