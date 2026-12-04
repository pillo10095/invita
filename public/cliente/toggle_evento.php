<?php

/**
 * Toggle evento activo/inactivo
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\Database;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

session_start();

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cliente') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = (int)($input['id'] ?? 0);
$activo = (int)($input['activo'] ?? 0);

if (!$id || !in_array($activo, [0, 1])) {
    echo json_encode(['success' => false, 'error' => 'Parámetros inválidos']);
    exit;
}

$db = Database::getInstance();
$eventoModel = new \Invita\Model\Evento($db);

// Verificar que el evento pertenece al cliente
$evento = $eventoModel->findById($id);
if (!$evento || $evento['usuario_id'] !== $_SESSION['usuario_id']) {
    echo json_encode(['success' => false, 'error' => 'Evento no encontrado']);
    exit;
}

// Actualizar
$success = $eventoModel->toggleActive($id);

if ($success) {
    // Log actividad
    try {
        $db = Database::getInstance();
        $db->insert('actividades', [
            'evento_id' => $id,
            'usuario_id' => $_SESSION['usuario_id'],
            'tipo_actividad' => 'otro',
            'descripcion' => $activo ? 'Evento activado' : 'Evento desactivado',
            'metadata' => json_encode(['activo' => $activo]),
            'creado_en' => date('Y-m-d H:i:s'),
        ]);
    } catch (\Exception $e) {
        error_log("Error logging toggle activity: " . $e->getMessage());
    }
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error actualizando evento']);
}