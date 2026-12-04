<?php
/**
 * API: Gestión de invitados
 */

require_once __DIR__ . '/../../../../vendor/autoload.php';

use Invita\Model\Invitado;
use Invita\Model\Evento;
use Invita\Controller\AuthController;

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
    $invitados = Invitado::getByEvento($eventoId);
    $data = array_map(function ($i) use ($evento) {
        return [
            'id' => $i->id,
            'nombre' => $i->nombre_completo,
            'nombre_corto' => $i->nombreCorto(),
            'acompanantes' => $i->acompanantes,
            'total_personas' => $i->totalPersonas(),
            'mensaje' => $i->mensaje_personalizado,
            'confirmado' => $i->confirmado !== null ? (bool)$i->confirmado : null,
            'confirmado_at' => $i->confirmado_at,
            'confirmado_formateado' => $i->confirmado_at
                ? (new \DateTimeImmutable($i->confirmado_at))->format('d/m/Y H:i')
                : null,
            'respuesta_comida' => $i->respuesta_comida,
            'token' => $i->token_acceso,
            'url_invitacion' => "/invitacion.php?e={$evento->slug_url}&t={$i->token_acceso}",
            'codigo_qr' => $i->codigo_qr,
            'fecha_creacion' => $i->fecha_creacion,
        ];
    }, $invitados);
    
    echo json_encode(['ok' => true, 'invitados' => $data], JSON_UNESCAPED_UNICODE);
    
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $eventoId = (int)($input['evento_id'] ?? 0);
    $evento = Evento::find($eventoId);
    
    if (!$evento || $evento->usuario_id !== $usuario->id) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No autorizado']);
        exit;
    }
    
    $nombre = trim($input['nombre'] ?? '');
    if (!$nombre) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Nombre requerido']);
        exit;
    }
    
    $invitado = Invitado::create(
        $eventoId,
        $nombre,
        (int)($input['acompanantes'] ?? 0),
        $input['mensaje'] ?? null
    );
    
    echo json_encode(['ok' => true, 'invitado' => [
        'id' => $invitado->id,
        'nombre' => $invitado->nombre_completo,
        'token' => $invitado->token_acceso,
        'url' => "/invitacion.php?e={$evento->slug_url}&t={$invitado->token_acceso}",
    ]]);
    
} else {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
}