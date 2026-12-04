<?php

/**
 * Vista pública de invitación - Acceso por slug + token
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\Invitado;
use Invita\Model\FotoEvento;
use Invita\Model\Database;

$db = Database::getInstance();
$eventoModel = new Evento($db);
$invitadoModel = new Invitado($db);
$fotoModel = new FotoEvento($db);

// Obtener slug y token de la URL
$slug = $_GET['e'] ?? '';
$token = $_GET['t'] ?? '';

if (empty($slug) || empty($token)) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

// Buscar evento por slug y token
$evento = $eventoModel->findBySlugAndToken($slug, $token);

if (!$evento || !$evento['activo']) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

// Buscar invitado por token RSVP (si viene en URL)
$invitado = null;
$rsvpToken = $_GET['rsvp'] ?? '';
if ($rsvpToken) {
    $invitado = $invitadoModel->findByToken($rsvpToken);
}

// Obtener fotos aprobadas
$fotos = $fotoModel->findByEvento($evento['id'], true);

// Formatear fecha del evento
$fechaEvento = new DateTime($evento['fecha_evento']);
$fechaFormateada = $fechaEvento->format('d \d\e F \d\e Y');
$horaFormateada = $fechaEvento->format('H:i');

// Contar fotos
$totalFotos = count($fotos);

// URL base
$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
$rsvpUrl = "{$baseUrl}/invitacion/{$slug}/{$token}";
$fotoUploadUrl = "{$baseUrl}/subir_foto.php?e={$slug}&t={$token}";

// Mensajes de sesión
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

// Función para formatear moneda MXN
function formatMXN(float $amount): string {
    return '$' . number_format($amount, 2, '.', ',') . ' MXN';
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($evento['titulo_evento']) ?> - Invitación Digital</title>
    <meta name="description" content="<?= htmlspecialchars($evento['descripcion'] ?? 'Invitación digital para ' . $evento['titulo_evento']) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($evento['titulo_evento']) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($evento['descripcion'] ?? 'Invitación digital') ?>">
    <meta property="og:image" content="<?= $evento['imagen_portada'] ?? ($baseUrl . '/assets/og-default.jpg') ?>">
    <meta property="og:url" content="<?= $rsvpUrl ?>">
    <meta name="twitter:card" content="summary_large_image">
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
        .countdown-digit { font-variant-numeric: tabular-nums; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header con logo del evento -->
    <header class="bg-white shadow-sm sticky top-0 z-40 no-print">
        <div class="max-w-4xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <a href="#" class="font-serif text-xl font-bold text-primary-700">Invita</a>
                <div class="flex items-center gap-4 text-sm text-gray-600">
                    <span class="hidden sm:block"><?= htmlspecialchars($evento['tipo_evento']) ?></span>
                    <a href="<?= $baseUrl ?>" class="text-primary-600 hover:underline">Crear la tuya</a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8">
        <!-- Hero de la invitación -->
        <section class="mb-12">
            <?php if ($evento['imagen_portada']): ?>
                <div class="relative aspect-[16/10] rounded-2xl overflow-hidden shadow-xl">
                    <img src="<?= htmlspecialchars($evento['imagen_portada']) ?>" alt="<?= htmlspecialchars($evento['titulo_evento']) ?>" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent"></div>
                    <div class="absolute bottom-0 left-0 right-0 p-8 text-white">
                        <h1 class="font-serif text-4xl lg:text-5xl font-bold mb-2"><?= htmlspecialchars($evento['titulo_evento']) ?></h1>
                        <p class="text-lg opacity-90"><?= htmlspecialchars($evento['descripcion'] ?? '') ?></p>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-gradient-to-br from-primary-100 via-primary-50 to-primary-100 rounded-2xl p-12 lg:p-20 text-center shadow-xl">
                    <h1 class="font-serif text-4xl lg:text-5xl font-bold text-primary-800 mb-4"><?= htmlspecialchars($evento['titulo_evento']) ?></h1>
                    <p class="text-lg text-primary-700 mb-6 max-w-2xl mx-auto"><?= htmlspecialchars($evento['descripcion'] ?? '') ?></p>
                    <div class="flex flex-wrap items-center justify-center gap-4 text-primary-700">
                        <span class="flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span><?= $fechaFormateada ?></span>
                        </span>
                        <span class="flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span><?= $horaFormateada ?></span>
                        </span>
                        <span class="flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span><?= htmlspecialchars($evento['lugar']) ?></span>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- Detalles del evento -->
        <section class="grid md:grid-cols-3 gap-6 mb-12">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 text-center">
                <svg class="w-10 h-10 text-primary-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <h3 class="font-serif text-xl font-bold text-gray-900 mb-1">Fecha del evento</h3>
                <p class="text-gray-600"><?= $fechaFormateada ?></p>
                <p class="text-gray-500 text-sm"><?= $horaFormateada ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 text-center">
                <svg class="w-10 h-10 text-primary-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <h3 class="font-serif text-xl font-bold text-gray-900 mb-1">Lugar</h3>
                <p class="text-gray-600"><?= htmlspecialchars($evento['lugar']) ?></p>
                <?php if ($evento['direccion']): ?>
                    <p class="text-gray-500 text-sm mt-1"><?= htmlspecialchars($evento['direccion']) ?></p>
                <?php endif; ?>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 text-center">
                <svg class="w-10 h-10 text-primary-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="font-serif text-xl font-bold text-gray-900 mb-1">Cuenta regresiva</h3>
                <div id="countdown" class="font-mono text-2xl font-bold text-primary-600" data-event="<?= $evento['fecha_evento'] ?>">
                    <span id="days">00</span>d <span id="hours">00</span>h <span id="minutes">00</span>m <span id="seconds">00</span>s
                </div>
            </div>
        </section>

        <!-- Mensajes flash -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' ?> border <?= $messageType === 'success' ? 'border-green-200' : 'border-red-200' ?> flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <!-- Sección RSVP -->
        <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 lg:p-8 mb-12" id="rsvp">
            <h2 class="font-serif text-2xl font-bold text-gray-900 mb-6 text-center">Confirmar Asistencia</h2>
            
            <?php if ($invitado): ?>
                <!-- Invitado identificado - Mostrar estado RSVP -->
                <div class="text-center mb-8">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-medium
                        <?= $invitado['respuesta_rsvp'] === 'confirmado' ? 'bg-green-100 text-green-800' : 
                            ($invitado['respuesta_rsvp'] === 'rechazado' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"></path>
                        </svg>
                        <span class="capitalize"><?= $invitado['respuesta_rsvp'] ?></span>
                    </div>
                    <?php if ($invitado['respuesta_rsvp'] === 'confirmado' && $invitado['num_acompanantes'] > 0): ?>
                        <p class="text-gray-600 mt-2">+ <?= $invitado['num_acompanantes'] ?> acompañante(s)</p>
                    <?php endif; ?>
                    <?php if ($invitado['comentario']): ?>
                        <p class="text-gray-500 text-sm mt-2">"<?= htmlspecialchars($invitado['comentario']) ?>"</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Formulario RSVP para invitado no identificado -->
                <div class="text-center mb-6">
                    <p class="text-gray-600">¿Eres invitado? Busca tu nombre para confirmar asistencia</p>
                    <form action="/rsvp_buscar.php" method="GET" class="mt-4 max-w-md mx-auto">
                        <input type="hidden" name="e" value="<?= htmlspecialchars($slug) ?>">
                        <input type="hidden" name="t" value="<?= htmlspecialchars($token) ?>">
                        <div class="flex gap-2">
                            <input type="text" name="q" placeholder="Buscar tu nombre..." required class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <button type="submit" class="bg-primary-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors">Buscar</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Botones de respuesta RSVP (si hay invitado identificado) -->
            <?php if ($invitado && $invitado['respuesta_rsvp'] === 'pendiente'): ?>
                <div class="grid sm:grid-cols-2 gap-4 max-w-md mx-auto">
                    <form action="/rsvp_responder.php" method="POST" class="w-full">
                        <input type="hidden" name="rsvp_token" value="<?= htmlspecialchars($invitado['token_rsvp']) ?>">
                        <input type="hidden" name="respuesta" value="confirmado">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($rsvpUrl) ?>">
                        <button type="submit" class="w-full bg-green-600 text-white py-4 px-6 rounded-lg font-semibold text-lg hover:bg-green-700 transition-colors shadow-lg">
                            <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>
                            Confirmar asistencia
                        </button>
                    </form>
                    <form action="/rsvp_responder.php" method="POST" class="w-full">
                        <input type="hidden" name="rsvp_token" value="<?= htmlspecialchars($invitado['token_rsvp']) ?>">
                        <input type="hidden" name="respuesta" value="rechazado">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($rsvpUrl) ?>">
                        <button type="submit" class="w-full bg-red-600 text-white py-4 px-6 rounded-lg font-semibold text-lg hover:bg-red-700 transition-colors shadow-lg">
                            <svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L5.707 10L1.414 14.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"></path></svg>
                            No podré asistir
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </section>

        <!-- Información adicional -->
        <?php if ($evento['dress_code'] || $evento['regalo_info'] || $evento['notas_adicionales']): ?>
            <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 lg:p-8 mb-12">
                <h2 class="font-serif text-2xl font-bold text-gray-900 mb-6">Información Importante</h2>
                <div class="grid md:grid-cols-3 gap-6">
                    <?php if ($evento['dress_code']): ?>
                        <div class="p-4 bg-primary-50 rounded-lg">
                            <h3 class="font-semibold text-primary-800 mb-2 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v2a2 2 0 002 2h4a2 2 0 002-2V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4h-2"></path></svg>
                                Código de vestimenta
                            </h3>
                            <p class="text-gray-600"><?= htmlspecialchars($evento['dress_code']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($evento['regalo_info']): ?>
                        <div class="p-4 bg-amber-50 rounded-lg">
                            <h3 class="font-semibold text-amber-800 mb-2 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 114 0v13m0-13a2 2 0 10-4 0v13m0-13a4 4 0 014 4v2m0 0h12M4 15h16"></path></svg>
                                Lista de regalos / Cuenta para aportes
                            </h3>
                            <p class="text-gray-600"><?= htmlspecialchars($evento['regalo_info']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($evento['notas_adicionales']): ?>
                        <div class="p-4 bg-gray-50 rounded-lg">
                            <h3 class="font-semibold text-gray-800 mb-2 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Notas adicionales
                            </h3>
                            <p class="text-gray-600"><?= htmlspecialchars($evento['notas_adicionales']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Álbum de fotos -->
        <?php if ($totalFotos > 0): ?>
            <section class="mb-12">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="font-serif text-2xl font-bold text-gray-900">Álbum del Evento</h2>
                    <span class="text-gray-500"><?= $totalFotos ?> foto<?= $totalFotos !== 1 ? 's' : '' ?></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3" id="album-grid">
                    <?php foreach ($fotos as $foto): ?>
                        <a href="<?= htmlspecialchars($foto['archivo_url']) ?>" target="_blank" class="aspect-square rounded-lg overflow-hidden shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                            <img src="<?= htmlspecialchars($foto['archivo_url']) ?>" alt="<?= htmlspecialchars($foto['descripcion'] ?? 'Foto del evento') ?>" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($invitado && $invitado['respuesta_rsvp'] === 'confirmado'): ?>
                    <div class="mt-6 text-center no-print">
                        <a href="<?= $fotoUploadUrl ?>" class="inline-flex items-center gap-2 bg-primary-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3V14m-9 3h10"></path></svg>
                            Subir fotos al álbum
                        </a>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- Mapa del lugar -->
        <?php if ($evento['latitud'] && $evento['longitud']): ?>
            <section class="mb-12">
                <h2 class="font-serif text-2xl font-bold text-gray-900 mb-4">Ubicación</h2>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3000!2d<?= $evento['longitud'] ?>!3d<?= $evento['latitud'] ?>!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMjMuMjM0NzIyIDI5LjE0NjY2MiAyLjY1NDY2MiAyOS4xNDY2NjIgLzEuMzM0NzIy!5e0!3m2!1ses!2smx!4v1234567890"
                        width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        class="w-full h-96 rounded-xl">
                    </iframe>
                </div>
                <div class="mt-3 text-center no-print">
                    <a href="https://maps.google.com/?q=<?= urlencode($evento['lugar'] . ' ' . ($evento['direccion'] ?? '')) ?>" target="_blank" class="text-primary-600 hover:underline text-sm">
                        Abrir en Google Maps →
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8 no-print">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <p class="text-gray-400 text-sm">Invitación creada con <a href="<?= $baseUrl ?>" class="text-primary-400 hover:underline">Invita</a></p>
            <p class="text-gray-500 text-xs mt-2">Invitación digital para <?= htmlspecialchars($evento['titulo_evento']) ?></p>
        </div>
    </footer>

    <script>
        // Cuenta regresiva
        const eventDate = new Date(document.getElementById('countdown')?.dataset.event || '').getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = eventDate - now;
            
            if (distance < 0) {
                document.getElementById('countdown').innerHTML = '<span class="text-green-600">¡El evento comenzó!</span>';
                return;
            }
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            document.getElementById('days').textContent = String(days).padStart(2, '0');
            document.getElementById('hours').textContent = String(hours).padStart(2, '0');
            document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
            document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');
        }
        
        if (eventDate) {
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }

        // Lightbox simple para álbum
        document.querySelectorAll('#album-grid a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const lightbox = document.createElement('div');
                lightbox.className = 'fixed inset-0 bg-black/90 flex items-center justify-center z-50 p-4';
                lightbox.innerHTML = `
                    <button class="absolute top-6 right-6 text-white hover:text-gray-300 text-3xl" onclick="this.parentElement.remove()">&times;</button>
                    <img src="${this.href}" class="max-w-full max-h-[80vh] object-contain" alt="Foto del evento">
                `;
                document.body.appendChild(lightbox);
                lightbox.addEventListener('click', function(e) {
                    if (e.target === this) this.remove();
                });
                document.addEventListener('keydown', function esc(e) {
                    if (e.key === 'Escape') {
                        lightbox.remove();
                        document.removeEventListener('keydown', esc);
                    }
                });
            });
        });

        // Auto-hide flash messages
        setTimeout(() => {
            document.querySelectorAll('[id^="flash-"]').forEach(el => el.remove());
        }, 5000);
    </script>
</body>
</html>