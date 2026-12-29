<?php
$root = dirname(__DIR__);
$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri  = rtrim($uri, '/') ?: '/';

$routes = [
    '/'                 => [$root, 'index.php'],
    '/index.php'        => [$root, 'index.php'],
    '/api/order.php'    => [$root . '/api', 'order.php'],
    '/api/order'        => [$root . '/api', 'order.php'],
    '/admin'            => [$root . '/admin', 'index.php'],
    '/admin/index.php'  => [$root . '/admin', 'index.php'],
    '/admin/login.php'  => [$root . '/admin', 'login.php'],
    '/admin/logout.php' => [$root . '/admin', 'logout.php'],
];

if (isset($routes[$uri])) {
    [$dir, $file] = $routes[$uri];
    chdir($dir);
    require $dir . '/' . $file;
    exit;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>404 | Nasi Goreng Captain</title><style>body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:#fcfaf5;color:#1c1916;min-height:100dvh;display:grid;place-items:center;padding:24px;text-align:center}a{color:#c42f25;font-weight:700}</style></head><body><div><h1>Halaman tidak ditemukan</h1><p>Tautan yang kamu tuju tidak tersedia.</p><p><a href="/">Kembali ke menu</a></p></div></body></html>';
