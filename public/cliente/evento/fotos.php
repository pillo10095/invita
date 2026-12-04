<?php

/**
 * Álbum de fotos - Panel cliente
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\FotoEvento;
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
$fotoModel = new FotoEvento($db);

// Verificar que el evento pertenece al cliente
$evento = $eventoModel->findById($id);
if (!$evento || $evento['usuario_id'] !== $_SESSION['usuario_id']) {
    header('Location: /cliente/panel.php');
    exit;
}

$message = '';
$messageType = 'success';

// Acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'aprobar') {
        $fotoId = (int)($_POST['foto_id'] ?? 0);
        if ($fotoId) {
            $success = $fotoModel->approve($fotoId);
            $message = $success ? 'Foto aprobada' : 'Error aprobando';
            $messageType = $success ? 'success' : 'error';
        }
    } elseif ($action === 'rechazar') {
        $fotoId = (int)($_POST['foto_id'] ?? 0);
        if ($fotoId) {
            $success = $fotoModel->reject($fotoId);
            $message = $success ? 'Foto rechazada' : 'Error rechazando';
            $messageType = $success ? 'success' : 'error';
        }
    } elseif ($action === 'eliminar') {
        $fotoId = (int)($_POST['foto_id'] ?? 0);
        if ($fotoId) {
            $foto = $fotoModel->findById($fotoId);
            if ($foto && $foto['evento_id'] == $id) {
                $success = $fotoModel->delete($fotoId);
                $message = $success ? 'Foto eliminada' : 'Error eliminando';
                $messageType = $success ? 'success' : 'error';
            }
        }
    } elseif ($action === 'descargar_zip') {
        $fotos = $fotoModel->findByEvento($id, true);
        if (!empty($fotos)) {
            $zipService = new \Invita\Service\ZipService();
            $zipService->createEventAlbumZip($id, $fotos);
            exit;
        }
    }
}

// Obtener fotos (todas para admin, solo aprobadas para vista pública)
$fotos = $fotoModel->findByEvento($id, false);
$fotosAprobadas = array_filter($fotos, fn($f) => $f['aprobada']);
$fotosPendientes = array_filter($fotos, fn($f) => !$f['aprobada']);

$stats = [
    'total' => count($fotos),
    'aprobadas' => count($fotosAprobadas),
    'pendientes' => count($fotosPendientes),
    'tamano_total' => $fotoModel->getTotalSize($id),
];

$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Álbum de Fotos - <?= htmlspecialchars($evento['titulo_evento']) ?></title>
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
                    <a href="/cliente/evento/<?= $id ?>/editar.php" class="text-gray-600 hover:text-primary-600 font-medium">Editar Evento</a>
                    <a href="/cliente/evento/<?= $id ?>/invitados.php" class="text-gray-600 hover:text-primary-600 font-medium">Invitados</a>
                    <a href="/logout.php" class="text-gray-600 hover:text-primary-600 font-medium">Cerrar sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
            <div>
                <a href="/cliente/panel.php" class="text-primary-600 hover:underline text-sm mb-2 inline-block">← Volver al panel</a>
                <h1 class="font-serif text-3xl font-bold text-gray-900">Álbum de Fotos</h1>
                <p class="text-gray-600 mt-1"><?= htmlspecialchars($evento['titulo_evento']) ?></p>
            </div>
            <div class="flex gap-3">
                <a href="/cliente/panel.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">Mis Eventos</a>
                <a href="/cliente/evento/<?= $id ?>/editar.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">Editar Evento</a>
                <a href="/cliente/evento/<?= $id ?>/invitados.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">Invitados</a>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Total Fotos</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Aprobadas</p>
                <p class="font-serif text-3xl font-bold text-green-600 mt-1"><?= $stats['aprobadas'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Pendientes</p>
                <p class="font-serif text-3xl font-bold text-yellow-600 mt-1"><?= $stats['pendientes'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Tamaño Total</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= formatBytes($stats['tamano_total']) ?></p>
            </div>
        </div>

        <!-- Acciones -->
        <div class="flex flex-wrap gap-4 mb-6">
            <form method="POST" class="inline">
                <input type="hidden" name="action" value="descargar_zip">
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-700 transition-colors">
                    <svg class="w-5 h-5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3V14m-9 3h10"></path></svg>
                    Descargar Álbum (ZIP)
                </button>
            </form>
        </div>

        <!-- Mensajes -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <!-- Fotos Pendientes de Aprobación -->
        <?php if (!empty($fotosPendientes)): ?>
            <section class="mb-12">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="font-serif text-2xl font-bold text-gray-900">Pendientes de Aprobación (<?= count($fotosPendientes) ?>)</h2>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    <?php foreach ($fotosPendientes as $foto): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="aspect-square relative overflow-hidden">
                                <img src="<?= htmlspecialchars($foto['archivo_url']) ?>" alt="" class="w-full h-full object-cover">
                                <div class="absolute top-2 right-2 flex gap-1">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="aprobar">
                                        <input type="hidden" name="foto_id" value="<?= $foto['id'] ?>">
                                        <button type="submit" class="p-2 bg-green-600 text-white rounded-full hover:bg-green-700 transition-colors" title="Aprobar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="rechazar">
                                        <input type="hidden" name="foto_id" value="<?= $foto['id'] ?>">
                                        <button type="submit" class="p-2 bg-red-600 text-white rounded-full hover:bg-red-700 transition-colors" title="Rechazar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="p-3">
                                <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($foto['archivo_original']) ?></p>
                                <p class="text-xs text-gray-400"><?= formatBytes($foto['tamano_archivo']) ?> • <?= $foto['ancho'] ?>x<?= $foto['alto'] ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Fotos Aprobadas -->
        <section>
            <div class="flex items-center justify-between mb-6">
                <h2 class="font-serif text-2xl font-bold text-gray-900">Fotos Aprobadas (<?= count($fotosAprobadas) ?>)</h2>
                <?php if (!empty($fotosAprobadas)): ?>
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="descargar_zip">
                        <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-700 transition-colors text-sm">
                            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3V14m-9 3h10"></path></svg>
                            Descargar ZIP
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if (empty($fotosAprobadas)): ?>
                <div class="text-center py-16">
                    <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No hay fotos aprobadas</h3>
                    <p class="mt-2 text-gray-500">Las fotos aparecerán aquí al ser aprobadas</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    <?php foreach ($fotosAprobadas as $foto): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                            <div class="aspect-square relative overflow-hidden">
                                <a href="<?= htmlspecialchars($foto['archivo_url']) ?>" target="_blank">
                                    <img src="<?= htmlspecialchars($foto['archivo_url']) ?>" alt="" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                </a>
                                <div class="absolute bottom-2 left-2 right-2 flex justify-between">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="eliminar">
                                        <input type="hidden" name="foto_id" value="<?= $foto['id'] ?>">
                                        <button type="submit" onclick="return confirm('¿Eliminar esta foto?')" class="p-2 bg-red-600 text-white rounded-full hover:bg-red-700 transition-colors" title="Eliminar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v12M7 7h10"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="p-3">
                                <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($foto['archivo_original']) ?></p>
                                <p class="text-xs text-gray-400"><?= formatBytes($foto['tamano_archivo']) ?> • <?= $foto['ancho'] ?>x<?= $foto['alto'] ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="bg-gray-900 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-400 text-sm">Invitación creada con <a href="<?= $baseUrl ?>" class="text-primary-400 hover:underline">Invita</a></p>
            <p class="text-gray-500 text-xs mt-2">Álbum del evento: <?= htmlspecialchars($evento['titulo_evento']) ?></p>
        </div>
    </footer>

    <script>
        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }
    </script>
</body>
</html>