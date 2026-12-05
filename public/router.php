<?php
/**
 * Router para PHP built-in server (desde public/)
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = urldecode($uri);

// Reportar errores
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Archivos estáticos - servir directamente
$staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'woff', 'woff2', 'ttf', 'eot', 'ico', 'map'];
$extension = pathinfo($uri, PATHINFO_EXTENSION);
if (in_array(strtolower($extension), $staticExtensions)) {
    return false; // Servir archivo estático directamente
}

// Rutas API
$apiRoutes = [
    '/api/plantillas' => 'api/plantillas.php',
    '/api/plantillas/' => 'api/plantillas.php',
    '/api/auth/login.php' => 'api/auth/login.php',
    '/api/auth/register.php' => 'api/auth/register.php',
    '/api/auth/logout.php' => 'api/auth/logout.php',
    '/api/auth/me.php' => 'api/auth/me.php',
    '/api/rsvp.php' => 'api/rsvp.php',
    '/api/invitado/verificar.php' => 'api/invitado/verificar.php',
    '/cliente/api/eventos' => 'cliente/api/eventos/index.php',
    '/cliente/api/eventos/' => 'cliente/api/eventos/index.php',
    '/cliente/api/invitados' => 'cliente/api/invitados/index.php',
    '/cliente/api/invitados/' => 'cliente/api/invitados/index.php',
    '/cliente/api/fotos' => 'cliente/api/fotos/index.php',
    '/cliente/api/fotos/' => 'cliente/api/fotos/index.php',
    '/webhook/mercadopago' => 'webhook/mercadopago.php',
    '/webhook/mercadopago.php' => 'webhook/mercadopago.php',
];

foreach ($apiRoutes as $route => $file) {
    if (str_starts_with($uri, $route)) {
        $fullPath = __DIR__ . '/' . $file;
        if (file_exists($fullPath)) {
            $queryString = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
            if ($queryString) {
                parse_str($queryString, $_GET);
            }
            require $fullPath;
            exit;
        }
    }
}

// Rutas frontend (SPA-like)
$frontendRoutes = [
    '/' => 'app.php',
    '/login.php' => 'login.php',
    '/registro.php' => 'registro.php',
    '/invitacion.php' => 'invitacion.php',
    '/subir_foto.php' => 'subir_foto.php',
    '/crear_preferencia.php' => 'crear_preferencia.php',
    '/logout.php' => 'logout.php',
    '/login.php' => 'login.php',
    '/registro.php' => 'registro.php',
];

// Rutas con prefijos
$frontendPrefixes = [
    '/cliente/',
    '/admin/',
];

$isFrontend = isset($frontendRoutes[$uri]) || 
              str_starts_with($uri, '/cliente/') || 
              str_starts_with($uri, '/admin/');

// Rutas específicas para plantilla (detail page)
if (preg_match('#^/plantilla/([^/]+)$#', $uri, $matches)) {
    $_GET['slug'] = $matches[1];
    $filePath = __DIR__ . DIRECTORY_SEPARATOR . 'plantilla.php';
    require $filePath;
    exit;
}

// Rutas específicas para editar evento (cliente)
if (preg_match('#^/cliente/evento/(\d+)/editar\.php$#', $uri, $matches)) {
    $_GET['id'] = $matches[1];
    $filePath = __DIR__ . DIRECTORY_SEPARATOR . 'cliente' . DIRECTORY_SEPARATOR . 'evento' . DIRECTORY_SEPARATOR . 'editar.php';
    require $filePath;
    exit;
}

if ($isFrontend) {
    $file = $frontendRoutes[$uri] ?? null;
    if (!$file) {
        // Try to serve the actual file for /cliente/ and /admin/ routes
        // Normalize path separators for Windows
        $filePath = __DIR__ . DIRECTORY_SEPARATOR . ltrim($uri, '/');
        $filePath = str_replace('/', DIRECTORY_SEPARATOR, $filePath);
        
        // If it's a directory, try index.php
        if (is_dir($filePath)) {
            $filePath = $filePath . DIRECTORY_SEPARATOR . 'index.php';
        }
        
        if (file_exists($filePath) && pathinfo($filePath, PATHINFO_EXTENSION) === 'php') {
            require $filePath;
            exit;
        }
        // Default to home page instead of non-existent index.php
        header('Location: /');
        exit;
    }
    require $file;
    exit;
}

// 404
http_response_code(404);
echo 'Not Found: ' . htmlspecialchars($uri);