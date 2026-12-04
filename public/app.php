<?php

/**
 * Frontpage / Tienda de plantillas
 * Punto de entrada principal
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Cargar variables de entorno
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

use Invita\Model\Plantilla;
use Invita\Model\Database;

// Iniciar sesión
session_start();

// Conexión BD (singleton)
$db = Database::getInstance();
$plantillaModel = new Plantilla($db);

// Obtener filtros
$categoria = $_GET['categoria'] ?? '';
$search = $_GET['search'] ?? '';
$precioMin = $_GET['precio_min'] ?? '';
$precioMax = $_GET['precio_max'] ?? '';

// Obtener plantillas
$filters = [];
if ($categoria) $filters['categoria'] = $categoria;
if ($precioMin) $filters['precio_min'] = $precioMin;
if ($precioMax) $filters['precio_max'] = $precioMax;

$plantillas = $plantillaModel->getActive($filters);

// Filtrar por búsqueda en PHP (para simplicidad, en producción usar SQL)
if ($search) {
    $searchLower = strtolower($search);
    $plantillas = array_filter($plantillas, function($p) use ($searchLower) {
        return stripos($p['nombre'], $searchLower) !== false 
            || stripos($p['descripcion'], $searchLower) !== false
            || stripos($p['categoria'], $searchLower) !== false;
    });
}

// Obtener categorías para filtro
$categorias = $plantillaModel->getCategories();

// Determinar usuario logueado
$usuario = null;
if (isset($_SESSION['usuario_id'])) {
    $usuarioModel = new \Invita\Model\Usuario($db);
    $usuario = $usuarioModel->findById($_SESSION['usuario_id']);
}

?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invita - Invitaciones Digitales para Eventos</title>
    <meta name="description" content="Crea invitaciones digitales elegantes para bodas, XV años, bautizos y más. Plantillas personalizables, RSVP integrado y álbum de fotos.">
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
                            50: '#fdf8f3',
                            100: '#faeeda',
                            200: '#f6d8b5',
                            300: '#f0ba7a',
                            400: '#e89545',
                            500: '#e0751a',
                            600: '#d45a0d',
                            700: '#b0430b',
                            800: '#8e370f',
                            900: '#732f11',
                        }
                    }
                }
            }
    </script>
    <style>
        .font-serif { font-family: 'Playfair Display', serif; }
        .hero-bg { background: linear-gradient(135deg, #fdf8f3 0%, #faeeda 100%); }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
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
                    <?php if ($usuario): ?>
                        <div class="flex items-center space-x-4">
                            <a href="/cliente/panel.php" class="text-gray-600 hover:text-primary-600 font-medium">Mi Panel</a>
                            <a href="/logout.php" class="text-gray-600 hover:text-primary-600 font-medium">Cerrar sesión</a>
                        </div>
                    <?php else: ?>
                        <a href="/login.php" class="text-gray-600 hover:text-primary-600 font-medium">Iniciar sesión</a>
                        <a href="/registro.php" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors font-medium">Registrarse</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <main class="flex-1">
        <section class="hero-bg py-20 lg:py-32">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h1 class="font-serif text-5xl lg:text-7xl font-bold text-gray-900 mb-6">
                    Invitaciones que <span class="text-primary-600">cautivan</span>
                </h1>
                <p class="text-xl text-gray-600 mb-10 max-w-3xl mx-auto">
                    Crea invitaciones digitales elegantes para bodas, XV años, bautizos y eventos especiales. 
                    Personaliza, comparte por WhatsApp y gestiona confirmaciones en tiempo real.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="#plantillas" class="bg-primary-600 text-white px-8 py-4 rounded-lg text-lg font-medium hover:bg-primary-700 transition-colors shadow-lg">
                        Ver Plantillas
                    </a>
                    <a href="#como-funciona" class="bg-white text-primary-600 border-2 border-primary-600 px-8 py-4 rounded-lg text-lg font-medium hover:bg-primary-50 transition-colors">
                        Cómo funciona
                    </a>
                </div>
            </div>
        </section>

        <!-- Categorías -->
        <section id="categorias" class="py-16 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-serif text-3xl lg:text-4xl font-bold text-gray-900 text-center mb-12">
                    Categorías populares
                </h2>
                <div class="flex flex-wrap justify-center gap-4">
                    <?php foreach ($categorias as $cat): ?>
                        <a href="?categoria=<?= urlencode($cat) ?>" class="px-6 py-3 bg-gray-100 hover:bg-primary-100 text-gray-700 hover:text-primary-700 rounded-full font-medium transition-colors">
                            <?= htmlspecialchars($cat) ?>
                        </a>
                    <?php endforeach; ?>
                    <a href="#plantillas" class="px-6 py-3 bg-primary-600 text-white rounded-full font-medium">Ver todas</a>
                </div>
            </div>
        </section>

        <!-- Plantillas -->
        <section id="plantillas" class="py-16 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-12">
                    <div>
                        <h2 class="font-serif text-3xl lg:text-4xl font-bold text-gray-900">
                            Nuestras Plantillas
                        </h2>
                        <p class="text-gray-600 mt-2">Elige la perfecta para tu evento</p>
                    </div>
                    <form method="GET" class="mt-4 lg:mt-0">
                        <div class="flex gap-2">
                            <input type="text" name="search" placeholder="Buscar plantillas..." value="<?= htmlspecialchars($search) ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 w-64">
                            <select name="categoria" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                <option value="">Todas las categorías</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat) ?>" <?= $categoria === $cat ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">Filtrar</button>
                        </div>
                    </form>
                </div>

                <?php if (empty($plantillas)): ?>
                    <div class="text-center py-16">
                        <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <h3 class="mt-4 text-lg font-medium text-gray-900">No se encontraron plantillas</h3>
                        <p class="mt-2 text-gray-500">Intenta con otros filtros o búsqueda</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        <?php foreach ($plantillas as $plantilla): ?>
                            <article class="bg-white rounded-xl shadow-sm overflow-hidden card-hover transition-all duration-300 border border-gray-100">
                                <div class="aspect-video bg-gray-100 relative overflow-hidden">
                                    <?php if ($plantilla['imagen_principal']): ?>
                                        <img src="<?= htmlspecialchars($plantilla['imagen_principal']) ?>" alt="<?= htmlspecialchars($plantilla['nombre']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full bg-gradient-to-br from-primary-100 to-primary-200 flex items-center justify-center">
                                            <svg class="w-16 h-16 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($plantilla['precio'] == 0): ?>
                                        <span class="absolute top-3 left-3 bg-green-500 text-white text-xs font-bold px-2 py-1 rounded-full">GRATIS</span>
                                    <?php elseif ($plantilla['precio_promocional'] && $plantilla['precio_promocional'] < $plantilla['precio']): ?>
                                        <span class="absolute top-3 left-3 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full">OFERTA</span>
                                    <?php endif; ?>
                                </div>
                                <div class="p-5">
                                    <span class="inline-block bg-primary-50 text-primary-700 text-xs font-bold px-2 py-1 rounded mb-2">
                                        <?= htmlspecialchars($plantilla['categoria']) ?>
                                    </span>
                                    <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">
                                        <?= htmlspecialchars($plantilla['nombre']) ?>
                                    </h3>
                                    <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                                        <?= htmlspecialchars($plantilla['descripcion']) ?>
                                    </p>
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <?php 
                                                $precio = (float)$plantilla['precio'];
                                                $precioPromo = $plantilla['precio_promocional'] ? (float)$plantilla['precio_promocional'] : null;
                                            ?>
                                            <?php if ($precioPromo !== null && $precioPromo < $precio): ?>
                                                <span class="text-sm text-gray-400 line-through">$<?= number_format($precio, 2) ?></span>
                                                <span class="font-serif text-2xl font-bold text-primary-600 ml-2">$<?= number_format($precioPromo, 2) ?></span>
                                            <?php else: ?>
                                                <span class="font-serif text-2xl font-bold text-gray-900">$<?= number_format($precio, 2) ?></span>
                                            <?php endif; ?>
                                            <span class="text-gray-500 text-sm"> MXN</span>
                                        </div>
                                        <a href="/plantilla/<?= htmlspecialchars($plantilla['slug']) ?>" class="text-primary-600 hover:text-primary-700 font-medium text-sm">
                                            Ver detalles →
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Cómo funciona -->
        <section id="como-funciona" class="py-16 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-serif text-3xl lg:text-4xl font-bold text-gray-900 text-center mb-12">
                    ¿Cómo funciona?
                </h2>
                <div class="grid md:grid-cols-3 gap-8">
                    <div class="text-center p-6">
                        <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </div>
                        <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">Elige tu plantilla</h3>
                        <p class="text-gray-600">Explora nuestra colección y elige la que mejor se adapte a tu evento</p>
                    </div>
                    <div class="text-center p-6">
                        <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">Personaliza</h3>
                        <p class="text-gray-600">Agrega tus fotos, textos, colores y detalles del evento</p>
                    </div>
                    <div class="text-center p-6">
                        <div class="w-16 h-16 bg-primary-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                            </svg>
                        </div>
                        <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">Comparte y gestiona</h3>
                        <p class="text-gray-600">Envía por WhatsApp, recibe confirmaciones y descarga fotos</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Precios -->
        <section id="precios" class="py-16 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="font-serif text-3xl lg:text-4xl font-bold text-gray-900 text-center mb-12">
                    Precios simples y transparentes
                </h2>
                <div class="grid md:grid-cols-3 gap-8 max-w-4xl mx-auto">
                    <div class="bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                        <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">Gratis</h3>
                        <div class="font-serif text-4xl font-bold text-gray-900 mb-2">$0<span class="text-gray-500 text-xl">/evento</span></div>
                        <ul class="space-y-3 text-gray-600 mb-6">
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Plantillas básicas</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>RSVP ilimitado</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Álbum de fotos (hasta 50)</li>
                        </ul>
                        <button class="w-full bg-gray-100 text-gray-700 py-3 px-6 rounded-lg font-medium hover:bg-gray-200 transition-colors">Comenzar gratis</button>
                    </div>
                    <div class="bg-primary-600 p-8 rounded-xl shadow-xl text-white relative overflow-hidden">
                        <span class="absolute top-3 right-3 bg-yellow-400 text-gray-900 text-xs font-bold px-2 py-1 rounded-full">POPULAR</span>
                        <h3 class="font-serif text-xl font-bold mb-2">Premium</h3>
                        <div class="font-serif text-4xl font-bold mb-2">$299<span class="text-primary-200 text-xl">/evento</span></div>
                        <ul class="space-y-3 mb-6">
                            <li class="flex items-center"><svg class="w-5 h-5 text-yellow-300 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Todas las plantillas Premium</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-yellow-300 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>RSVP + recordatorios automáticos</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-yellow-300 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Álbum ilimitado + descarga ZIP</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-yellow-300 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Dominio personalizado</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-yellow-300 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Soporte prioritario</li>
                        </ul>
                        <button class="w-full bg-yellow-400 text-gray-900 py-3 px-6 rounded-lg font-bold hover:bg-yellow-300 transition-colors">Elegir Premium</button>
                    </div>
                    <div class="bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                        <h3 class="font-serif text-xl font-bold text-gray-900 mb-2">Evento Único</h3>
                        <div class="font-serif text-4xl font-bold text-gray-900 mb-2">$149<span class="text-gray-500 text-xl">/evento</span></div>
                        <ul class="space-y-3 text-gray-600 mb-6">
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Una plantilla Premium</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>RSVP completo</li>
                            <li class="flex items-center"><svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"></path></svg>Álbum 100 fotos</li>
                        </ul>
                        <button class="w-full bg-primary-600 text-white py-3 px-6 rounded-lg font-medium hover:bg-primary-700 transition-colors">Comprar ahora</button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <a href="/" class="font-serif text-2xl font-bold">Invita</a>
                    <p class="mt-4 text-gray-400 text-sm">Invitaciones digitales elegantes para tus momentos especiales.</p>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Producto</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#plantillas" class="hover:text-white transition-colors">Plantillas</a></li>
                        <li><a href="#precios" class="hover:text-white transition-colors">Precios</a></li>
                        <li><a href="#como-funciona" class="hover:text-white transition-colors">Cómo funciona</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Soporte</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">Centro de ayuda</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Contacto</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">Legal</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition-colors">Privacidad</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Términos</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Cookies</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400 text-sm">
                <p>&copy; <?= date('Y') ?> Invita. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Modal Login/Registro -->
    <div id="auth-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-carbon/40 backdrop-blur-sm">
        <div class="modal-content max-w-md w-full bg-marfil rounded-2xl shadow-xl transform transition-all">
            <!-- Header -->
            <header class="flex items-center justify-between p-6 border-b border-gris-suave">
                <h2 id="auth-modal-title" class="font-editorial text-xl font-medium text-carbon">Iniciar sesión</h2>
                <button type="button" id="close-modal" class="p-2.5 text-carbon/50 hover:text-carbon hover:bg-gris-suave rounded-xl transition">✕</button>
            </header>
            
            <!-- Login Form -->
            <div id="form-login" class="p-6 space-y-5" style="display: block;">
                <div class="flex mb-6 border-b border-gris-suave">
                    <button type="button" id="switch-login" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors border-dorado text-dorado">
                        Iniciar sesión
                    </button>
                    <button type="button" id="switch-register" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors border-transparent text-carbon/50">
                        Regístrate
                    </button>
                </div>
                
                <form id="form-login" class="space-y-5" method="POST">
                    <div>
                        <label class="block text-sm font-medium text-carbon mb-1.5">Email</label>
                        <input type="email" name="email" id="login-email" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-carbon mb-1.5">Contraseña</label>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-sm font-medium text-carbon">Contraseña</label>
                            <a href="#" class="text-sm text-dorado hover:underline">¿Olvidaste tu contraseña?</a>
                        </div>
                        <input type="password" name="password" id="login-password" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="••••••••">
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="remember" id="login-remember" class="w-4 h-4 text-dorado border-gris-suave rounded focus:ring-dorado">
                        <label for="login-remember" class="text-sm text-carbon/70 cursor-pointer">Recordarme</label>
                    </div>
                    <button type="submit" class="w-full py-3.5 bg-dorado text-carbon font-medium rounded-xl hover:bg-dorado-suave hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                        <span>Iniciar sesión</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </button>
                </form>
                <div class="mt-6 text-center text-sm text-carbon/50">
                    <span>¿No tienes cuenta? </span>
                    <button type="button" id="switch-register" class="text-dorado font-medium hover:underline">Regístrate</button>
                </div>
            </div>

            <!-- Register Form -->
            <div id="form-register" class="p-6 space-y-5" style="display: none;">
                <div class="flex mb-6 border-b border-gris-suave">
                    <button type="button" id="switch-login" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors border-transparent text-carbon/50">
                        Iniciar sesión
                    </button>
                    <button type="button" id="switch-register" class="flex-1 py-3 px-4 border-b-2 font-medium text-sm transition-colors border-dorado text-dorado">
                        Regístrate
                    </button>
                </div>
                
                <form id="form-register" class="space-y-5" method="POST" action="/registro.php">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Nombre(s) *</label>
                            <input type="text" name="nombre" id="register-nombre" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="María">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Apellido paterno *</label>
                            <input type="text" name="apellido_paterno" id="register-apellido_paterno" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="González">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-carbon mb-1.5">Apellido materno</label>
                        <input type="text" name="apellido_materno" id="register-apellido_materno" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="López">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-carbon mb-1.5">Email *</label>
                        <input type="email" name="email" id="register-email" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Teléfono</label>
                            <input type="tel" name="telefono" id="register-telefono" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="55 1234 5678">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Celular *</label>
                            <input type="tel" name="celular" id="register-celular" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="55 1234 5678">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-carbon mb-1.5">Email *</label>
                        <input type="email" name="email" id="register-email" required class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="tu@email.com">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Contraseña (mín. 8 caracteres) *</label>
                            <input type="password" name="password" id="register-password" required minlength="8" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="••••••••">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-carbon mb-1.5">Confirmar contraseña *</label>
                            <input type="password" name="password_confirm" id="register-password_confirm" required minlength="8" class="w-full px-4.5 py-3.5 border border-gris-suave rounded-xl focus:ring-2 focus:ring-dorado focus:border-transparent transition bg-marfil" placeholder="••••••••">
                        </div>
                    </div>
                    <div class="flex items-start">
                        <input type="checkbox" name="terminos" id="terminos" required class="h-4 w-4 text-dorado border-gris-suave rounded focus:ring-dorado mt-0.5">
                        <label for="terminos" class="ml-2 text-sm text-carbon/60">
                            Acepto los <a href="/terminos.php" class="text-dorado hover:underline">Términos y Condiciones</a> 
                            y la <a href="/privacidad.php" class="text-dorado hover:underline">Política de Privacidad</a>
                        </label>
                    </div>
                    <button type="submit" class="w-full py-3.5 bg-dorado text-carbon font-medium rounded-xl hover:bg-dorado-suave hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed">Crear cuenta</button>
                <div class="mt-6 text-center text-sm text-carbon/50">
                    <span>¿Ya tienes cuenta? </span>
                    <button type="button" id="switch-login" class="text-dorado font-medium hover:underline">Inicia sesión</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Smooth scroll para anclas
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>