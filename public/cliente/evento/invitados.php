<?php

/**
 * Gestión de invitados - Panel cliente
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../..');
$dotenv->load();

use Invita\Model\Evento;
use Invita\Model\Invitado;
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
$invitadoModel = new Invitado($db);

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
    
    if ($action === 'crear') {
        $data = [
            'evento_id' => $id,
            'nombre_completo' => trim($_POST['nombre_completo'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
        ];
        
        if (!$data['nombre_completo']) {
            $message = 'El nombre es obligatorio';
            $messageType = 'error';
        } else {
            $invitadoId = $invitadoModel->create($data);
            if ($invitadoId) {
                $message = 'Invitado agregado correctamente';
                $messageType = 'success';
            } else {
                $message = 'Error agregando invitado';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'eliminar') {
        $invitadoId = (int)($_POST['invitado_id'] ?? 0);
        if ($invitadoId) {
            // Verificar que pertenece al evento
            $invitado = $invitadoModel->findById($invitadoId);
            if ($invitado && $invitado['evento_id'] == $id) {
                $success = $invitadoModel->delete($invitadoId);
                $message = $success ? 'Invitado eliminado' : 'Error eliminando';
                $messageType = $success ? 'success' : 'error';
            }
        }
    } elseif ($action === 'importar_csv') {
        // Importar CSV
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if ($handle) {
                $header = fgetcsv($handle); // Saltar cabecera
                $importados = 0;
                $errores = 0;
                
                while (($row = fgetcsv($handle)) !== false) {
                    if (count($row) >= 1 && trim($row[0])) {
                        $data = [
                            'evento_id' => $id,
                            'nombre_completo' => trim($row[0]),
                            'email' => $row[1] ?? '',
                            'telefono' => $row[2] ?? '',
                        ];
                        if ($data['nombre_completo']) {
                            $result = $invitadoModel->create($data);
                            if ($result) $importados++; else $errores++;
                        }
                    }
                }
                fclose($handle);
                $message = "Importados: $importados, Errores: $errores";
                $messageType = $errores > 0 ? 'error' : 'success';
            }
        }
    }
}

// Obtener invitados
$invitados = $invitadoModel->findByEvento($id);
$stats = $invitadoModel->getStats($id);

$baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
$rsvpBaseUrl = $baseUrl . '/invitacion/' . $evento['slug_url'] . '/' . $evento['token_unico'];
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Invitados - <?= htmlspecialchars($evento['titulo_evento']) ?></title>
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
                    <a href="/cliente/evento/<?= $id ?>/fotos.php" class="text-gray-600 hover:text-primary-600 font-medium">Fotos</a>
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
                <h1 class="font-serif text-3xl font-bold text-gray-900">Gestionar Invitados</h1>
                <p class="text-gray-600 mt-1"><?= htmlspecialchars($evento['titulo_evento']) ?></p>
            </div>
            <div class="flex gap-3">
                <a href="/invitacion/<?= htmlspecialchars($evento['slug_url']) ?>/<?= htmlspecialchars($evento['token_unico']) ?>" target="_blank" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">Ver invitación</a>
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
                <p class="text-gray-500 text-sm">Total Invitados</p>
                <p class="font-serif text-3xl font-bold text-gray-900 mt-1"><?= $stats['total'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Confirmados</p>
                <p class="font-serif text-3xl font-bold text-green-600 mt-1"><?= $stats['confirmados'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Rechazados</p>
                <p class="font-serif text-3xl font-bold text-red-600 mt-1"><?= $stats['rechazados'] ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-500 text-sm">Pendientes</p>
                <p class="font-serif text-3xl font-bold text-yellow-600 mt-1"><?= $stats['pendientes'] ?></p>
            </div>
        </div>

        <!-- Acciones -->
        <div class="flex flex-wrap gap-4 mb-6">
            <button onclick="openModal('crear')" class="bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-700 transition-colors">
                <svg class="w-5 h-5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Agregar Invitado
            </button>
            <button onclick="openModal('importar')" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">
                <svg class="w-5 h-5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3V14m-9 3h10"></path></svg>
                Importar CSV
            </button>
            <a href="/invitacion/<?= htmlspecialchars($evento['slug_url']) ?>/<?= htmlspecialchars($evento['token_unico']) ?>" target="_blank" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-medium hover:bg-gray-200 transition-colors">Ver invitación</a>
        </div>

        <!-- Mensajes -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border-green-200' : 'bg-red-50 text-red-800 border-red-200' ?> border flex items-center justify-between">
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()" class="text-gray-500 hover:text-gray-700">×</button>
            </div>
        <?php endif; ?>

        <!-- Tabla de invitados -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teléfono</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">RSVP</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acompañantes</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enlace RSVP</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($invitados)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H7v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                    <p class="mt-2 text-gray-600">No hay invitados aún</p>
                                    <p class="text-gray-500 text-sm">Agrega el primer invitado</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($invitados as $invitado): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($invitado['nombre_completo']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($invitado['email'] ?? '-') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= htmlspecialchars($invitado['telefono'] ?? '-') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                            <?= $invitado['respuesta_rsvp'] === 'confirmado' ? 'bg-green-100 text-green-800' : 
                                                ($invitado['respuesta_rsvp'] === 'rechazado' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') ?>">
                                            <?= ucfirst($invitado['respuesta_rsvp']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= (int)$invitado['num_acompanantes'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="<?= $baseUrl ?>/invitacion/<?= htmlspecialchars($evento['slug_url']) ?>/<?= htmlspecialchars($evento['token_unico']) ?>?rsvp=<?= htmlspecialchars($invitado['token_rsvp']) ?>" target="_blank" class="text-primary-600 hover:underline text-sm">
                                            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l4-4z"></path></svg>
                                            Enlace
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button onclick="deleteInvitado(<?= $invitado['id'] ?>)" class="text-red-600 hover:text-red-900">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v12M7 7h10"></path></svg>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Crear Invitado -->
    <div id="modal-crear" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <h3 class="font-serif text-xl font-bold text-gray-900">Agregar Invitado</h3>
                <button onclick="closeModal('crear')" class="text-gray-500 hover:text-gray-700 text-2xl">×</button>
            </div>
            <form method="POST" class="p-6 space-y-4" id="form-crear">
                <input type="hidden" name="action" value="crear">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo *</label>
                    <input type="text" name="nombre_completo" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
                    <input type="tel" name="telefono" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500" placeholder="55 1234 5678">
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeModal('crear')" class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-lg font-medium hover:bg-gray-200 transition-colors">Cancelar</button>
                    <button type="submit" class="flex-1 bg-primary-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-primary-700 transition-colors">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Importar CSV -->
    <div id="modal-importar" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <h3 class="font-serif text-xl font-bold text-gray-900">Importar CSV</h3>
                <button onclick="closeModal('importar')" class="text-gray-500 hover:text-gray-700 text-2xl">×</button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4" id="form-importar">
                <input type="hidden" name="action" value="importar_csv">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Archivo CSV</label>
                    <input type="file" name="csv_file" accept=".csv" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                </div>
                <p class="text-sm text-gray-500">Formato: Nombre, Email, Teléfono (sin cabecera)</p>
                <p class="text-sm text-gray-500">Ejemplo: Juan Pérez,juan@email.com,5512345678</p>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeModal('importar')" class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-lg font-medium hover:bg-gray-200 transition-colors">Cancelar</button>
                    <button type="submit" class="flex-1 bg-primary-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-primary-700 transition-colors">Importar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(name) {
            document.getElementById('modal-' + name).classList.remove('hidden');
            document.getElementById('modal-' + name).classList.add('flex');
        }
        
        function closeModal(name) {
            document.getElementById('modal-' + name).classList.add('hidden');
            document.getElementById('modal-' + name).classList.remove('flex');
        }

        function deleteInvitado(id) {
            if (confirm('¿Eliminar este invitado?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="eliminar"><input type="hidden" name="invitado_id" value="' + id + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Cerrar modales con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="modal-"]').forEach(m => {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                });
            });
        });

        // Cerrar modal al hacer clic fuera
        document.querySelectorAll('[id^="modal-"]').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal(modal.id.replace('modal-', ''));
            });
        });
    </script>
</body>
</html>