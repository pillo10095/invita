<?php

/**
 * Upload de fotos al álbum del evento
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Service\ImageService;
use Invita\Model\Evento;
use Invita\Model\FotoEvento;
use Invita\Model\Database;

session_start();

// Verificar parámetros
$slug = $_GET['e'] ?? '';
$token = $_GET['t'] ?? '';

if (empty($slug) || empty($token)) {
    http_response_code(404);
    exit('Parámetros inválidos');
}

$db = Database::getInstance();
$eventoModel = new Evento($db);
$fotoModel = new FotoEvento($db);
$imageService = new ImageService();

// Verificar evento
$evento = $eventoModel->findBySlugAndToken($slug, $token);

if (!$evento || !$evento['activo']) {
    http_response_code(404);
    exit('Evento no encontrado');
}

/**
 * Validar que la URL de redirección sea segura (mismo dominio)
 */
function validateRedirect(string $redirect, string $fallback): string {
    $allowedHosts = [$_ENV['APP_URL'] ?? 'http://localhost:8000'];
    $parsed = parse_url($redirect);
    if ($parsed && isset($parsed['host'])) {
        foreach ($allowedHosts as $allowed) {
            $allowedParsed = parse_url($allowed);
            if ($parsed['host'] === $allowedParsed['host']) {
                return $redirect;
            }
        }
    }
    return $fallback;
}

// Verificar si es POST (subida)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('CSRF token inválido');
    }

    // Verificar archivo
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['message'] = 'No se recibió archivo válido';
        $_SESSION['message_type'] = 'error';
        $fallback = "/invitacion/{$slug}/{$token}";
        header('Location: ' . validateRedirect($_SERVER['HTTP_REFERER'] ?? $fallback, $fallback));
        exit;
    }

    $file = $_FILES['foto'];
    $descripcion = trim($_POST['descripcion'] ?? '');
    $invitadoId = isset($_SESSION['invitado_id']) ? (int)$_SESSION['invitado_id'] : null;

    // Procesar imagen
    $result = $imageService->processUpload($file, (string)$evento['id']);

    if (!$result['success']) {
        $_SESSION['message'] = $result['error'];
        $_SESSION['message_type'] = 'error';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? "/invitacion/{$slug}/{$token}"));
        exit;
    }

    // Guardar en BD
    $fotoId = $fotoModel->create([
        'evento_id' => $evento['id'],
        'invitado_id' => $invitadoId,
        'archivo_original' => $file['name'],
        'archivo_path' => $result['path'],
        'archivo_url' => $result['url'],
        'descripcion' => $descripcion,
        'tamano_archivo' => $result['size'],
        'mime_type' => $result['mime'],
        'ancho' => $result['width'],
        'alto' => $result['height'],
    ]);

    if ($fotoId) {
        // Log actividad
        try {
            $db = Database::getInstance();
            $db->insert('actividades', [
                'evento_id' => $evento['id'],
                'invitado_id' => $invitadoId,
                'tipo_actividad' => 'foto_subida',
                'descripcion' => 'Foto subida al álbum',
                'metadata' => json_encode([
                    'foto_id' => $fotoId,
                    'archivo' => $file['name'],
                ]),
                'creado_en' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            error_log("Error logging foto activity: " . $e->getMessage());
        }

        $_SESSION['message'] = 'Foto subida correctamente. Será revisada antes de publicarse.';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Error guardando la foto';
        $_SESSION['message_type'] = 'error';
    }

    header('Location: /invitacion/' . $slug . '/' . $token . '#album');
    exit;
}

// GET - Mostrar formulario
// Solo generar CSRF token si no existe para evitar race condition en multi-tab
if (empty($_SESSION['csrf_token'])) {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrfToken;
} else {
    $csrfToken = $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Foto - <?= htmlspecialchars($evento['titulo_evento']) ?></title>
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
            <h1 class="font-serif text-2xl font-bold text-gray-900 mb-2">Subir Foto al Álbum</h1>
            <p class="text-gray-600 mb-6">Comparte tus fotos del evento. Serán revisadas antes de publicarse.</p>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="mb-6 p-4 rounded-lg <?= $_SESSION['message_type'] === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border">
                    <?= htmlspecialchars($_SESSION['message']) ?>
                    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-6" id="upload-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

                <div>
                    <label for="foto" class="block text-sm font-medium text-gray-700 mb-2">Seleccionar foto</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-primary-400 transition-colors" id="drop-zone">
                        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" class="hidden" required>
                        <label for="foto" class="cursor-pointer">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <p class="mt-2 text-gray-600">Arrastra tu foto aquí o haz clic para seleccionar</p>
                            <p class="text-sm text-gray-500 mt-1">JPG, PNG, WebP • Máx. 10MB</p>
                        </label>
                        <div id="preview" class="mt-4 hidden">
                            <img id="preview-img" src="" alt="Vista previa" class="max-h-48 mx-auto rounded-lg shadow">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-1">Descripción (opcional)</label>
                    <textarea name="descripcion" id="descripcion" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500" placeholder="Agrega un comentario o descripción..."></textarea>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-primary-600 text-white py-3 px-6 rounded-lg font-medium hover:bg-primary-700 transition-colors">
                        Subir Foto
                    </button>
                    <a href="/invitacion/<?= htmlspecialchars($slug) ?>/<?= htmlspecialchars($token) ?>#album" class="flex-1 bg-gray-100 text-gray-700 py-3 px-6 rounded-lg text-center font-medium hover:bg-gray-200 transition-colors">Cancelar</a>
                </div>
            </form>
        </div>
    </main>

    <script>
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('foto');
        const preview = document.getElementById('preview');
        const previewImg = document.getElementById('preview-img');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            dropZone.classList.add('border-primary-400', 'bg-primary-50');
        }

        function unhighlight(e) {
            dropZone.classList.remove('border-primary-400', 'bg-primary-50');
        }

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        }

        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
        });

        function handleFiles(files) {
            if (files.length === 0) return;
            
            const file = files[0];
            
            // Validar tipo
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                alert('Solo se permiten archivos JPG, PNG o WebP');
                return;
            }
            
            // Validar tamaño (10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert('El archivo no debe exceder 10MB');
                return;
            }

            previewImg.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            dropZone.querySelector('p').textContent = file.name;
        }

        // Validar antes de enviar
        document.getElementById('upload-form').addEventListener('submit', function(e) {
            if (!fileInput.files.length) {
                e.preventDefault();
                alert('Por favor selecciona una foto');
            }
        });
    </script>
</body>
</html>