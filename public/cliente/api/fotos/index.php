<?php
/**
 * API: Gestión de fotos
 */

require_once __DIR__ . '/../../../../vendor/autoload.php';

use Invita\Model\FotoEvento;
use Invita\Model\Evento;
use Invita\Controller\AuthController;
use Invita\Service\ImageService;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../');
$dotenv->load();

header('Content-Type: application/json; charset=utf-8');

session_start();
$usuario = AuthController::requireAuth();
if (!$usuario) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autenticado']);
    exit;
}

$eventoId = (int)($_GET['evento'] ?? 0);
$evento = Evento::find($eventoId);

if (!$evento || $evento->usuario_id !== $usuario->id) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $fotos = FotoEvento::findByEvento($eventoId);
    $data = array_map(function ($f) {
        $urls = $f->responsiveUrls();
        return [
            'id' => $f->id,
            'orden' => $f->orden,
            'url_original' => $urls['original'],
            'url_800w' => $urls['800w'],
            'url_400w' => $urls['400w'],
            'url_thumb' => $urls['thumb'],
            'alt' => $f->alt_text,
            'titulo' => $f->titulo,
            'descripcion' => $f->descripcion,
            'es_portada' => (bool)$f->es_portada,
            'tipo' => $f->tipo,
            'subido_por' => $f->subido_por,
            'invitado_id' => $f->invitado_id,
            'tamano_bytes' => $f->tamano_bytes,
            'dimensiones' => $f->dimensiones,
            'fecha' => $f->creado_en,
        ];
    }, $fotos);
    
    echo json_encode(['ok' => true, 'fotos' => $data], JSON_UNESCAPED_UNICODE);
    
} elseif ($method === 'POST') {
    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Archivo no válido']);
        exit;
    }
    
    try {
        $imageService = new ImageService(
            __DIR__ . '/../../../public',
            ''
        );
        
        $result = $imageService->procesarSubida($_FILES['archivo'], $eventoId);
        
        $foto = FotoEvento::create($eventoId, [
            'invitado_id' => null,
            'orden' => (int)($_POST['orden'] ?? 0),
            'ruta_archivo' => $result['archivo'],
            'mime_type' => $result['mime_type'],
            'tamano_bytes' => $result['tamano_bytes'],
            'dimensiones' => $result['dimensiones'],
            'alt_text' => $_POST['alt'] ?? '',
            'titulo' => $_POST['titulo'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? '',
            'es_portada' => (int)($_POST['es_portada'] ?? 0),
            'tipo' => $_POST['tipo'] ?? 'galeria',
            'subido_por' => 'cliente',
        ]);
        
        $urls = $foto->responsiveUrls();
        echo json_encode(['ok' => true, 'foto' => [
            'id' => $foto->id,
            'url_original' => $urls['original'],
            'url_800w' => $urls['800w'],
            'url_400w' => $urls['400w'],
            'url_thumb' => $urls['thumb'],
        ]]);
        
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    
} else {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
}