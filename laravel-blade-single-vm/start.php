<?php

use Symfony\Component\Console\Input\ArgvInput;

umask(0077);
$storage = getenv('LARAVEL_STORAGE_PATH');
foreach ([
    "$storage/app",
    "$storage/framework/cache/data",
    "$storage/framework/sessions",
    "$storage/framework/views",
    "$storage/logs",
    getenv('UPLOADS_DIR').'/public',
] as $directory) {
    if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
        file_put_contents('php://stderr', "Cannot create directory $directory.\n");
        exit(1);
    }
}

$keyFile = '/data/app-key';
$key = is_file($keyFile) ? file_get_contents($keyFile) : '';
if ($key === false) {
    file_put_contents('php://stderr', "Cannot read $keyFile.\n");
    exit(1);
}
if ($key === '') {
    $key = 'base64:'.base64_encode(random_bytes(32));
    if (file_put_contents($keyFile, $key) === false) {
        file_put_contents('php://stderr', "Cannot write $keyFile.\n");
        exit(1);
    }
}
$key = rtrim($key, "\n");
putenv('APP_KEY='.$key);
$_ENV['APP_KEY'] = $_SERVER['APP_KEY'] = $key;

require __DIR__.'/vendor/autoload.php';
foreach ([['artisan', 'migrate', '--force'], ['artisan', 'optimize']] as $args) {
    $app = require __DIR__.'/bootstrap/app.php';
    $status = $app->handleCommand(new ArgvInput($args));
    if ($status !== 0) {
        exit($status);
    }
}

pcntl_exec('/usr/local/bin/frankenphp', ['run', '--config', '/etc/frankenphp/Caddyfile']);
file_put_contents('php://stderr', "Cannot start FrankenPHP.\n");
exit(1);
