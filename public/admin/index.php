<?php

/**
 * Admin Panel - Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

use Invita\Model\Usuario;
use Invita\Model\Plantilla;
use Invita\Model\Orden;
use Invita\Model\Evento;
use Invita\Model\Database;

session_start();

/**
 * Formatear cantidad como moneda MXN
 */
function formatMXN($amount): string {
    return '$' . number_format((float)$amount, 2, '.', ',') . ' MXN';
}

// Verificar autenticación admin
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
    header('Location: /admin/login.php');
    exit;
}

$db = Database::getInstance();
$usuarioModel = new Usuario($db);
$plantillaModel = new Plantilla($db);
$ordenModel = new Orden($db);
$eventoModel = new Evento($db);

// Stats globales
$stats = [
    'total_usuarios' => $db->query("SELECT COUNT(*) as c FROM usuarios WHERE rol = 'cliente'")[0]['c'] ?? 0,
    'total_plantillas' => $db->query("SELECT COUNT(*) as c FROM plantillas WHERE activo = 1")[0]['c'] ?? 0,
    'total_ordenes' => $ordenModel->getStats()['total'] ?? 0,
    'ordenes_pendientes' => $ordenModel->getStats()['pendientes'] ?? 0,
    'total_eventos' => $db->query("SELECT COUNT(*) as c FROM eventos WHERE activo = 1")[0]['c'] ?? 0,
    'ingresos_totales' => $ordenModel->getStats()['ingresos'] ?? 0,
];

// Órdenes recientes
$ordenesRecientes = $db->query(
    "SELECT o.*, u.nombre, u.apellido_paterno, p.nombre as plantilla_nombre 
     FROM ordenes o
     JOIN usuarios u ON o.usuario_id = u.id
     JOIN plantillas p ON o.plantilla_id = p.id
     ORDER BY o.creado_en DESC LIMIT 10"
);

// Eventos recientes
$eventosRecientes = $db->query(
    "SELECT e.*, u.nombre, u.apellido_paterno, p.nombre as plantilla_nombre
     FROM eventos e
     JOIN usuarios u ON e.usuario_id = u.id
     JOIN plantillas p ON e.plantilla_id = p.id
     ORDER BY e.creado_en DESC LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Invita</title>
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
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Navegación admin">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="/admin/" class="font-serif text-2xl font-bold text-primary-700">Invita Admin</a>
                </div>
                
                <div class="flex items-center space-x-6">
                    <a href="/" class="text-gray-600 hover:text-primary-600 font-medium">Ver sitio</a>
                    <a href="/admin/ordenes" class="text-gray-600 hover:text-primary-600 font-medium">Órdenes</a>
                    <a href="/admin/plantillas" class="text-gray-600 hover:text-primary-600 font-medium">Plantillas</a>
                    <a href="/admin/usuarios" class="text-gray-600 hover:text-primary-600 font-medium">Usuarios</a>
                    <a href="/logout.php" class="text-gray-600 hover:text-primary-600 font-medium">Cerrar sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Usuarios</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total_usuarios'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Plantillas</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total_plantillas'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Órdenes Totales</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total_ordenes'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Pendientes</p>
                <p class="font-serif text-3xl font-bold text-yellow-600 mt-1"><?= $stats['ordenes_pendientes'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Eventos Activos</p>
                <p class="font-serif text-3xl font-bold text-green-600 mt-1"><?= $stats['total_eventos'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Ingresos Totales</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= formatMXN($stats['ingresos_totales']) ?></p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="border-b border-gray-200 mb-6">
            <nav class="flex space-x-8" aria-label="Tabs admin">
                <button onclick="showAdminTab('ordenes')" id="admin-tab-ordenes" class="admin-tab-btn py-4 px-1 border-b-2 font-medium text-sm border-primary-600 text-primary-600">Órdenes</button>
                <button onclick="showAdminTab('plantillas')" id="admin-tab-plantillas" class="admin-tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">Plantillas</button>
                <button onclick="showAdminTab('usuarios')" id="admin-tab-usuarios" class="admin-tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">Usuarios</button>
                <button onclick="showAdminTab('eventos')" id="admin-tab-eventos" class="admin-tab-btn py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">Eventos</button>
            </nav>
        </div>

        <!-- Panel Órdenes -->
        <div id="admin-panel-ordenes" class="admin-tab-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plantilla</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Monto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($ordenesRecientes as $orden): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $orden['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?= htmlspecialchars($orden['nombre'] . ' ' . $orden['apellido_paterno']) ?><br>
                                    <span class="text-xs text-gray-400"><?= htmlspecialchars($orden['payer_email'] ?? $orden['email']) ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($orden['plantilla_nombre']) ?></td>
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
                                    <a href="/admin/ordenes/<?= $orden['id'] ?>" class="text-primary-600 hover:text-primary-900">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Panel Plantillas -->
        <div id="admin-panel-plantillas" class="admin-tab-panel hidden">
            <div class="flex justify-between items-center mb-6">
                <h2 class="font-serif text-2xl font-bold text-gray-900">Gestión de Plantillas</h2>
                <a href="/admin/plantillas/crear" class="bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-700 transition-colors">Nueva Plantilla</a>
            </div>
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <?php
                $plantillas = $db->query("SELECT * FROM plantillas ORDER BY orden ASC, creado_en DESC");
                foreach ($plantillas as $p): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                        <div class="aspect-video bg-gray-100 relative overflow-hidden">
                            <?php if ($p['imagen_principal']): ?>
                                <img src="<?= htmlspecialchars($p['imagen_principal']) ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center">
                                    <svg class="w-16 h-16 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <?php if (!$p['activo']): ?>
                                <span class="absolute top-3 right-3 px-2 py-1 bg-red-100 text-red-800 text-xs font-bold rounded-full">Inactiva</span>
                            <?php endif; ?>
                        </div>
                        <div class="p-5">
                            <span class="inline-block bg-primary-50 text-primary-700 text-xs font-bold px-2 py-1 rounded mb-2">
                                <?= htmlspecialchars($p['categoria']) ?>
                            </span>
                            <h3 class="font-serif text-xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($p['nombre']) ?></h3>
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars($p['descripcion']) ?></p>
                            <div class="flex items-center justify-between">
                                <div>
                                    <?php if ($p['precio_promocional'] && $p['precio_promocional'] < $p['precio']): ?>
                                        <span class="text-sm text-gray-400 line-through">$<?= number_format($p['precio'], 2) ?></span>
                                        <span class="font-serif text-2xl font-bold text-primary-600 ml-2">$<?= number_format($p['precio_promocional'], 2) ?></span>
                                    <?php else: ?>
                                        <span class="font-serif text-2xl font-bold text-gray-900">$<?= number_format($p['precio'], 2) ?></span>
                                    <?php endif; ?>
                                    <span class="text-gray-500 text-sm"> MXN</span>
                                </div>
                                <div class="flex gap-2 mt-4">
                                    <a href="/admin/plantillas/<?= $p['id'] ?>/editar" class="flex-1 bg-primary-600 text-white py-2 px-4 rounded-lg text-center text-sm font-medium hover:bg-primary-700 transition-colors">Editar</a>
                                    <button onclick="togglePlantilla(<?= $p['id'] ?>, <?= $p['activo'] ? '0' : '1' ?>)" class="flex-1 <?= $p['activo'] ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?> py-2 px-4 rounded-lg text-center text-sm font-medium hover:opacity-90 transition-colors">
                                        <?= $p['activo'] ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Panel Usuarios -->
        <div id="admin-panel-usuarios" class="admin-tab-panel hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rol</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Último Acceso</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php
                        $usuarios = $db->query("SELECT * FROM usuarios ORDER BY creado_en DESC");
                        foreach ($usuarios as $u): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $u['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido_paterno'] . ' ' . $u['apellido_materno']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($u['email']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                        <?= $u['rol'] === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' ?>">
                                        <?= ucfirst($u['rol']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                        <?= $u['activo'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : 'Nunca' ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="/admin/usuarios/<?= $u['id'] ?>/editar" class="text-primary-600 hover:text-primary-900">Editar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Panel Eventos -->
        <div id="admin-panel-eventos" class="admin-tab-panel hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Título</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha Evento</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($eventosRecientes as $evento): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $evento['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($evento['titulo_evento']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($evento['nombre'] . ' ' . $evento['apellido_paterno']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= date('d/m/Y', strtotime($evento['fecha_evento'])) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                        <?= $evento['activo'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                        <?= $evento['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="/admin/eventos/<?= $evento['id'] ?>" class="text-primary-600 hover:text-primary-900">Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer class="bg-gray-900 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-400 text-sm">&copy; <?= date('Y') ?> Invita Admin.</p>
        </div>
    </footer>

    <script>
        function showAdminTab(tabName) {
            document.querySelectorAll('.admin-tab-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.admin-tab-btn').forEach(b => {
                b.classList.remove('border-primary-600', 'text-primary-600');
                b.classList.add('border-transparent', 'text-gray-500');
            });
            
            document.getElementById('admin-panel-' + tabName).classList.remove('hidden');
            document.getElementById('admin-tab-' + tabName).classList.remove('border-transparent', 'text-gray-500');
            document.getElementById('admin-tab-' + tabName).classList.add('border-primary-600', 'text-primary-600');
        }
    </script>
</body>
</html>