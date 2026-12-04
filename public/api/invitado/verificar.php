<?php
/**
 * API: Verificar token de invitado
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

use Invita\Model\Invitado;
use Invita\Model\Evento;
use Invita\Model\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';
$invitado = Invitado::findByToken($token);

if (!$invitado) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'existe' => false]);
    exit;
}

$evento = Evento::find($invitado->evento_id);
if (!$evento || $evento->estado !== 'publicada') {
    http_response_code(404);
    echo json_encode(['ok' => false, 'existe' => false, 'error' => 'Evento no publicado']);
    exit;
}

echo json_encode([
    'ok' => true,
    'existe' => true,
    'invitado' => [
        'nombre' => $invitado->nombre_completo,
        'acompanantes' => $invitado->acompanantes,
        'confirmado' => $invitado->confirmado !== null ? (bool)$invitado->confirmado : null,
        'respuesta_comida' => $invitado->respuesta_comida,
    ],
    'evento' => [
        'titulo' => $evento->titulo_evento,
        'fecha' => $evento->fecha_evento,
        'lugar' => $evento->lugar_evento,
    ],
]);