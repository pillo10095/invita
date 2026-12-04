<?php

/**
 * Página de pago pendiente
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

session_start();

$message = $_SESSION['message'] ?? 'Tu pago está siendo procesado';
$messageType = $_SESSION['message_type'] ?? 'info';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Pendiente - Invita</title>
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
    <div class="max-w-md w-full text-center">
        <a href="/" class="font-serif text-3xl font-bold text-primary-700 mb-8 inline-block">Invita</a>
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
            <div class="w-20 h-20 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <div class="animate-spin rounded-full h-10 w-10 border-4 border-yellow-400 border-t-transparent"></div>
            </div>
            
            <h1 class="font-serif text-3xl font-bold text-gray-900 mb-4">Procesando tu pago</h1>
            <p class="text-gray-600 mb-8"><?= htmlspecialchars($message) ?></p>
            
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6 text-left">
                <h3 class="font-semibold text-yellow-800 mb-2">Tu pago está en proceso</h3>
                <ul class="space-y-2 text-yellow-800 text-sm">
                    <li class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>
                        El banco está verificando la transacción
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>
                        Recibirás confirmación por email
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-yellow-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>
                        Tu evento se creará al aprobarse
                    </li>
                </ul>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <p class="text-sm text-gray-600 mb-2">Tiempo estimado: <span class="font-medium">2-10 minutos</span></p>
                <p class="text-xs text-gray-500">No cierres esta ventana. Se actualizará automáticamente.</p>
            </div>
            
            <button id="check-status" class="w-full bg-primary-600 text-white px-8 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors mt-4">
                Verificar estado
            </button>
            
            <p class="mt-6 text-sm text-gray-500">
                <a href="/" class="text-primary-600 hover:underline">← Volver al inicio</a>
            </p>
        </div>
    </div>

    <script>
        // Polling para verificar estado cada 10 segundos
        setInterval(async () => {
            try {
                const response = await fetch('/api/check-payment-status.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({})
                });
                const data = await response.json();
                if (data.status === 'approved') {
                    window.location.href = '/pago/exito.php';
                } else if (data.status === 'rejected') {
                    window.location.href = '/pago/fallo.php';
                }
            } catch (e) {
                console.log('Error checking status:', e);
            }
        }, 10000);

        document.getElementById('check-status').addEventListener('click', async () => {
            try {
                const response = await fetch('/api/check-payment-status.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({})
                });
                const data = await response.json();
                if (data.status === 'approved') {
                    window.location.href = '/pago/exito.php';
                } else if (data.status === 'rejected') {
                    window.location.href = '/pago/fallo.php';
                } else {
                    alert('Tu pago sigue pendiente. Revisa en unos minutos.');
                }
            } catch (e) {
                alert('Error verificando estado');
            }
        });
    </script>
</body>
</html>