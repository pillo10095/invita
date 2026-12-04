<?php

/**
 * Webhook Mercado Pago - Recibe notificaciones de pagos
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

use Invita\Service\MercadoPagoService;
use Invita\Model\Orden;
use Invita\Model\Evento;
use Invita\Model\Database;
use Invita\Model\Actividad; // Need to create this model

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Obtener payload raw
$payload = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';

if (empty($payload)) {
    http_response_code(400);
    exit('Empty payload');
}

$mp = new MercadoPagoService();

// Verificar firma
if (!$mp->verifyWebhookSignature($payload, $signature, $requestId)) {
    error_log("Webhook MP: Firma inválida");
    http_response_code(401);
    exit('Invalid signature');
}

$notification = json_decode($payload, true);
if (!$notification) {
    error_log("Webhook MP: JSON inválido");
    http_response_code(400);
    exit('Invalid JSON');
}

// Procesar notificación
$result = $mp->processWebhook($notification);

if ($result['type'] === 'payment') {
    $paymentId = $result['payment_id'];
    $paymentData = $result['data'];
    $status = $result['status'];
    $externalRef = $paymentData['external_reference'] ?? '';
    
    error_log("Webhook MP: Pago $paymentId - Status: $status - Ref: $externalRef");
    
    if ($externalRef) {
        // Buscar orden por external_reference
        $db = Database::getInstance();
        $ordenModel = new Orden($db);
        $orden = $ordenModel->findByPreferenceId($externalRef);
        
        if ($orden) {
            // Actualizar orden con datos del pago
            $mpPaymentId = $paymentData['id'] ?? '';
            $mpStatus = $paymentData['status'] ?? '';
            $mpStatusDetail = $paymentData['status_detail'] ?? '';
            
            $newStatus = match($mpStatus) {
                'approved' => 'aprobado',
                'rejected', 'cancelled' => 'rechazado',
                'pending', 'in_process' => 'pendiente',
                default => 'pendiente'
            };
            
            $ordenModel->updateStatus($orden['id'], $newStatus, [
                'mp_payment_id' => $mpPaymentId,
                'mp_status' => $mpStatus,
                'mp_status_detail' => $mpStatusDetail,
            ]);
            
            // Si aprobado y no tiene evento, crear evento
            if ($newStatus === 'aprobado' && empty($orden['evento_id'])) {
                $eventoModel = new Evento($db);
                $eventoId = $eventoModel->create([
                    'usuario_id' => $orden['usuario_id'],
                    'orden_id' => $orden['id'],
                    'plantilla_id' => $orden['plantilla_id'],
                    'tipo_evento' => 'otro',
                    'titulo_evento' => 'Mi Evento',
                    'descripcion' => 'Evento creado desde compra de plantilla',
                    'fecha_evento' => date('Y-m-d H:i:s', strtotime('+30 days')),
                    'lugar' => 'Por definir',
                ]);
                
                if ($eventoId) {
                    // Actualizar orden con evento_id
                    $ordenModel->updateStatus($orden['id'], $newStatus, [
                        'evento_id' => $eventoId,
                    ]);
                    
                    // Log actividad
                    $db = Database::getInstance();
                    $db->insert('actividades', [
                        'evento_id' => $eventoId,
                        'usuario_id' => $orden['usuario_id'],
                        'tipo_actividad' => 'creacion_evento',
                        'descripcion' => 'Evento creado automáticamente tras pago aprobado',
                        'metadata' => json_encode(['orden_id' => $orden['id'], 'pago_id' => $mpPaymentId]),
                        'creado_en' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            
            // Log actividad de pago
            $db = Database::getInstance();
            $db->insert('actividades', [
                'evento_id' => $orden['evento_id'] ?? null,
                'usuario_id' => $orden['usuario_id'],
                'tipo_actividad' => 'pago_recibido',
                'descripcion' => "Pago $mpStatus: $mpStatusDetail",
                'metadata' => json_encode([
                    'orden_id' => $orden['id'],
                    'payment_id' => $mpPaymentId,
                    'status' => $mpStatus,
                    'amount' => $paymentData['transaction_amount'] ?? 0,
                ]),
                'creado_en' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}

// Responder 200 OK para que MP no reintente
http_response_code(200);
echo 'OK';