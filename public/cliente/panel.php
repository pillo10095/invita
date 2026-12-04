<?php

/**
 * Panel del Cliente - Mis Eventos
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\Invitado;
use Invita\Model\FotoEvento;
use Invita\Model\Orden;
use Invita\Model\Database;

session_start();

// Verificar autenticación
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'cliente') {
    header('Location: /login.php');
    exit;
}

$db = Database::getInstance();
$eventoModel = new Evento($db);
$invitadoModel = new Invitado($db);
$fotoModel = new FotoEvento($db);
$ordenModel = new Orden($db);

$usuarioId = $_SESSION['usuario_id'];

// Obtener eventos del cliente
$eventos = $eventoModel->findByUsuario($usuarioId);

// Obtener órdenes del cliente
$ordenes = $ordenModel->findByUsuario($usuarioId);

// Stats globales
$stats = [
    'total_eventos' => count($eventos),
    'eventos_activos' => count(array_filter($eventos, fn($e) => $e['activo'])),
    'total_ordenes' => count($ordenes),
    'ordenes_aprobadas' => count(array_filter($ordenes, fn($o) => $o['estatus'] === 'aprobado')),
];

// Mensajes flash
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - Invita</title>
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
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Navegación principal">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="/" class="font-serif text-2xl font-bold text-primary-700">Invita</a>
                    <span class="ml-4 px-3 py-1 bg-primary-100 text-primary-700 text-sm font-medium rounded-full">Panel Cliente</span>
                </div>
                
                <div class="flex items-center space-x-6">
                    <a href="/" class="text-gray-600 hover:text-primary-600 font-medium">Ver sitio</a>
                    <a href="/logout.php" class="text-gray-600 hover:text-primary-600 font-medium">Cerrar sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Mensajes flash -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Eventos Totales</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total_eventos'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Eventos Activos</p>
                <p class="font-serif text-3xl font-bold text-green-600 mt-1"><?= $stats['eventos_activos'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Órdenes Totales</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total_ordenes'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Órdenes Aprobadas</p>
                <p class="font-serif text-3xl font-bold text-green-600 mt-1"><?= $stats['ordenes_aprobadas'] ?></p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="border-b border-gray-200 mb-6">
            <nav class="flex space-x-8" aria-label="Tabs">
                <button onclick="showTab('eventos')" id="tab-eventos" class="tab-btn py-4 px-1 border-b-2 font-medium text-sm border-primary-600 text-primary-600">Mis Eventos</button>
                <button onclick="showTab('ordenes')" id="tab-ordenes" class="tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">Mis Órdenes</button>
            </nav>
        </div>

        <!-- Tab Eventos -->
        <div id="panel-eventos" class="tab-panel">
            <?php if (empty($eventos)): ?>
                <div class="text-center py-16">
                    <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No tienes eventos aún</h3>
                    <p class="mt-2 text-gray-500">Compra una plantilla para crear tu primer evento</p>
                    <a href="/" class="mt-6 inline-block bg-primary-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors">Ir a la tienda</a>
                </div>
            <?php else: ?>
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($eventos as $evento): ?>
                        <article class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                            <div class="aspect-video bg-gray-100 relative overflow-hidden">
                                <?php if ($evento['imagen_portada']): ?>
                                    <img src="<?= htmlspecialchars($evento['imagen_portada']) ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center">
                                        <svg class="w-16 h-16 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute top-3 right-3">
                                    <span class="px-2 py-1 text-xs font-bold rounded-full
                                        <?= $evento['activo'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>">
                                        <?= $evento['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="p-5">
                                <h3 class="font-serif text-xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($evento['titulo_evento']) ?></h3>
                                <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($evento['descripcion'] ?? '') ?></p>
                                
                                <div class="space-y-2 text-sm text-gray-600 mb-4">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        <span><?= date('d/m/Y', strtotime($evento['fecha_evento'])) ?></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                        <span><?= htmlspecialchars($evento['lugar']) ?></span>
                                    </div>
                                </div>
                                
                                <div class="flex flex-wrap gap-2">
                                    <a href="/cliente/evento/<?= $evento['id'] ?>/editar.php" class="flex-1 bg-primary-600 text-white py-2 px-4 rounded-lg text-center text-sm font-medium hover:bg-primary-700 transition-colors">Editar</a>
                                    <a href="/invitacion/<?= htmlspecialchars($evento['slug_url']) ?>/<?= htmlspecialchars($evento['token_unico']) ?>" target="_blank" class="flex-1 bg-gray-100 text-gray-700 py-2 px-4 rounded-lg text-center text-sm font-medium hover:bg-gray-200 transition-colors">Ver</a>
                                    <button onclick="toggleEvento(<?= $evento['id'] ?>, <?= $evento['activo'] ? '0' : '1' ?>)" class="flex-1 <?= $evento['activo'] ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?> py-2 px-4 rounded-lg text-center text-sm font-medium hover:opacity-90 transition-colors">
                                        <?= $evento['activo'] ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab Órdenes -->
        <div id="panel-ordenes" class="tab-panel hidden">
            <?php if (empty($ordenes)): ?>
                <div class="text-center py-16">
                    <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a2 2 0 00-2-2H6a2 2 0 00-2 2v7m12 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-7m12 0l-4-4m0 0l4-4m-4 4h12"></path>
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900">No tienes órdenes</h3>
                    <p class="mt-2 text-gray-500">Tu primera compra aparecerá aquí</p>
                    <a href="/" class="mt-6 inline-block bg-primary-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-primary-700 transition-colors">Ir a la tienda</a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plantilla</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Monto</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($ordenes as $orden): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $orden['id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <?php 
                                            $db = Database::getInstance();
                                            $plantilla = $db->find('plantillas', 'id = :id', ['id' => $orden['plantilla_id']]);
                                            echo $plantilla ? htmlspecialchars($plantilla['nombre']) : 'N/A';
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= formatMXN($orden['monto']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                            <?= match($orden['estatus']) {
                                                'aprobado' => 'bg-green-100 text-green-800',
                                                'pendiente' => 'bg-yellow-100 text-yellow-800',
                                                'rechazado' => 'bg-red-100 text-red-800',
                                                'cancelado' => 'bg-gray-100 text-gray-800',
                                                'reembolsado' => 'bg-blue-100 text-blue-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            } ?>">
                                            <?= ucfirst($orden['estatus']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($orden['creado_en'])) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="/orden/<?= $orden['id'] ?>" class="text-primary-600 hover:text-primary-900">Ver</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-900 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-400 text-sm">&copy; <?= date('Y') ?> Invita. Panel de cliente.</p>
        </div>
    </footer>

    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('border-primary-600', 'text-primary-600');
                b.classList.add('border-transparent', 'text-gray-500');
            });
            
            document.getElementById('panel-' + tabName).classList.remove('hidden');
            document.getElementById('tab-' + tabName).classList.remove('border-transparent', 'text-gray-500');
            document.getElementById('tab-' + tabName).classList.add('border-primary-600', 'text-primary-600');
        }

        function toggleEvento(id, nuevoEstado) {
            if (confirm('¿Estás seguro?')) {
                fetch('/cliente/toggle_evento.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id, activo: nuevoEstado})
                }).then(r => r.json()).then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            }
        }
    </script>
</body>
</html>