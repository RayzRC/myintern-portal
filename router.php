<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (strpos($path, '/api/') === 0) {
    require __DIR__ . '/api/api.php';
    exit;
}

$staticFiles = [
    '/' => '/index.html',
    '/index.html' => '/index.html',
    '/app.js' => '/app.js',
    '/styles.css' => '/styles.css',
    '/vendor/vue.global.prod.js' => '/vendor/vue.global.prod.js'
];

if (isset($staticFiles[$path])) {
    return false;
}

http_response_code(404);
echo 'Not Found';
