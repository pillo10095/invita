<?php
require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

use Invita\Model\Usuario;
use Invita\Model\Database;

$db = Database::getInstance();
$usuarioModel = new Usuario($db);

$email = 'admin_test@test.com';
$existing = $usuarioModel->findByEmail('admin_test@test.com');
echo 'Existing user: ' . ($existing ? 'YES' : 'NO') . PHP_EOL;
if ($existing) {
    echo 'User ID: ' . $existing['id'] . PHP_EOL;
    echo 'Email: ' . $existing['email'] . PHP_EOL;
    echo 'Role: ' . $existing['rol'] . PHP_EOL;
}