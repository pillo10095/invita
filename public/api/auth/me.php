<?php
/**
 * API: Usuario actual
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

use Invita\Model\Usuario;

session_start();

header('Content-Type: application/json; charset=utf-8');

$usuarioId = $_SESSION['usuario_id'] ?? null;

if (!$usuarioId) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'authenticated' => false]);
    exit;
}

$usuario = Usuario::find($usuarioId);
if (!$usuario) {
    session_destroy();
    http_response_code(401);
    echo json_encode(['ok' => false, 'authenticated' => false]);
    exit;
}

echo json_encode([
    'ok' => true,
    'authenticated' => true,
    'usuario' => [
        'id' => $usuario->id,
        'email' => $usuario->email,
        'nombre' => $usuario->nombre,
        'rol' => $usuario->rol,
    ]
]);