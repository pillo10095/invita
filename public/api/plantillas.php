<?php
/**
 * API: Listar plantillas
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Invita\Model\Plantilla;
use Invita\Model\Database;

// Cargar variables de entorno
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::getInstance();
    $plantillaModel = new Plantilla($db);
    
    $categoria = $_GET['categoria'] ?? '';
    $search = $_GET['search'] ?? '';
    $precioMin = $_GET['precio_min'] ?? '';
    $precioMax = $_GET['precio_max'] ?? '';
    
    $filters = [];
    if ($categoria) $filters['categoria'] = $categoria;
    if ($search) $filters['search'] = $search;
    if ($precioMin) $filters['precio_min'] = (float)$precioMin;
    if ($precioMax) $filters['precio_max'] = (float)$precioMax;
    
    $plantillas = $plantillaModel->getActive($filters);
    
    // Formatear respuesta
    $data = array_map(function($p) {
        return [
            'id' => $p['id'],
            'nombre' => $p['nombre'],
            'slug' => $p['slug'],
            'categoria' => $p['categoria'],
            'precio' => (float)$p['precio'],
            'precio_promocional' => $p['precio_promocional'] ? (float)$p['precio_promocional'] : null,
            'preview_img' => $p['imagen_principal'],
            'preview_mobile' => $p['imagen_principal'], // usar la misma por ahora
            'preview_desktop' => $p['imagen_principal'],
            'live_demo_url' => "/plantilla/{$p['slug']}",
            'es_premium' => (bool)$p['precio_promocional'], // simplificado
            'activa' => (bool)$p['activo'],
        ];
    }, $plantillas);
    
    echo json_encode(['ok' => true, 'plantillas' => $data], JSON_UNESCAPED_UNICODE);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}