<?php
require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

use Invita\Model\Usuario;
use Invita\Model\Database;

$db = Database::getInstance();
$usuarioModel = new Usuario($db);

$usuario = $usuarioModel->findByEmail('admin@invitaciones.com');
if ($usuario) {
    echo "Admin user found:\n";
    echo "ID: " . $usuario['id'] . "\n";
    echo "Email: " . $usuario['email'] . "\n";
    echo "Nombre: " . $usuario['nombre'] . "\n";
    echo "Rol: " . $usuario['rol'] . "\n";
    echo "Password hash: " . $usuario['password_hash'] . "\n";
    
    // Test password verification
    $testPasswords = ['admin123', 'admin123!', 'Admin123!', 'password', '12345678', 'admin', 'admin1234'];
    foreach ($testPasswords as $pwd) {
        if (password_verify($pwd, $usuario['password_hash'])) {
            echo "PASSWORD MATCHES: '$pwd'\n";
            break;
        }
    }
} else {
    echo "Admin user not found\n";
}