<?php

/**
 * Email Templates
 */

declare(strict_types=1);

namespace Invita\View;

class EmailTemplates
{
    public static function rsvpConfirmation(array $data): array
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        
        return [
            'subject' => 'Confirmación de asistencia - ' . $data['evento_titulo'],
            'html' => '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #fdf8f3 0%, #faeeda 100%); padding: 30px; border-radius: 12px 12px 0 0;">
        <h1 style="font-family: Georgia, serif; color: #732f11; margin: 0 0 10px;">¡Confirmación de Asistencia!</h1>
        <p style="margin: 0; color: #732f11; opacity: 0.8;">' . htmlspecialchars($data['invitado_nombre']) . ' ha confirmado su asistencia</p>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #eee; border-top: none; border-radius: 0 0 12px 12px;">
        <p>Hola <strong>' . htmlspecialchars($data['cliente_nombre']) . '</strong>,</p>
        <p>Te informamos que <strong>' . htmlspecialchars($data['invitado_nombre']) . '</strong> ha <strong style="color: #059669;">confirmado su asistencia</strong> a tu evento.</p>
        
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 20px; margin: 20px 0;">
            <h3 style="margin: 0 0 10px; color: #065f46;">Detalles del evento</h3>
            <p style="margin: 5px 0;"><strong>Evento:</strong> ' . htmlspecialchars($data['evento_titulo']) . '</p>
            <p style="margin: 5px 0;"><strong>Fecha:</strong> ' . $data['evento_fecha'] . '</p>
            <p style="margin: 5px 0;"><strong>Lugar:</strong> ' . htmlspecialchars($data['evento_lugar']) . '</p>
            <p style="margin: 5px 0;"><strong>Invitado:</strong> ' . htmlspecialchars($data['invitado_nombre']) . '</p>
            <p style="margin: 5px 0;"><strong>Acompañantes:</strong> ' . ($data['num_acompanantes'] ?? 0) . '</p>
        </div>
        
        <p>Puedes ver todos los detalles en tu panel:</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="' . $baseUrl . '/cliente/panel.php" style="background: #d45a0d; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block;">Ver en mi panel</a>
        </p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
        <p style="color: #999; font-size: 12px; text-align: center;">Este email fue enviado automáticamente por Invita. No responder.</p>
    </div>
</body>
</html>',
            'text' => "Confirmación de asistencia - {$data['evento_titulo']}\n\nHola {$data['cliente_nombre']},\n\n{$data['invitado_nombre']} ha confirmado su asistencia a tu evento {$data['evento_titulo']}.\n\nFecha: {$data['evento_fecha']}\nLugar: {$data['evento_lugar']}\nAcompañantes: {$data['num_acompanantes']}\n\nVer en tu panel: {$baseUrl}/cliente/panel.php"
        ];
    }

    public static function rsvpRejection(array $data): array
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        
        return [
            'subject' => 'No podrá asistir - ' . $data['evento_titulo'],
            'html' => '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); padding: 30px; border-radius: 12px 12px 0 0;">
        <h1 style="font-family: Georgia, serif; color: #991b1b; margin: 0 0 10px;">No podrá asistir</h1>
        <p style="margin: 0; color: #991b1b; opacity: 0.8;">' . htmlspecialchars($data['invitado_nombre']) . ' no podrá asistir</p>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #eee; border-top: none; border-radius: 0 0 12px 12px;">
        <p>Hola <strong>' . htmlspecialchars($data['cliente_nombre']) . '</strong>,</p>
        <p>Te informamos que <strong>' . htmlspecialchars($data['invitado_nombre']) . '</strong> ha indicado que <strong style="color: #dc2626;">no podrá asistir</strong> a tu evento.</p>
        
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 20px; margin: 20px 0;">
            <h3 style="margin: 0 0 10px; color: #991b1b;">Detalles del evento</h3>
            <p style="margin: 5px 0;"><strong>Evento:</strong> ' . htmlspecialchars($data['evento_titulo']) . '</p>
            <p style="margin: 5px 0;"><strong>Fecha:</strong> ' . $data['evento_fecha'] . '</p>
            <p style="margin: 5px 0;"><strong>Lugar:</strong> ' . htmlspecialchars($data['evento_lugar']) . '</p>
            <p style="margin: 5px 0;"><strong>Invitado:</strong> ' . htmlspecialchars($data['invitado_nombre']) . '</p>
        </div>
        
        <p>Puedes ver todos los detalles en tu panel:</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="' . $baseUrl . '/cliente/panel.php" style="background: #d45a0d; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block;">Ver en mi panel</a>
        </p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
        <p style="color: #999; font-size: 12px; text-align: center;">Este email fue enviado automáticamente por Invita. No responder.</p>
    </div>
</body>
</html>',
            'text' => "No podrá asistir - {$data['evento_titulo']}\n\nHola {$data['cliente_nombre']},\n\n{$data['invitado_nombre']} ha indicado que no podrá asistir a tu evento {$data['evento_titulo']}.\n\nFecha: {$data['evento_fecha']}\nLugar: {$data['evento_lugar']}\n\nVer en tu panel: {$baseUrl}/cliente/panel.php"
        ];
    }

    public static function paymentApproved(array $data): array
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        
        return [
            'subject' => 'Pago aprobado - Tu evento ya está listo',
            'html' => '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); padding: 30px; border-radius: 12px 12px 0 0;">
        <h1 style="font-family: Georgia, serif; color: #059669; margin: 0 0 10px;">¡Pago Aprobado! 🎉</h1>
        <p style="margin: 0; color: #059669; opacity: 0.8;">Tu pago ha sido procesado correctamente</p>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #eee; border-top: none; border-radius: 0 0 12px 12px;">
        <p>Hola <strong>' . htmlspecialchars($data['cliente_nombre']) . '</strong>,</p>
        <p>Tu pago por <strong>' . htmlspecialchars($data['plantilla_nombre']) . '</strong> ha sido <strong style="color: #059669;">aprobado</strong>.</p>
        
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 20px; margin: 20px 0;">
            <h3 style="margin: 0 0 10px; color: #065f46;">Detalles de la compra</h3>
            <p style="margin: 5px 0;"><strong>Plantilla:</strong> ' . htmlspecialchars($data['plantilla_nombre']) . '</p>
            <p style="margin: 5px 0;"><strong>Monto:</strong> $' . number_format($data['monto'], 2) . ' MXN</p>
            <p style="margin: 5px 0;"><strong>Orden:</strong> #' . $data['orden_id'] . '</p>
        </div>
        
        <p>Tu evento ya está siendo creado. Podrás acceder a él en tu panel para personalizarlo.</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="' . $baseUrl . '/cliente/panel.php" style="background: #d45a0d; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block;">Ir a mi panel</a>
        </p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
        <p style="color: #999; font-size: 12px; text-align: center;">Este email fue enviado automáticamente por Invita. No responder.</p>
    </div>
</body>
</html>',
            'text' => "Pago aprobado - Tu evento ya está listo\n\nHola {$data['cliente_nombre']},\n\nTu pago por {$data['plantilla_nombre']} ha sido aprobado.\n\nMonto: {$data['monto']} MXN\nOrden: #{$data['orden_id']}\n\nVer en tu panel: {$baseUrl}/cliente/panel.php"
        ];
    }

    public static function rsvpReminder(array $data): array
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        $rsvpUrl = $baseUrl . '/invitacion/' . $data['evento_slug'] . '/' . $data['evento_token'] . '?rsvp=' . $data['invitado_token'];
        
        return [
            'subject' => 'Recordatorio: Confirma tu asistencia a ' . $data['evento_titulo'],
            'html' => '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); padding: 30px; border-radius: 12px 12px 0 0;">
        <h1 style="font-family: Georgia, serif; color: #9a3412; margin: 0 0 10px;">Recordatorio de Invitación</h1>
        <p style="margin: 0; color: #9a3412; opacity: 0.8;">' . htmlspecialchars($data['evento_titulo']) . '</p>
    </div>
    <div style="background: #fff; padding: 30px; border: 1px solid #eee; border-top: none; border-radius: 0 0 12px 12px;">
        <p>Hola <strong>' . htmlspecialchars($data['invitado_nombre']) . '</strong>,</p>
        <p>Queremos recordarte que tu invitación a <strong>' . htmlspecialchars($data['evento_titulo']) . '</strong> está pendiente de confirmación.</p>
        
        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: center;">
            <h3 style="margin: 0 0 10px; color: #9a3412;">Detalles del evento</h3>
            <p style="margin: 5px 0;"><strong>Fecha:</strong> ' . $data['evento_fecha'] . '</p>
            <p style="margin: 5px 0;"><strong>Hora:</strong> ' . $data['evento_hora'] . '</p>
            <p style="margin: 5px 0;"><strong>Lugar:</strong> ' . htmlspecialchars($data['evento_lugar']) . '</p>
        </div>
        
        <p style="text-align: center; margin: 30px 0;">
            <a href="' . $rsvpUrl . '" style="background: #d45a0d; color: white; padding: 14px 28px; border-radius: 8px; text-decoration: none; display: inline-block; font-weight: bold;">Confirmar mi asistencia</a>
        </p>
        
        <p style="color: #999; font-size: 12px; text-align: center;">Si ya confirmaste, ignora este mensaje. Este email fue enviado automáticamente por Invita.</p>
    </div>
</body>
</html>',
            'text' => "Recordatorio: Confirma tu asistencia a {$data['evento_titulo']}\n\nHola {$data['invitado_nombre']},\n\nTe recordamos confirmar tu asistencia a {$data['evento_titulo']}.\n\nFecha: {$data['evento_fecha']}\nHora: {$data['evento_hora']}\nLugar: {$data['evento_lugar']}\n\nConfirmar: {$rsvpUrl}"
        ];
    }
}