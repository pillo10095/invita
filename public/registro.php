<?php

/**
 * Registro de nuevo usuario
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Usuario;
use Invita\Model\Database;

session_start();

$db = Database::getInstance();
$usuarioModel = new Usuario($db);

$error = '';
$success = '';
$nombre = '';
$apellido_paterno = '';
$apellido_materno = '';
$email = '';
$telefono = '';
$celular = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $telefono = trim($_POST['telefono'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $terminos = isset($_POST['terminos']);

    // Validaciones
    if (!$nombre || !$apellido_paterno || !$email || !$password) {
        $error = 'Todos los campos obligatorios son requeridos';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres';
    } elseif ($password !== $password_confirm) {
        $error = 'Las contraseñas no coinciden';
    } elseif (!$terminos) {
        $error = 'Debes aceptar los términos y condiciones';
    } else {
        // Verificar si email ya existe
        $existing = $usuarioModel->findByEmail($email);
        if ($existing) {
            $error = 'Este email ya está registrado';
        } else {
            // Crear usuario
            $userId = $usuarioModel->create([
                'nombre' => $nombre,
                'apellido_paterno' => $apellido_paterno,
                'apellido_materno' => $apellido_materno,
                'email' => $email,
                'password' => $password,
                'telefono' => $telefono,
                'celular' => $celular,
                'rol' => 'cliente',
            ]);

            if ($userId) {
                $success = 'Cuenta creada exitosamente. Redirigiendo al login...';
                header('refresh:3;url=/login.php');
            } else {
                $error = 'Error creando la cuenta';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrarse - Invita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        primary: {
                            50: '#fdf8f3', 100: '#faeeda', 200: '#f6d8b5', 300: '#f0ba7a',
                            400: '#e89545', 500: '#e0751a', 600: '#d45a0d', 700: '#b0430b',
                            800: '#8e370f', 900: '#732f11',
                        }
                    }
                }
            }
    </script>
    <style>
        .font-serif { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <div class="text-center mb-8">
            <a href="/" class="font-serif text-3xl font-bold text-primary-700">Invita</a>
            <h2 class="mt-6 font-serif text-2xl font-bold text-gray-900">Crear cuenta</h2>
            <p class="mt-2 text-gray-600">Comienza a crear invitaciones digitales increíbles</p>
        </div>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm" role="alert">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <div class="bg-white py-8 px-6 shadow-sm rounded-xl border border-gray-100">
            <form method="POST" class="space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre(s) *</label>
                        <input type="text" name="nombre" id="nombre" required 
                               value="<?= htmlspecialchars($nombre) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="apellido_paterno" class="block text-sm font-medium text-gray-700 mb-1">Apellido paterno *</label>
                        <input type="text" name="apellido_paterno" id="apellido_paterno" required 
                               value="<?= htmlspecialchars($apellido_paterno) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                </div>
                
                <div>
                    <label for="apellido_materno" class="block text-sm font-medium text-gray-700 mb-1">Apellido materno</label>
                    <input type="text" name="apellido_materno" id="apellido_materno" 
                           value="<?= htmlspecialchars($apellido_materno) ?>"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                    <input type="email" name="email" id="email" required 
                           value="<?= htmlspecialchars($email) ?>"
                           autocomplete="email"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="telefono" class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
                        <input type="tel" name="telefono" id="telefono" 
                               value="<?= htmlspecialchars($telefono) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="55 1234 5678">
                    </div>
                    <div>
                        <label for="celular" class="block text-sm font-medium text-gray-700 mb-1">Celular *</label>
                        <input type="tel" name="celular" id="celular" required 
                               value="<?= htmlspecialchars($celular) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="55 1234 5678">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña *</label>
                        <input type="password" name="password" id="password" required 
                               autocomplete="new-password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               minlength="8">
                    </div>
                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña *</label>
                        <input type="password" name="password_confirm" id="password_confirm" required 
                               autocomplete="new-password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                </div>
                
                <div class="flex items-start">
                    <input type="checkbox" name="terminos" id="terminos" required 
                           class="h-4 w-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 mt-0.5">
                    <label for="terminos" class="ml-2 text-sm text-gray-600">
                        Acepto los <a href="/terminos.php" class="text-primary-600 hover:underline">Términos y Condiciones</a> 
                        y la <a href="/privacidad.php" class="text-primary-600 hover:underline">Política de Privacidad</a>
                    </label>
                </div>
                
                <button type="submit" class="w-full bg-primary-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-primary-700 transition-colors shadow-sm">
                    Crear mi cuenta
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-gray-600">¿Ya tienes cuenta? 
                    <a href="/login.php" class="text-primary-600 hover:underline font-medium">Inicia sesión</a>
                </p>
            </div>
        </div>
        
        <p class="mt-8 text-center text-sm text-gray-500">
            <a href="/" class="text-primary-600 hover:underline">← Volver al inicio</a>
        </p>
    </div>
</body>
</html>