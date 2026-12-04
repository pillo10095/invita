<?php
/**
 * Router simplificado para PHP built-in server
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = urldecode($uri);

// Reportar errores
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Archivos estáticos - servir directamente
$staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'woff', 'woff2', 'ttf', 'eot', 'ico', 'map', 'woff2'];
$extension = pathinfo($uri, PATHINFO_EXTENSION);
if (in_array(strtolower($extension), $staticExtensions)) {
    $file = __DIR__ . '/public' . $uri;
    if (file_exists($file)) {
        return false; // Servir archivo estático directamente
    }
}

// Rutas que requieren index.php (frontend SPA)
$frontendRoutes = [
    '/',
    '/login.php',
    '/registro.php',
    '/invitacion.php',
    '/subir_foto.php',
    '/crear_preferencia.php',
];

// Rutas que empiezan con estos prefijos
$frontendPrefixes = [
    '/cliente/',
    '/admin/',
    '/plantilla/',
];

$isFrontend = in_array($uri, $frontendRoutes) || 
              (str_starts_with($uri, '/cliente/') || str_starts_with($uri, '/admin/') || str_starts_with($uri, '/plantilla/'));

if ($isFrontend) {
    require __DIR__ . '/public/app.php';
    exit;
}

// Rutas API
$apiRoutes = [
    '/api/plantillas' => '/public/api/plantillas.php',
    '/api/plantillas/' => '/public/api/plantillas.php',
    '/api/auth/login.php' => '/public/api/auth/login.php',
    '/api/auth/register.php' => '/public/api/auth/register.php',
    '/api/auth/logout.php' => '/public/api/auth/logout.php',
    '/api/auth/me.php' => '/public/api/auth/me.php',
    '/api/rsvp.php' => '/public/api/rsvp.php',
    '/api/invitado/verificar.php' => '/public/api/invitado/verificar.php',
    '/cliente/api/eventos' => '/public/cliente/api/eventos/index.php',
    '/cliente/api/eventos/' => '/public/cliente/api/eventos/index.php',
    '/cliente/api/invitados' => '/public/cliente/api/invitados/index.php',
    '/cliente/api/invitados/' => '/public/cliente/api/invitados/index.php',
    '/cliente/api/fotos' => '/public/cliente/api/fotos/index.php',
    '/cliente/api/fotos/' => '/public/cliente/api/fotos/index.php',
];

foreach ($apiRoutes as $route => $file) {
    if (str_starts_with($uri, $route)) {
        $fullPath = __DIR__ . $file;
        if (file_exists($fullPath)) {
            $queryString = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
            if ($queryString) {
                parse_str($queryString, $_GET);
            }
            require __DIR__ . $file;
            exit;
        }
    }
}

// 404
http_response_code(404);
echo 'Not Found: ' . htmlspecialchars($uri);