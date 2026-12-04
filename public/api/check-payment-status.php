<?php

/**
 * API endpoint para verificar estado de pago (polling)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../..');
$dotenv->load();

use Invita\Model\Orden;
use Invita\Model\Database;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$db = Database::getInstance();
$ordenModel = new Orden($db);

// Obtener la orden más reciente del usuario con status pendiente
$orden = $db->query(
    "SELECT * FROM ordenes WHERE usuario_id = :uid AND estatus = 'pendiente' ORDER BY creado_en DESC LIMIT 1",
    ['uid' => $_SESSION['usuario_id']]
);

if (!$orden) {
    echo json_encode(['status' => 'no_pending']);
    exit;
}

$orden = $orden[0];

// Si ya tiene status final, devolverlo
if ($orden['estatus'] !== 'pendiente') {
    echo json_encode([
        'status' => $orden['estatus'],
        'orden_id' => $orden['id']
    ]);
    exit;
}

// Verificar con Mercado Pago si hay preference_id
if ($orden['preference_id']) {
    require_once __DIR__ . '/../../../src/Service/MercadoPagoService.php';
    
    $mp = new \Invita\Service\MercadoPagoService();
    $result = $mp->getPreference($orden['preference_id']);
    
    if ($result['success'] && isset($result['data'])) {
        $preference = $result['data'];
        // Verificar si hay pagos asociados
        // En una implementación real, consultar la API de pagos de MP
        // Por ahora devolvemos el status actual
    }
}

echo json_encode([
    'status' => $orden['estatus'],
    'orden_id' => $orden['id']
]);