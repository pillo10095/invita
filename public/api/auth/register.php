<?php
/**
 * API: Registro
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

use Invita\Model\Usuario;
use Invita\Model\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');

if (!$email || !$password || !$nombre) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Todos los campos son requeridos']);
    exit;
}

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres']);
    exit;
}

try {
    $db = Database::getInstance();
    
    if (Usuario::findByEmail($email)) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'El email ya está registrado']);
        exit;
    }
    
    $usuario = Usuario::create($email, $password, 'cliente', $nombre);
    
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario->id;
    $_SESSION['usuario_rol'] = 'cliente';
    $_SESSION['usuario_nombre'] = $usuario->nombre;
    
    echo json_encode(['ok' => true, 'redirect' => '/cliente/panel.php']);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}