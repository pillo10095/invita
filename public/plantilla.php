<?php
/**
 * Plantilla detail page
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Plantilla;
use Invita\Model\Database;

$db = Database::getInstance();
$plantillaModel = new Plantilla($db);

$slug = $_GET['slug'] ?? '';
$plantilla = $plantillaModel->findBySlug($slug);

if (!$plantilla) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($plantilla['nombre']) ?> - Invita</title>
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
                    <a href="/" class="font-serif text-2xl font-bold text-primary-700" aria-label="Invita - Inicio">
                        Invita
                    </a>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#plantillas" class="text-gray-600 hover:text-primary-600 font-medium transition-colors">Plantillas</a>
                    <a href="#como-funciona" class="text-gray-600 hover:text-primary-600 font-medium transition-colors">Cómo funciona</a>
                    <a href="#precios" class="text-gray-600 hover:text-primary-600 font-medium transition-colors">Precios</a>
                </div>
                
                <div class="flex items-center space-x-4">
                    <?php if (isset($_SESSION['usuario_id'])): ?>
                        <?php if ($_SESSION['usuario_rol'] === 'admin'): ?>
                            <a href="/admin/" class="text-gray-600 hover:text-primary-600 font-medium">Panel Admin</a>
                        <?php else: ?>
                            <a href="/cliente/panel.php" class="text-gray-600 hover:text-primary-600 font-medium">Mi Panel</a>
                        <?php endif; ?>
                        <a href="/logout.php" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors font-medium">Cerrar sesión</a>
                    <?php else: ?>
                        <a href="/login.php" class="text-gray-600 hover:text-primary-600 font-medium">Iniciar sesión</a>
                        <a href="/registro.php" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors font-medium">Registrarse</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main class="flex-1">
        <!-- Plantilla Detail -->
        <section class="py-16 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid lg:grid-cols-2 gap-12 items-start">
                    <!-- Imagen Principal -->
                    <div class="relative">
                        <?php if ($plantilla['imagen_principal']): ?>
                            <img src="<?= htmlspecialchars($plantilla['imagen_principal']) ?>" 
                                 alt="<?= htmlspecialchars($plantilla['nombre']) ?>" 
                                 class="w-full aspect-[4/5] object-cover rounded-2xl shadow-xl">
                        <?php else: ?>
                            <div class="w-full aspect-[4/5] bg-gradient-to-br from-primary-100 to-primary-200 rounded-2xl flex items-center justify-center">
                                <svg class="w-24 h-24 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        <?php endif; ?>
                        
                        <div class="absolute top-4 right-4">
                            <span class="bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-sm font-medium text-gray-700">
                                <?= htmlspecialchars($plantilla['categoria']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Info y Compra -->
                    <div class="space-y-6">
                        <h1 class="font-serif text-4xl lg:text-5xl font-bold text-gray-900">
                            <?= htmlspecialchars($plantilla['nombre']) ?>
                        </h1>
                        
                        <p class="text-lg text-gray-600 leading-relaxed">
                            <?= htmlspecialchars($plantilla['descripcion']) ?>
                        </p>
                        
                        <!-- Precio -->
                        <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                            <div class="flex items-baseline gap-4">
                                <?php 
                                $precio = (float)$plantilla['precio'];
                                $precioPromo = $plantilla['precio_promocional'] ? (float)$plantilla['precio_promocional'] : null;
                                ?>
                                <?php if ($precioPromo && $precioPromo < $precio): ?>
                                    <span class="text-4xl font-bold text-primary-600">$<?= number_format($precioPromo, 0, ',', '.') ?> MXN</span>
                                    <span class="text-2xl text-gray-400 line-through">$<?= number_format($precio, 0, ',', '.') ?> MXN</span>
                                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">Oferta</span>
                                <?php elseif ($precio == 0): ?>
                                    <span class="text-4xl font-bold text-green-600">Gratis</span>
                                <?php else: ?>
                                    <span class="text-4xl font-bold text-gray-900">$<?= number_format($precio, 0, ',', '.') ?> MXN</span>
                                <?php endif; ?>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">Pago único • Acceso de por vida • Sin suscripciones</p>
                        </div>
                        
                        <!-- Características -->
                        <div class="space-y-3">
                            <h3 class="font-serif text-lg font-semibold text-gray-900">Incluye:</h3>
                            <ul class="space-y-2">
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Personalización completa de textos, colores e imágenes
                                </li>
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Cuenta regresiva automática
                                </li>
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Mapa interactivo con Google Maps / Waze
                                </li>
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Confirmación RSVP por WhatsApp
                                </li>
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Gestión de invitados con códigos QR
                                </li>
                                <li class="flex items-center text-gray-600">
                                    <svg class="w-5 h-5 text-green-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path>
                                    </svg>
                                    Álbum de fotos compartido
                                </li>
                            </ul>
                        </div>
                        
                        <!-- Botón Comprar -->
                        <?php if (isset($_SESSION['usuario_id'])): ?>
                            <form action="/crear_preferencia.php" method="POST" class="pt-4">
                                <input type="hidden" name="plantilla_id" value="<?= $plantilla['id'] ?>">
                                <button type="submit" class="w-full bg-primary-600 text-white py-4 px-8 rounded-xl text-lg font-semibold hover:bg-primary-700 transition-colors shadow-lg hover:shadow-xl">
                                    Comprar plantilla
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="/registro.php" class="w-full bg-primary-600 text-white py-4 px-8 rounded-xl text-lg font-semibold hover:bg-primary-700 transition-colors shadow-lg hover:shadow-xl block text-center">
                                Comprar plantilla
                            </a>
                            <p class="text-center text-sm text-gray-500 mt-2">Se te pedirá iniciar sesión o registrarte antes de pagar</p>
                        <?php endif; ?>
                        
                        <!-- Demo -->
                        <div class="pt-6 border-t border-gray-200">
                            <a href="/invitacion.php?e=<?= htmlspecialchars($plantilla['slug']) ?>&t=demo" 
                               target="_blank" 
                               class="inline-flex items-center gap-2 text-primary-600 hover:text-primary-700 font-medium transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                Ver demo en vivo
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Plantillas relacionadas -->
        <?php
        $related = $plantillaModel->getActive(['categoria' => $plantilla['categoria'], 'limit' => 3]);
        $related = array_filter($related, fn($p) => $p['id'] !== $plantilla['id']);
        $related = array_slice($related, 0, 3);
        
        if (!empty($related)):
        ?>
        <section class="py-16 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-serif text-3xl font-bold text-gray-900 text-center mb-12">
                    Otras plantillas de <?= htmlspecialchars($plantilla['categoria']) ?>
                </h2>
                <div class="grid md:grid-cols-3 gap-8">
                    <?php foreach ($related as $rel): ?>
                        <article class="bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-xl transition-shadow">
                            <?php if ($rel['imagen_principal']): ?>
                                <img src="<?= htmlspecialchars($rel['imagen_principal']) ?>" 
                                     alt="<?= htmlspecialchars($rel['nombre']) ?>" 
                                     class="w-full h-48 object-cover">
                            <?php else: ?>
                                <div class="w-full h-48 bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center">
                                    <svg class="w-16 h-16 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <div class="p-6">
                                <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">
                                    <?= htmlspecialchars($rel['nombre']) ?>
                                </h3>
                                <p class="text-gray-600 mb-4 line-clamp-2">
                                    <?= htmlspecialchars($rel['descripcion']) ?>
                                </p>
                                <a href="/plantilla/<?= htmlspecialchars($rel['slug']) ?>" 
                                   class="inline-flex items-center gap-1 text-primary-600 hover:text-primary-700 font-medium transition-colors">
                                    Ver detalles
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-carbon text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <a href="/" class="font-serif text-2xl font-bold text-primary-300">Invita</a>
                    <p class="mt-4 text-gray-400 text-sm">Invitaciones digitales elegantes para tus eventos más especiales.</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Plantillas</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#plantillas" class="hover:text-white transition-colors">Bodas</a></li>
                        <li><a href="#plantillas" class="hover:text-white transition-colors">XV Años</a></li>
                        <li><a href="#plantillas" class="hover:text-white transition-colors">Bautizos</a></li>
                        <li><a href="#plantillas" class="hover:text-white transition-colors">Cumpleaños</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Soporte</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">Preguntas frecuentes</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Contacto</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Términos y condiciones</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Política de privacidad</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Síguenos</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white transition-colors" aria-label="Instagram">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.163-6.162-6.163zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.441s.645 1.441 1.441 1.441c.795 0 1.439-.646 1.439-1.441s-.644-1.441-1.439-1.441z"></path></svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors" aria-label="Facebook">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"></path></svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors" aria-label="Twitter">
                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M23 3a10.9 10.9 0 01-3.14 1.53 4.48 4.48 0 00-7.86 3v1A10.66 10.66 0 013 4s-4 9 5 13a11.64 11.64 0 01-7 2c9 5 20 0 20-11.5a4.5 4.5 0 00-.08-.83A7.72 7.72 0 0023 3z"></path></svg>
                        </a>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400 text-sm">
                <p>&copy; <?= date('Y') ?> Invita. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>
</body>
</html>