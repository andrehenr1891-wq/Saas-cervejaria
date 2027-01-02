<?php

// Entrypoint serverless da Vercel: redireciona caches e storage graváveis para /tmp.
foreach ([
    '/tmp/bootstrap',
    '/tmp/views',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

foreach ([
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/services.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/packages.php',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/config.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/routes-v7.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/events.php',
] as $key => $val) {
    putenv("{$key}={$val}");
    $_ENV[$key] = $val;
    $_SERVER[$key] = $val;
}

// Se uma integração Postgres/Neon/Supabase da Vercel injetar POSTGRES_URL/DATABASE_URL sem DB_HOST manual:
$pgUrl = getenv('POSTGRES_URL') ?: getenv('DATABASE_URL');
if (!getenv('DB_HOST') && $pgUrl && str_starts_with($pgUrl, 'postgres')) {
    foreach (['DB_CONNECTION' => 'pgsql', 'DB_URL' => $pgUrl] as $k => $v) {
        putenv("{$k}={$v}");
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }
}

// Garante que o Symfony/Laravel não trate /api como baseUrl em rotas /api/* na Vercel.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';
