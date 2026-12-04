<?php

/**
 * Procesar respuesta RSVP
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Invitado;
use Invita\Model\Evento;
use Invita\Model\Database;
use Invita\Model\Actividad; // Need to create this

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$rsvpToken = $_POST['rsvp_token'] ?? '';
$respuesta = $_POST['respuesta'] ?? '';
$redirect = $_POST['redirect'] ?? '';
$comentario = $_POST['comentario'] ?? '';
$numAcompanantes = (int)($_POST['num_acompanantes'] ?? 0);

if (!$rsvpToken || !$respuesta) {
    $_SESSION['message'] = 'Datos inválidos';
    $_SESSION['message_type'] = 'error';
    header('Location: ' . ($redirect ?: '/'));
    exit;
}

$validResponses = ['confirmado', 'rechazado'];
if (!in_array($respuesta, $validResponses)) {
    $_SESSION['message'] = 'Respuesta inválida';
    $_SESSION['message_type'] = 'error';
    header('Location: ' . ($redirect ?: '/'));
    exit;
}

$db = Database::getInstance();
$invitadoModel = new Invitado($db);
$eventoModel = new Evento($db);

// Buscar invitado por token
$invitado = $invitadoModel->findByToken($rsvpToken);

if (!$invitado) {
    $_SESSION['message'] = 'Enlace de invitación inválido';
    $_SESSION['message_type'] = 'error';
    header('Location: ' . ($redirect ?: '/'));
    exit;
}

// Verificar que el evento existe y está activo
$evento = $eventoModel->findById($invitado['evento_id']);
if (!$evento || !$evento['activo']) {
    $_SESSION['message'] = 'Este evento ya no está disponible';
    $_SESSION['message_type'] = 'error';
    header('Location: ' . ($redirect ?: '/'));
    exit;
}

// Actualizar RSVP
$success = $invitadoModel->updateRsvp($rsvpToken, $respuesta, $comentario);

if ($success && $numAcompanantes > 0) {
    $db = Database::getInstance();
    $db->update('invitados', ['num_acompanantes' => $numAcompanantes], 'id = :id', ['id' => $invitado['id']]);
}

// Log actividad
try {
    $db = Database::getInstance();
    $db->insert('actividades', [
        'evento_id' => $invitado['evento_id'],
        'invitado_id' => $invitado['id'],
        'tipo_actividad' => $respuesta === 'confirmado' ? 'rsvp_confirmado' : 'rsvp_rechazado',
        'descripcion' => "RSVP: {$respuesta}" . ($comentario ? " - {$comentario}" : ''),
        'metadata' => json_encode([
            'respuesta' => $respuesta,
            'comentario' => $comentario,
            'num_acompanantes' => $numAcompanantes,
        ]),
        'creado_en' => date('Y-m-d H:i:s'),
    ]);
} catch (\Exception $e) {
    error_log("Error logging RSVP activity: " . $e->getMessage());
}

$_SESSION['message'] = $respuesta === 'confirmado' 
    ? '¡Gracias por confirmar tu asistencia! 🎉' 
    : 'Lamentamos que no puedas asistir. ¡Gracias por avisarnos!';
$_SESSION['message_type'] = 'success';

header('Location: ' . ($redirect ?: '/'));
exit;