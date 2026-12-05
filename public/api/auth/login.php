<?php
/**
 * API: Login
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

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Email y contraseña requeridos']);
    exit;
}

try {
    $db = Database::getInstance();
    $usuarioModel = new Usuario($db);
    $usuario = $usuarioModel->findByEmail($email);
    
    if (!$usuario || !Usuario::verifyPassword($email, $password)) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Credenciales inválidas']);
        exit;
    }
    
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_rol'] = $usuario['rol'];
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    
    echo json_encode([
        'ok' => true,
        'redirect' => $usuario['rol'] === 'admin' ? '/admin/dashboard.php' : '/cliente/panel.php',
        'usuario' => [
            'id' => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol'],
        ]
    ]);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}