<?php

/**
 * Editar evento - Panel cliente
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\Plantilla;
use Invita\Model\Database;

session_start();

// Verificar autenticación
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cliente') {
    header('Location: /login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /cliente/panel.php');
    exit;
}

$db = Database::getInstance();
$eventoModel = new Evento($db);
$plantillaModel = new Plantilla($db);

// Verificar que el evento pertenece al cliente
$evento = $eventoModel->findById($id);
if (!$evento || $evento['usuario_id'] !== $_SESSION['usuario_id']) {
    header('Location: /cliente/panel.php');
    exit;
}

$plantillas = $plantillaModel->getActive();
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar y sanitizar latitud/longitud
    $latitud = $_POST['latitud'] ?? '';
    $longitud = $_POST['longitud'] ?? '';
    
    $lat = null;
    $lng = null;
    if ($latitud !== '') {
        $lat = filter_var($latitud, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lat < -90 || $lat > 90) {
            $message = 'Latitud inválida. Debe estar entre -90 y 90';
            $messageType = 'error';
        }
    }
    
    if ($longitud !== '') {
        $lng = filter_var($longitud, FILTER_VALIDATE_FLOAT);
        if ($lng === false || $lng < -180 || $lng > 180) {
            $message = 'Longitud inválida. Debe estar entre -180 y 180';
            $messageType = 'error';
        }
    }
    
    $data = [
        'titulo_evento' => trim($_POST['titulo_evento'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'fecha_evento' => $_POST['fecha_evento'] ?? '',
        'lugar' => trim($_POST['lugar'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'latitud' => $lat,
        'longitud' => $lng,
        'dress_code' => trim($_POST['dress_code'] ?? ''),
        'regalo_info' => trim($_POST['regalo_info'] ?? ''),
        'notas_adicionales' => trim($_POST['notas_adicionales'] ?? ''),
        'plantilla_id' => (int)($_POST['plantilla_id'] ?? 0),
    ];

    // Validaciones básicas
    if (!$data['titulo_evento'] || !$data['fecha_evento'] || !$data['lugar'] || !$data['plantilla_id']) {
        $message = 'Todos los campos obligatorios son requeridos';
        $messageType = 'error';
    } else {
        // Validar que la plantilla existe y está activa
        $plantilla = $plantillaModel->findById($data['plantilla_id']);
        if (!$plantilla || !$plantilla['activo']) {
            $message = 'La plantilla seleccionada no es válida';
            $messageType = 'error';
        }
    }
    
    if (!isset($message)) {
        $success = $eventoModel->update($id, $data);
        if ($success) {
            $message = 'Evento actualizado correctamente';
            $messageType = 'success';
            // Recargar evento
            $evento = $eventoModel->findById($id);
        } else {
            $message = 'Error actualizando evento';
            $messageType = 'error';
        }
    }
}

// Obtener plantillas para selector
$plantillas = $plantillaModel->getActive();

// URL pública
$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
$urlPublica = "{$baseUrl}/invitacion/{$evento['slug_url']}/{$evento['token_unico']}";
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Evento - Invita</title>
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
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Navegación principal">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="/cliente/panel.php" class="font-serif text-2xl font-bold text-primary-700">Invita</a>
                    <span class="ml-4 px-3 py-1 bg-primary-100 text-primary-700 text-sm font-medium rounded-full">Panel Cliente</span>
                </div>
                
                <div class="flex items-center space-x-6">
                    <a href="/cliente/panel.php" class="text-gray-600 hover:text-primary-600 font-medium">Mis Eventos</a>
                    <a href="/logout.php" class="text-gray-600 hover:text-primary-600 font-medium">Cerrar sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-gray-900">Editar Evento</h1>
                <p class="text-gray-600 mt-1">Personaliza los detalles de tu invitación</p>
            </div>
            <a href="/invitacion/<?= htmlspecialchars($evento['slug_url']) ?>/<?= htmlspecialchars($evento['token_unico']) ?>" target="_blank" class="inline-flex items-center gap-2 bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-700 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                Ver invitación
            </a>
        </div>

        <!-- Mensajes -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <form method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 lg:p-8 space-y-8" id="evento-form">
            <!-- Información básica -->
            <section>
                <h2 class="font-serif text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    Información del Evento
                </h2>
                
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="titulo_evento" class="block text-sm font-medium text-gray-700 mb-1">Título del evento *</label>
                        <input type="text" name="titulo_evento" id="titulo_evento" required 
                               value="<?= htmlspecialchars($evento['titulo_evento']) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="Ej: Boda de María y Juan">
                    </div>
                    
                    <div>
                        <label for="plantilla_id" class="block text-sm font-medium text-gray-700 mb-1">Plantilla *</label>
                        <select name="plantilla_id" id="plantilla_id" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <?php foreach ($plantillas as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $evento['plantilla_id'] == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['nombre']) ?> ($<?= number_format($p['precio'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="fecha_evento" class="block text-sm font-medium text-gray-700 mb-1">Fecha y hora del evento *</label>
                        <input type="datetime-local" name="fecha_evento" id="fecha_evento" required 
                               value="<?= date('Y-m-d\TH:i', strtotime($evento['fecha_evento'])) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    
                    <div>
                        <label for="lugar" class="block text-sm font-medium text-gray-700 mb-1">Lugar del evento *</label>
                        <input type="text" name="lugar" id="lugar" required 
                               value="<?= htmlspecialchars($evento['lugar']) ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="Ej: Salón Los Arcos, Hotel Grand, etc.">
                    </div>
                </div>

                <div>
                    <label for="direccion" class="block text-sm font-medium text-gray-700 mb-1">Dirección completa</label>
                    <textarea name="direccion" id="direccion" rows="2" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                              placeholder="Calle, número, colonia, ciudad, estado, código postal"><?= htmlspecialchars($evento['direccion'] ?? '') ?></textarea>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="latitud" class="block text-sm font-medium text-gray-700 mb-1">Latitud</label>
                        <input type="text" name="latitud" id="latitud" 
                               value="<?= htmlspecialchars($evento['latitud'] ?? '') ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="19.432608">
                    </div>
                    <div>
                        <label for="longitud" class="block text-sm font-medium text-gray-700 mb-1">Longitud</label>
                        <input type="text" name="longitud" id="longitud" 
                               value="<?= htmlspecialchars($evento['longitud'] ?? '') ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="-99.133209">
                    </div>
                </div>
            </section>

            <!-- Descripción -->
            <section>
                <h2 class="font-serif text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                    Descripción del evento
                </h2>
                <textarea name="descripcion" rows="4" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                          placeholder="Describe tu evento, historia, detalles especiales..."><?= htmlspecialchars($evento['descripcion'] ?? '') ?></textarea>
            </section>

            <!-- Información adicional -->
            <section>
                <h2 class="font-serif text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Información adicional
                </h2>
                
                <div class="grid md:grid-cols-3 gap-6">
                    <div>
                        <label for="dress_code" class="block text-sm font-medium text-gray-700 mb-1">Código de vestimenta</label>
                        <input type="text" name="dress_code" id="dress_code" 
                               value="<?= htmlspecialchars($evento['dress_code'] ?? '') ?>"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               placeholder="Ej: Formal, Cocktail, Casual elegante...">
                    </div>
                    
                    <div>
                        <label for="regalo_info" class="block text-sm font-medium text-gray-700 mb-1">Info de regalos / Cuenta para aportes</label>
                        <textarea name="regalo_info" rows="2" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                  placeholder="Ej: Cuenta BBVA 0123456789 a nombre de..."><?= htmlspecialchars($evento['regalo_info'] ?? '') ?></textarea>
                    </div>
                    
                    <div>
                        <label for="notas_adicionales" class="block text-sm font-medium text-gray-700 mb-1">Notas adicionales</label>
                        <textarea name="notas_adicionales" rows="2" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                  placeholder="Información extra para tus invitados..."><?= htmlspecialchars($evento['notas_adicionales'] ?? '') ?></textarea>
                    </div>
                </div>
            </section>

            <!-- Imagen de portada -->
            <section>
                <h2 class="font-serif text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Imagen de portada
                </h2>
                
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-primary-400 transition-colors">
                    <?php if ($evento['imagen_portada']): ?>
                        <img src="<?= htmlspecialchars($evento['imagen_portada']) ?>" alt="Portada actual" class="max-h-48 mx-auto rounded-lg mb-4">
                        <p class="text-sm text-gray-500 mb-4">Imagen actual (se reemplazará al subir nueva)</p>
                    <?php endif; ?>
                    <input type="file" name="imagen_portada" id="imagen_portada" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewImage(this)">
                    <label for="imagen_portada" class="cursor-pointer">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <p class="mt-2 text-gray-600">Subir nueva imagen (JPG, PNG, WebP • Máx. 10MB)</p>
                    </label>
                </div>
                <p class="text-xs text-gray-500 mt-2">Formatos: JPG, PNG, WebP • Máx. 10MB • Recomendado 1200x675px</p>
            </section>

            <!-- URL pública -->
            <section class="bg-primary-50 border border-primary-200 rounded-xl p-6">
                <h3 class="font-semibold text-primary-800 mb-3 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l4-4z"></path></svg>
                    URL pública de tu invitación
                </h3>
                <div class="bg-white rounded-lg p-3 font-mono text-sm text-gray-700 break-all">
                    <?= htmlspecialchars($urlPublica) ?>
                </div>
                <p class="text-sm text-primary-600 mt-2">Comparte este enlace con tus invitados</p>
            </section>

            <!-- Botones -->
            <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200">
                <a href="/cliente/panel.php" class="flex-1 bg-gray-100 text-gray-700 py-3 px-6 rounded-lg text-center font-medium hover:bg-gray-200 transition-colors">Cancelar</a>
                <button type="submit" class="flex-1 bg-primary-600 text-white py-3 px-6 rounded-lg font-medium hover:bg-primary-700 transition-colors shadow-sm">
                    Guardar cambios
                </button>
            </div>
        </form>
    </main>

    <script>
        // Vista previa de imagen
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.getElementById('image-preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'image-preview';
                        preview.className = 'max-h-48 mx-auto rounded-lg mt-4';
                        input.parentElement.appendChild(preview);
                    }
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        document.getElementById('imagen_portada')?.addEventListener('change', function() {
            previewImage(this);
        });
    </script>
</body>
</html>