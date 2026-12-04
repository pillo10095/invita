<?php
/**
 * API: RSVP público
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

use Invita\Model\Invitado;
use Invita\Model\Evento;
use Invita\Model\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$token = $_POST['token'] ?? '';
$invitado = Invitado::findByToken($token);

if (!$invitado) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Invitación no válida']);
    exit;
}

$evento = Evento::find($invitado->evento_id);
if (!$evento || $evento->estado !== 'publicada') {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Evento no disponible']);
    exit;
}

$asiste = filter_var($_POST['asiste'] ?? '', FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($asiste === null) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Respuesta inválida']);
    exit;
}

$comida = $_POST['comida'] ?? 'normal';
$validComidas = ['normal','vegetariano','vegano','celiaco','infantil','sin_gluten','sin_lactosa','otro','rechazado'];
if (!in_array($comida, $validComidas, true)) $comida = 'normal';

$invitado->confirmar($asiste, $comida);

echo json_encode(['ok' => true, 'mensaje' => $asiste ? '¡Gracias por confirmar!' : 'Lamentamos que no puedas asistir']);