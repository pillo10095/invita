<?php

/**
 * Recuperar contraseña
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Usuario;
use Invita\Model\Database;
use Invita\Service\TokenService;

session_start();

$db = Database::getInstance();
$usuarioModel = new Usuario($db);

$step = $_GET['step'] ?? 'request';
$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'request') {
        $email = trim($_POST['email'] ?? '');
        
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email inválido';
        } else {
            $usuario = $usuarioModel->findByEmail($email);
            
            // Siempre mostrar éxito por seguridad (no revelar si email existe)
            if ($usuario) {
                // Generar token de recuperación
                $resetToken = TokenService::generateUrlSafeToken(32);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Guardar token en BD (necesitarías agregar tabla password_resets o campos en usuarios)
                // Por simplicidad, guardamos en sesión (en producción usar tabla dedicada)
                $_SESSION['reset_tokens'][$resetToken] = [
                    'user_id' => $usuario['id'],
                    'expires' => $expiresAt,
                    'used' => false
                ];
                
                // Enviar email (aquí iría la llamada al servicio de email)
                // EmailService::sendPasswordReset($usuario['email'], $resetToken);
                
                // Por ahora solo log
                error_log("Password reset token for {$usuario['email']}: $resetToken");
            }
            
            $success = 'Si el email existe, recibirás instrucciones para restablecer tu contraseña';
        }
    } elseif ($step === 'reset' && $token) {
        // Verificar token
        $resetData = $_SESSION['reset_tokens'][$token] ?? null;
        
        if (!$resetData || $resetData['used'] || strtotime($resetData['expires']) < time()) {
            $error = 'Token inválido o expirado';
        } else {
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';
            
            if (strlen($password) < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres';
            } elseif ($password !== $passwordConfirm) {
                $error = 'Las contraseñas no coinciden';
            } else {
                $userId = $resetData['user_id'];
                
                // Actualizar contraseña
                $db = Database::getInstance();
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $updated = $db->update('usuarios', ['password_hash' => $hash], 'id = :id', ['id' => $userId]);
                
                if ($updated) {
                    // Marcar token como usado
                    unset($_SESSION['reset_tokens'][$token]);
                    $success = 'Contraseña actualizada correctamente. Redirigiendo al login...';
                    header('refresh:3;url=/login.php');
                } else {
                    $error = 'Error actualizando contraseña';
                }
            }
        }
    }
}

// Verificar token para step reset
if ($step === 'reset' && $token) {
    $resetData = $_SESSION['reset_tokens'][$token] ?? null;
    if (!$resetData || $resetData['used'] || strtotime($resetData['expires']) < time()) {
        $error = 'Token inválido o expirado. <a href="/recuperar.php">Solicitar nuevo enlace</a>';
        $step = 'request'; // Volver a formulario de solicitud
    }
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Invita</title>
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
            <h2 class="mt-6 font-serif text-2xl font-bold text-gray-900">
                <?= $step === 'reset' ? 'Nueva contraseña' : 'Recuperar contraseña' ?>
            </h2>
            <p class="mt-2 text-gray-600">
                <?= $step === 'reset' 
                    ? 'Ingresa tu nueva contraseña' 
                    : 'Te enviaremos un enlace para restablecer tu contraseña' ?>
            </p>
        </div>
        
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm" role="alert">
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm" role="alert">
                <?= $success ?>
            </div>
        <?php endif; ?>
        
        <div class="bg-white py-8 px-6 shadow-sm rounded-xl border border-gray-100">
            <?php if ($step === 'request'): ?>
                <form method="POST" action="/recuperar.php" class="space-y-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="email" required 
                               autocomplete="email"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="tu@email.com">
                    </div>
                    
                    <button type="submit" class="w-full bg-primary-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-primary-700 transition-colors shadow-sm">
                        Enviar enlace de recuperación
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" action="/recuperar.php?step=reset&token=<?= htmlspecialchars($token) ?>" class="space-y-6">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Nueva contraseña</label>
                        <input type="password" name="password" id="password" required 
                               autocomplete="new-password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               minlength="8">
                    </div>
                    
                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">Confirmar nueva contraseña</label>
                        <input type="password" name="password_confirm" id="password_confirm" required 
                               autocomplete="new-password"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <button type="submit" class="w-full bg-primary-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-primary-700 transition-colors shadow-sm">
                        Actualizar contraseña
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="mt-6 text-center">
                <p class="text-gray-600">
                    <a href="/login.php" class="text-primary-600 hover:underline font-medium">Volver al login</a>
                </p>
            </div>
        </div>
        
        <p class="mt-8 text-center text-sm text-gray-500">
            <a href="/" class="text-primary-600 hover:underline">← Volver al inicio</a>
        </p>
    </div>
</body>
</html>