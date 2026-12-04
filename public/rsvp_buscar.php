<?php

/**
 * Buscar invitado por nombre para RSVP
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Invitado;
use Invita\Model\Evento;
use Invita\Model\Database;

$slug = $_GET['e'] ?? '';
$token = $_GET['t'] ?? '';
$search = trim($_GET['q'] ?? '');

if (empty($slug) || empty($token) || empty($search)) {
    header('Location: /invitacion/' . $slug . '/' . $token);
    exit;
}

$db = Database::getInstance();
$eventoModel = new Evento($db);
$invitadoModel = new Invitado($db);

// Verificar evento
$evento = $eventoModel->findBySlugAndToken($slug, $token);

if (!$evento || !$evento['activo']) {
    http_response_code(404);
    exit('Evento no encontrado');
}

// Buscar invitados
$invitados = $invitadoModel->search($evento['id'], $search);

$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
$rsvpUrl = $baseUrl . '/invitacion/' . $slug . '/' . $token;
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Invitado - <?= htmlspecialchars($evento['titulo_evento']) ?></title>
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
<body class="bg-gray-50 min-h-screen">
    <header class="bg-white shadow-sm">
        <div class="max-w-2xl mx-auto px-4 py-4">
            <a href="/invitacion/<?= htmlspecialchars($slug) ?>/<?= htmlspecialchars($token) ?>" class="text-gray-600 hover:text-primary-600 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Volver a la invitación
            </a>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h1 class="font-serif text-2xl font-bold text-gray-900 mb-2">Buscar Invitado</h1>
            <p class="text-gray-600 mb-6">Escribe tu nombre para encontrar tu invitación y confirmar asistencia</p>

            <form method="GET" class="mb-8">
                <input type="hidden" name="e" value="<?= htmlspecialchars($slug) ?>">
                <input type="hidden" name="t" value="<?= htmlspecialchars($token) ?>">
                <div class="flex gap-2">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Buscar tu nombre..." required class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors">Buscar</button>
                </div>
            </form>

            <?php if (!empty($invitados)): ?>
                <div class="space-y-3">
                    <?php foreach ($invitados as $invitado): ?>
                        <a href="<?= $rsvpUrl ?>&rsvp=<?= htmlspecialchars($invitado['token_rsvp']) ?>" class="block p-4 bg-white border border-gray-200 rounded-lg hover:border-primary-300 hover:shadow-md transition-all">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="font-semibold text-gray-900"><?= htmlspecialchars($invitado['nombre_completo']) ?></h3>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($invitado['email'] ?? 'Sin email') ?></p>
                                </div>
                                <span class="px-3 py-1 text-xs font-medium rounded-full
                                    <?= $invitado['respuesta_rsvp'] === 'confirmado' ? 'bg-green-100 text-green-800' : 
                                        ($invitado['respuesta_rsvp'] === 'rechazado' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                    <?= ucfirst($invitado['respuesta_rsvp']) ?>
                                </span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No se encontraron invitados</h3>
                    <p class="mt-2 text-gray-500">Intenta con otra búsqueda o verifica la ortografía</p>
                </div>
            <?php endif; ?>

            <div class="mt-8 text-center">
                <a href="/invitacion/<?= htmlspecialchars($slug) ?>/<?= htmlspecialchars($token) ?>" class="text-primary-600 hover:underline">Volver a la invitación</a>
            </div>
        </div>
    </main>
</body>
</html>