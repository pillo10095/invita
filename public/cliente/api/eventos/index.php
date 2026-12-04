<?php
/**
 * API: Eventos del cliente
 */

require_once __DIR__ . '/../../../../vendor/autoload.php';

use Invita\Model\Evento;
use Invita\Model\Plantilla;
use Invita\Model\Database;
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

$eventos = Evento::getByUsuario($usuario->id);

$data = array_map(function ($e) {
    $mapped = $e->mappedData();
    return [
        'id' => $e->id,
        'titulo' => $e->titulo_evento,
        'tipo' => $e->tipo_evento,
        'fecha' => $e->fecha_evento,
        'lugar' => $e->lugar_evento,
        'slug' => $e->slug_url,
        'estado' => $e->estado,
        'publicado_en' => $e->publicado_en,
        'expira_en' => $e->expira_en,
        'vistas' => $e->vistas,
        'rsvp_count' => $e->rsvp_count,
        'url_publica' => "/invitacion.php?e={$e->slug_url}&t={$e->token_unico}",
        'url_editor' => "/cliente/editor.php?evento={$e->id}",
        'url_invitados' => "/cliente/invitados.php?evento={$e->id}",
        'url_album' => "/cliente/album.php?evento={$e->id}",
        'plantilla' => [
            'nombre' => $mapped['plantilla_nombre'] ?? '',
            'categoria' => $mapped['plantilla_categoria'] ?? '',
        ],
    ];
}, $eventos);

echo json_encode(['ok' => true, 'eventos' => $data], JSON_UNESCAPED_UNICODE);