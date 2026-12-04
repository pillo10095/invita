-- =============================================================================
-- INVITA - Seed Data for Development/Testing
-- Run AFTER 01_create_database.sql
-- =============================================================================

USE `invitaciones_saas`;

-- =============================================================================
-- CONFIGURACION - Platform settings
-- =============================================================================
INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`, `tipo`) VALUES
('app_name', 'Invita', 'Nombre de la plataforma', 'string'),
('app_url', 'https://tudominio.com', 'URL base de la aplicación', 'string'),
('mp_webhook_url', '', 'URL del webhook de Mercado Pago', 'string'),
('upload_max_size', '10485760', 'Tamaño máximo de subida en bytes (10MB)', 'int'),
('upload_path', 'public/uploads', 'Ruta base para uploads', 'string'),
('max_fotos_evento', '100', 'Máximo de fotos por evento (premium)', 'int'),
('max_fotos_free', '50', 'Máximo fotos en plan gratis', 'int'),
('max_fotos_premium', '500', 'Máximo fotos en plan premium', 'int'),
('rsvp_recordatorio_dias', '1,3,7', 'Días para enviar recordatorios RSVP', 'string'),
('email_desde', 'noreply@tudominio.com', 'Email remitente', 'string'),
('email_nombre', 'Invita', 'Nombre remitente', 'string'),
('mp_sandbox', '1', 'Usar sandbox de Mercado Pago (1=sí, 0=no)', 'bool'),
('dominio_base', 'tudominio.com', 'Dominio base para URLs', 'string'),
('timezone', 'America/Mexico_City', 'Zona horaria', 'string'),
('moneda_default', 'MXN', 'Moneda por defecto', 'string'),
('max_subida_mb', '10', 'Tamaño máximo de subida en MB', 'int'),
('formatos_imagen_permitidos', '["image/jpeg","image/png","image/webp"]', 'Formatos de imagen permitidos', 'json'),
('dias_recordatorio_rsvp', '[1,3,7]', 'Días antes del evento para enviar recordatorios', 'json'),
('email_recordatorio_activado', '1', 'Activar emails de recordatorio', 'bool'),
('smtp_host', '', 'Host SMTP para emails', 'string'),
('smtp_port', '587', 'Puerto SMTP', 'int'),
('smtp_user', '', 'Usuario SMTP', 'string'),
('smtp_pass', '', 'Contraseña SMTP', 'string'),
('smtp_encryption', 'tls', 'Cifrado SMTP (tls/ssl)', 'string')
ON DUPLICATE KEY UPDATE valor = VALUES(valor);

-- =============================================================================
-- PLANES_SUSCRIPCION - Subscription plans
-- =============================================================================
INSERT INTO `planes_suscripcion` (`nombre`, `descripcion`, `precio_mensual`, `precio_anual`, `max_eventos`, `max_fotos_evento`, `max_invitados_evento`, `funciones`, `activo`, `orden`) VALUES
('Gratis', 'Plan básico para eventos pequeños', 0.00, 0.00, 1, 50, 100, '{"dominio_personalizado": false, "soporte_prioritario": false, "dominio_propio": false, "album_ilimitado": false, "zip_download": true, "rsvp_ilimitado": true, "recordatorios_email": false}', 1, 1),
('Evento Único', 'Un solo evento premium sin suscripción', 0.00, 299.00, 1, 200, 300, '{"dominio_personalizado": false, "soporte_prioritario": true, "dominio_propio": false, "album_ilimitado": true, "zip_download": true, "rsvp_ilimitado": true, "recordatorios_email": true}', 1, 2),
('Premium Mensual', 'Eventos ilimitados mensuales', 199.00, 1990.00, 999, 500, 999, '{"dominio_personalizado": true, "soporte_prioritario": true, "dominio_propio": true, "album_ilimitado": true, "zip_download": true, "rsvp_ilimitado": true, "recordatorios_email": true, "dominio_propio_ssl": true, "analytics_avanzados": true}', 1, 3),
('Premium Anual', 'Eventos ilimitados anual (2 meses gratis)', 199.00, 1990.00, 999, 500, 999, '{"dominio_personalizado": true, "soporte_prioritario": true, "dominio_propio": true, "album_ilimitado": true, "zip_download": true, "rsvp_ilimitado": true, "recordatorios_email": true, "dominio_propio_ssl": true, "analytics_avanzados": true}', 1, 4),
('Enterprise', 'Para agencias y planificadores', 499.00, 4990.00, 999, 999, 9999, '{"dominio_personalizado": true, "soporte_prioritario": true, "dominio_propio": true, "album_ilimitado": true, "zip_download": true, "rsvp_ilimitado": true, "recordatorios_email": true, "dominio_propio_ssl": true, "analytics_avanzados": true, "api_acceso": true, "marca_blanca": true, "multi_usuario": true}', 1, 5)
ON DUPLICATE KEY UPDATE 
    descripcion = VALUES(descripcion),
    precio_mensual = VALUES(precio_mensual),
    precio_anual = VALUES(precio_anual),
    max_eventos = VALUES(max_eventos),
    max_fotos_evento = VALUES(max_fotos_evento),
    max_invitados_evento = VALUES(max_invitados_evento),
    funciones = VALUES(funciones),
    activo = VALUES(activo),
    orden = VALUES(orden);

-- =============================================================================
-- USUARIOS - Admin user + sample clients
-- =============================================================================
-- Password for all test users: "password123" (hashed with bcrypt)
INSERT INTO `usuarios` (`nombre`, `apellido_paterno`, `apellido_materno`, `email`, `password_hash`, `telefono`, `celular`, `rol`, `activo`, `email_verificado`) VALUES
('Admin', 'Invita', 'Sistema', 'admin@invitaciones.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5512345678', '5587654321', 'admin', 1, 1),
('María', 'González', 'López', 'maria.gonzalez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5551234567', '5559876543', 'cliente', 1, 1),
('Carlos', 'Rodríguez', 'Martínez', 'carlos.rodriguez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5543210987', '5548765432', 'cliente', 1, 1),
('Ana', 'Martínez', 'García', 'ana.martinez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5534567890', '5531234567', 'cliente', 1, 1),
('Luis', 'Hernández', 'Sánchez', 'luis.hernandez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5529876543', '5526543210', 'cliente', 1, 1),
('Sofía', 'López', 'Ramírez', 'sofia.lopez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5511122233', '5514455667', 'cliente', 1, 1),
('Roberto', 'García', 'Torres', 'roberto.garcia@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5588776655', '5589988776', 'cliente', 1, 1),
('Carmen', 'Pérez', 'Vázquez', 'carmen.perez@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '5577665544', '5578899001', 'cliente', 1, 1)
ON DUPLICATE KEY UPDATE 
    nombre = VALUES(nombre),
    apellido_paterno = VALUES(apellido_paterno),
    apellido_materno = VALUES(apellido_materno),
    password_hash = VALUES(password_hash),
    telefono = VALUES(telefono),
    celular = VALUES(celular),
    rol = VALUES(rol),
    activo = VALUES(activo),
    email_verificado = VALUES(email_verificado);

-- =============================================================================
-- PLANTILLAS - Sample templates
-- =============================================================================
INSERT INTO `plantillas` (`slug`, `nombre`, `descripcion`, `categoria`, `precio`, `precio_promocional`, `imagen_principal`, `configuracion`, `activo`, `orden`) VALUES
('boda-clasica-elegante', 'Boda Clásica Elegante', 'Diseño atemporal con tipografía serif y tonos dorados, perfecto para bodas tradicionales', 'bodas', 299.00, 199.00, '/assets/templates/boda-clasica.jpg', '{"colores": {"primario": "#D4A574", "secundario": "#F5F0E8", "texto": "#2C2C2C", "acento": "#8B7355"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter", "tamano_titulo": 48, "tamano_cuerpo": 18}, "layout": "classic", "elementos": {"flores": true, "bordes_dorados": true, "monograma": true}}', 1, 1),
('boda-moderna-minimal', 'Boda Moderna Minimalista', 'Líneas limpias, mucho espacio blanco, tipografía sans-serif para bodas contemporáneas', 'bodas', 299.00, NULL, '/assets/templates/boda-moderna.jpg', '{"colores": {"primario": "#2D2D2D", "secundario": "#F5F5F5", "texto": "#333333", "acento": "#E8B4B8"}, "fuentes": {"titulo": "Inter", "cuerpo": "Inter", "tamano_titulo": 52, "tamano_cuerpo": 17}, "layout": "minimal", "elementos": {"espacio_blanco": true, "lineas_finas": true}}', 1, 2),
('boda-rustica-campestre', 'Boda Rústica Campestre', 'Tonos tierra, texturas naturales, tipografía manuscrita para bodas al aire libre', 'bodas', 279.00, 229.00, '/assets/templates/boda-rustica.jpg', '{"colores": {"primario": "#8B7355", "secundario": "#FDF8F3", "texto": "#4A3728", "acento": "#C9A96A"}, "fuentes": {"titulo": "Dancing Script", "cuerpo": "Inter", "tamano_titulo": 46, "tamano_cuerpo": 18}, "layout": "rustic", "elementos": {"texturas_madera": true, "flores_silvestres": true}}', 1, 3),
('xv-anos-princesa', 'XV Años Princesa', 'Rosa pastel, detalles florales, tipografía romántica para quinceañeras soñadoras', 'xv_anos', 249.00, 199.00, '/assets/templates/xv-princesa.jpg', '{"colores": {"primario": "#E8B4B8", "secundario": "#FFF0F2", "texto": "#4A2C2C", "acento": "#F8C8D8"}, "fuentes": {"titulo": "Great Vibes", "cuerpo": "Inter", "tamano_titulo": 50, "tamano_cuerpo": 18}, "layout": "princess", "elementos": {"corona": true, "flores_rosa": true, "brillos": true}}', 1, 4),
('xv-anos-moderno', 'XV Años Moderno', 'Tonos jewel tones, geometría, estilo contemporáneo para XV años vanguardistas', 'xv_anos', 249.00, NULL, '/assets/templates/xv-moderno.jpg', '{"colores": {"primario": "#6B4E8C", "secundario": "#F3F0F7", "texto": "#2D1B3D", "acento": "#D4A5D8"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter", "tamano_titulo": 48, "tamano_cuerpo": 17}, "layout": "modern", "elementos": {"geometrico": true, "tonos_joya": true}}', 1, 5),
('bautizo-angel', 'Bautizo Ángel', 'Blanco, celeste, detalles de ángeles y cruces para bautizos tradicionales', 'bautizos', 199.00, 149.00, '/assets/templates/bautizo-angel.jpg', '{"colores": {"primario": "#7EC8E3", "secundario": "#F0F8FF", "texto": "#1A3C5E", "acento": "#B8E0F8"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter", "tamano_titulo": 44, "tamano_cuerpo": 17}, "layout": "angelic", "elementos": {"angel": true, "cruz": true, "nubes": true}}', 1, 6),
('bautizo-moderno', 'Bautizo Moderno', 'Menta, gris suave, diseño limpio para bautizos contemporáneos', 'bautizos', 179.00, NULL, '/assets/templates/bautizo-moderno.jpg', '{"colores": {"primario": "#8FD3A8", "secundario": "#F5F9F5", "texto": "#2C4A3C", "acento": "#B8E5C8"}, "fuentes": {"titulo": "Montserrat", "cuerpo": "Inter", "tamano_titulo": 42, "tamano_cuerpo": 16}, "layout": "clean", "elementos": {"hojas": true, "minimalista": true}}', 1, 7),
('cumple-elegante', 'Cumpleaños Elegante', 'Versátil para cualquier edad, tonos neutros con acento dorado', 'cumpleanos', 149.00, NULL, '/assets/templates/cumple-elegante.jpg', '{"colores": {"primario": "#8B7D6B", "secundario": "#F5F2ED", "texto": "#3D3D3D", "acento": "#D4A574"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter", "tamano_titulo": 46, "tamano_cuerpo": 17}, "layout": "elegant", "elementos": {"globos_estilizados": true, "confeti": true}}', 1, 8),
('cumple-tropical', 'Cumpleaños Tropical', 'Colores vibrantes, palmeras, piñas para fiestas de verano', 'cumpleanos', 179.00, 139.00, '/assets/templates/cumple-tropical.jpg', '{"colores": {"primario": "#FF6B6B", "secundario": "#FFF5E6", "texto": "#2D3436", "acento": "#FFE66D"}, "fuentes": {"titulo": "Fredoka One", "cuerpo": "Inter", "tamano_titulo": 50, "tamano_cuerpo": 18}, "layout": "tropical", "elementos": {"palmeras": true, "flamingos": true, "frutas": true}}', 1, 9),
('corporativo-aniversario', 'Aniversario Corporativo', 'Elegante, profesional, colores corporativos para aniversarios de empresa', 'corporativos', 399.00, 299.00, '/assets/templates/corp-aniversario.jpg', '{"colores": {"primario": "#1A3C5E", "secundario": "#F8F9FA", "texto": "#2C3E50", "acento": "#D4A574"}, "fuentes": {"titulo": "Montserrat", "cuerpo": "Inter", "tamano_titulo": 42, "tamano_cuerpo": 16}, "layout": "corporate", "elementos": {"logo_empresa": true, "años": true, "branding": true}}', 1, 10),
('corporativo-navidad', 'Fiesta Navideña Corporativa', 'Rojo, verde, dorado elegante para posadas y fiestas de fin de año', 'corporativos', 299.00, NULL, '/assets/templates/corp-navidad.jpg', '{"colores": {"primario": "#C0392B", "secundario": "#FEF9E7", "texto": "#1A252F", "acento": "#F39C12"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter", "tamano_titulo": 44, "tamano_cuerpo": 17}, "layout": "festive", "elementos": {"copos_nieve": true, "arbol_navidad": true, "luces": true}}', 1, 11)
ON DUPLICATE KEY UPDATE 
    nombre = VALUES(nombre),
    descripcion = VALUES(descripcion),
    categoria = VALUES(categoria),
    precio = VALUES(precio),
    precio_promocional = VALUES(precio_promocional),
    imagen_principal = VALUES(imagen_principal),
    configuracion = VALUES(configuracion),
    activo = VALUES(activo),
    orden = VALUES(orden);

-- =============================================================================
-- CUPONES - Sample coupons
-- =============================================================================
INSERT INTO `cupones` (`codigo`, `descripcion`, `tipo_descuento`, `valor_descuento`, `uso_maximo`, `fecha_inicio`, `fecha_fin`, `activo`) VALUES
('BIENVENIDA10', '10% de descuento en tu primera compra', 'porcentaje', 10.00, 100, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1),
('BODA2024', '15% de descuento en plantillas de boda', 'porcentaje', 15.00, 50, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1),
('XV15ANOS', '$150 MXN de descuento en plantillas XV años', 'monto_fijo', 150.00, 30, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1),
('Bautizo2024', '20% de descuento en plantillas de bautizo', 'porcentaje', 20.00, 40, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1),
('NAVIDAD2024', '25% de descuento en plantillas navideñas', 'porcentaje', 25.00, 20, '2026-11-01 00:00:00', '2026-12-25 23:59:59', 1),
('PRIMERACOMPRA', '$200 MXN de descuento en tu primera compra', 'monto_fijo', 200.00, 100, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1),
('AGENCIA2024', 'Descuento especial para agencias y planificadores', 'porcentaje', 30.00, 10, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1)
ON DUPLICATE KEY UPDATE 
    descripcion = VALUES(descripcion),
    tipo_descuento = VALUES(tipo_descuento),
    valor_descuento = VALUES(valor_descuento),
    uso_maximo = VALUES(uso_maximo),
    fecha_inicio = VALUES(fecha_inicio),
    fecha_fin = VALUES(fecha_fin),
    activo = VALUES(activo);

-- =============================================================================
-- SAMPLE EVENTS - For testing
-- =============================================================================
-- Get client user IDs
SET @maria_id = (SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com');
SET @carlos_id = (SELECT id FROM usuarios WHERE email = 'carlos.rodriguez@email.com');
SET @ana_id = (SELECT id FROM usuarios WHERE email = 'ana.martinez@email.com');
SET @luis_id = (SELECT id FROM usuarios WHERE email = 'luis.hernandez@email.com');
SET @sofia_id = (SELECT id FROM usuarios WHERE email = 'sofia.lopez@email.com');

-- Get template IDs
SET @tpl_boda_clasica = (SELECT id FROM plantillas WHERE slug = 'boda-clasica-elegante');
SET @tpl_boda_moderna = (SELECT id FROM plantillas WHERE slug = 'boda-moderna-minimal');
SET @tpl_xv_princesa = (SELECT id FROM plantillas WHERE slug = 'xv-anos-princesa');
SET @tpl_bautizo_angel = (SELECT id FROM plantillas WHERE slug = 'bautizo-angel');
SET @tpl_cumple_tropical = (SELECT id FROM plantillas WHERE slug = 'cumple-tropical');

-- Create sample orders
INSERT INTO `ordenes` (`usuario_id`, `plantilla_id`, `preference_id`, `external_reference`, `monto`, `moneda`, `estatus`, `payer_email`, `payer_name`, `mp_payment_id`, `mp_status`, `mp_status_detail`, `aprobado_en`) VALUES
(@maria_id, @tpl_boda_clasica, 'PREF_123456789', 'EXT_MARIA_001', 199.00, 'MXN', 'aprobado', 'maria.gonzalez@email.com', 'María González López', 'PAY_123456789', 'approved', 'accredited', NOW()),
(@carlos_id, @tpl_xv_princesa, 'PREF_987654321', 'EXT_CARLOS_001', 199.00, 'MXN', 'aprobado', 'carlos.rodriguez@email.com', 'Carlos Rodríguez Martínez', 'PAY_987654321', 'approved', 'accredited', NOW()),
(@ana_id, @tpl_bautizo_angel, 'PREF_456789123', 'EXT_ANA_001', 149.00, 'MXN', 'aprobado', 'ana.martinez@email.com', 'Ana Martínez García', 'PAY_456789123', 'approved', 'accredited', NOW()),
(@luis_id, @tpl_cumple_tropical, 'PREF_789123456', 'EXT_LUIS_001', 139.00, 'MXN', 'aprobado', 'luis.hernandez@email.com', 'Luis Hernández Sánchez', 'PAY_789123456', 'approved', 'accredited', NOW()),
(@sofia_id, @tpl_boda_moderna, 'PREF_321654987', 'EXT_SOFIA_001', 299.00, 'MXN', 'pendiente', 'sofia.lopez@email.com', 'Sofía López Ramírez', NULL, NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE 
    monto = VALUES(monto),
    estatus = VALUES(estatus),
    mp_payment_id = VALUES(mp_payment_id),
    mp_status = VALUES(mp_status),
    mp_status_detail = VALUES(mp_status_detail);

-- Get order IDs
SET @orden_maria = (SELECT id FROM ordenes WHERE external_reference = 'EXT_MARIA_001');
SET @orden_carlos = (SELECT id FROM ordenes WHERE external_reference = 'EXT_CARLOS_001');
SET @orden_ana = (SELECT id FROM ordenes WHERE external_reference = 'EXT_ANA_001');
SET @orden_luis = (SELECT id FROM ordenes WHERE external_reference = 'EXT_LUIS_001');

-- Create sample events
INSERT INTO `eventos` (`usuario_id`, `orden_id`, `plantilla_id`, `slug_url`, `token_unico`, `tipo_evento`, `titulo_evento`, `descripcion`, `fecha_evento`, `lugar`, `direccion`, `latitud`, `longitud`, `dress_code`, `regalo_info`, `notas_adicionales`, `configuracion_personalizada`) VALUES
(@maria_id, @orden_maria, @tpl_boda_clasica, 'maria-y-carlos-boda', SHA2(CONCAT(UUID(), 'maria-carlos'), 256), 'boda', 'Boda de María y Carlos', 'Celebramos nuestro amor rodeados de familia y amigos. Será un día inolvidable lleno de alegría.', '2026-06-15 18:00:00', 'Hacienda San Miguel', 'Carretera Federal México-Toluca Km 45, Estado de México', 19.432608, -99.133209, 'Formal / Etiqueta', 'Cuenta BBVA 0123456789 a nombre de María González', 'Contamos con valet parking. Se ruega confirmar asistencia antes del 1 de junio.', '{"colores": {"primario": "#D4A574", "secundario": "#F5F0E8", "texto": "#2C2C2C"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}'),
(@carlos_id, @orden_carlos, @tpl_xv_princesa, 'xv-anos-sofia-princesa', SHA2(CONCAT(UUID(), 'sofia-xv'), 256), 'xv_anos', 'XV Años de Sofía - Mi Fiesta de Ensueño', 'Mis 15 años llegan y quiero celebrarlos contigo. Ven a bailar, reír y crear recuerdos inolvidables.', '2026-08-20 19:00:00', 'Salón Jardín Los Olivos', 'Av. Insurgentes Sur 1234, Col. Del Valle, CDMX', 19.372345, -99.187654, 'Semiformal / Cocktail', 'Cuenta BBVA 9876543210 a nombre de Carlos Rodríguez', 'Habrá mesa de dulces, photo booth y mariachi. Código de vestimenta: tonos pastel.', '{"colores": {"primario": "#E8B4B8", "secundario": "#FFF0F2", "texto": "#4A2C2C"}, "fuentes": {"titulo": "Great Vibes", "cuerpo": "Inter"}}'),
(@ana_id, @orden_ana, @tpl_bautizo_angel, 'bautizo-emilio-angel', SHA2(CONCAT(UUID(), 'emilio-bautizo'), 256), 'bautizo', 'Bautizo del Pequeño Emilio', 'Con mucha alegría los invitamos al bautizo de nuestro pequeño ángel Emilio. Dios lo bendiga siempre.', '2026-04-10 11:00:00', 'Parroquia San Miguel Arcángel', 'Calle 5 de Mayo 123, Centro, Puebla', 19.041445, -98.206234, 'Semiformal', 'No es necesario regalo, su presencia es el mejor obsequio', 'Ceremonia a las 11:00 AM. Recepción posterior en salón parroquial.', '{"colores": {"primario": "#7EC8E3", "secundario": "#F0F8FF", "texto": "#1A3C5E"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}'),
(@luis_id, @orden_luis, @tpl_cumple_tropical, 'cumple-luis-30-tropical', SHA2(CONCAT(UUID(), 'luis-30'), 256), 'cumpleanos', '¡Luis Cumple 30! Fiesta Tropical', 'Llego a los 30 y lo vamos a celebrar en grande. ¡Prepárense para la fiesta más tropical del año!', '2026-07-25 20:00:00', 'Terraza Rooftop Hotel W', 'Av. Presidente Masaryk 200, Polanco, CDMX', 19.428470, -99.199123, 'Tropical Chic (blanco, colores vivos)', 'Lista de regalos en Liverpool: https://lista.liverpool.com.mx/luis30', 'Habrá barra libre, DJ, photobooth y sorpresa a medianoche. Dress code: blanco con accesorios tropicales.', '{"colores": {"primario": "#FF6B6B", "secundario": "#FFF5E6", "texto": "#2D3436"}, "fuentes": {"titulo": "Fredoka One", "cuerpo": "Inter"}}')
ON DUPLICATE KEY UPDATE 
    titulo_evento = VALUES(titulo_evento),
    descripcion = VALUES(descripcion),
    fecha_evento = VALUES(fecha_evento),
    lugar = VALUES(lugar);

-- Get event IDs
SET @evento_maria = (SELECT id FROM eventos WHERE slug_url = 'maria-y-carlos-boda');
SET @evento_carlos = (SELECT id FROM eventos WHERE slug_url = 'xv-anos-sofia-princesa');
SET @evento_ana = (SELECT id FROM eventos WHERE slug_url = 'bautizo-emilio-angel');
SET @evento_luis = (SELECT id FROM eventos WHERE slug_url = 'cumple-luis-30-tropical');

-- =============================================================================
-- SAMPLE INVITADOS - Sample guests
-- =============================================================================
-- Evento de María (Boda)
INSERT INTO `invitados` (`evento_id`, `nombre_completo`, `email`, `telefono`, `token_rsvp`, `respuesta_rsvp`, `num_acompanantes`, `comentario`, `respondido_en`) VALUES
(@evento_maria, 'Roberto González López', 'roberto.gonzalez@email.com', '5511223344', SHA2(CONCAT(UUID(), 'roberto'), 256), 'confirmado', 1, '¡Felicidades! Allí estaremos celebrando con ustedes.', NOW()),
(@evento_maria, 'Patricia López de González', 'patricia.lopez@email.com', '5511223345', SHA2(CONCAT(UUID(), 'patricia'), 256), 'confirmado', 1, '¡Qué emoción! No me lo pierdo por nada.', NOW()),
(@evento_maria, 'Fernando Martínez Torres', 'fernando.martinez@email.com', '5522334455', SHA2(CONCAT(UUID(), 'fernando'), 256), 'confirmado', 2, 'Vamos con mi esposa. ¡Qué viva los novios!', NOW()),
(@evento_maria, 'Lucía Hernández Gómez', 'lucia.hernandez@email.com', '5533445566', SHA2(CONCAT(UUID(), 'lucia'), 256), 'pendiente', 0, NULL, NULL),
(@evento_maria, 'Jorge Ramírez Silva', 'jorge.ramirez@email.com', '5544556677', SHA2(CONCAT(UUID(), 'jorge'), 256), 'rechazado', 0, 'Lamentablemente no podré asistir por motivos de trabajo. Les deseo lo mejor.', NOW()),
(@evento_maria, 'Ana Paula Sánchez Ruiz', 'anapaula.sanchez@email.com', '5555667788', SHA2(CONCAT(UUID(), 'anapaula'), 256), 'confirmado', 1, '¡Qué alegría! Allí estaré puntual.', NOW()),
(@evento_maria, 'Miguel Ángel Vargas', 'miguel.vargas@email.com', '5566778899', SHA2(CONCAT(UUID(), 'miguel'), 256), 'pendiente', 0, NULL, NULL),
(@evento_maria, 'Gabriela Ortiz Moreno', 'gabriela.ortiz@email.com', '5577889900', SHA2(CONCAT(UUID(), 'gabriela'), 256), 'confirmado', 2, 'Vamos mi esposo y yo. ¡Qué viva el amor!', NOW()),
(@evento_maria, 'Carlos Eduardo Jiménez', 'carlos.jimenez@email.com', '5588990011', SHA2(CONCAT(UUID(), 'carloseduardo'), 256), 'confirmado', 0, 'Ahí nos vemos. ¡Salud por los novios!', NOW()),
(@evento_maria, 'Valentina Ríos Castro', 'valentina.rios@email.com', '5599001122', SHA2(CONCAT(UUID(), 'valentina'), 256), 'pendiente', 0, NULL, NULL);

-- Evento de Carlos (XV Años)
INSERT INTO `invitados` (`evento_id`, `nombre_completo`, `email`, `telefono`, `token_rsvp`, `respuesta_rsvp`, `num_acompanantes`, `comentario`, `respondido_en`) VALUES
(@evento_carlos, 'Abuela Rosa', 'rosa.abuela@email.com', '5511112222', SHA2(CONCAT(UUID(), 'abuela'), 256), 'confirmado', 0, 'Mi niña ya es una señorita. Te amo infinitamente.', NOW()),
(@evento_carlos, 'Tío Jorge y Tía Carmen', 'jorge.tio@email.com', '5522223333', SHA2(CONCAT(UUID(), 'tiojorge'), 256), 'confirmado', 2, '¡Nuestra princesa cumple 15! No faltamos.', NOW()),
(@evento_carlos, 'Primos: Ana, Luis, Pedro', 'primos.familia@email.com', '5522233344', SHA2(CONCAT(UUID(), 'primos'), 256), 'confirmado', 3, 'Los tres vamos. ¡Va a estar increíble!', NOW()),
(@evento_carlos, 'Mejor amiga: Valentina', 'valentina.amiga@email.com', '5533334444', SHA2(CONCAT(UUID(), 'valentina'), 256), 'confirmado', 1, '¡Mi Sofi cumple 15! Ya quiero que llegue el día.', NOW()),
(@evento_carlos, 'Compañeros de clase (10 personas)', 'clase.sofia@email.com', '5544445555', SHA2(CONCAT(UUID(), 'clase'), 256), 'pendiente', 10, NULL, NULL);

-- Evento de Ana (Bautizo)
INSERT INTO `invitados` (`evento_id`, `nombre_completo`, `email`, `telefono`, `token_rsvp`, `respuesta_rsvp`, `num_acompanantes`, `comentario`, `respondido_en`) VALUES
(@evento_ana, 'Padrinos: José y María', 'jose.maria.padrinos@email.com', '5555556666', SHA2(CONCAT(UUID(), 'padrinos'), 256), 'confirmado', 0, 'Es un honor ser sus padrinos. Lo cuidaremos siempre.', NOW()),
(@evento_ana, 'Abuelos maternos', 'abuelos.maternos@email.com', '5555557777', SHA2(CONCAT(UUID(), 'abuelosmat'), 256), 'confirmado', 0, 'Nuestro nieto Emilio es una bendición.', NOW()),
(@evento_ana, 'Abuelos paternos', 'abuelos.paternos@email.com', '5555558888', SHA2(CONCAT(UUID(), 'abuelospat'), 256), 'confirmado', 0, 'Bienvenido a la familia, pequeño ángel.', NOW()),
(@evento_ana, 'Tíos y primos (8 personas)', 'familia.extensa@email.com', '5555559999', SHA2(CONCAT(UUID(), 'familiaext'), 256), 'confirmado', 8, '¡Todos vamos! Será un día hermoso.', NOW());

-- Evento de Luis (Cumpleaños)
INSERT INTO `invitados` (`evento_id`, `nombre_completo`, `email`, `telefono`, `token_rsvp`, `respuesta_rsvp`, `num_acompanantes`, `comentario`, `respondido_en`) VALUES
(@evento_luis, 'Novia: Mariana', 'mariana.novia@email.com', '5512345678', SHA2(CONCAT(UUID(), 'mariana'), 256), 'confirmado', 0, 'Te amo. ¡Feliz cumple mi amor!', NOW()),
(@evento_luis, 'Mejor amigo: Diego', 'diego.amigo@email.com', '5523456789', SHA2(CONCAT(UUID(), 'diego'), 256), 'confirmado', 1, '¡30 tacos! Te toca pagar la chela.', NOW()),
(@evento_luis, 'Hermano: Andrés', 'andres.hermano@email.com', '5534567890', SHA2(CONCAT(UUID(), 'andres'), 256), 'confirmado', 1, 'El mayor de los Hernández. ¡Feliz 30 bro!', NOW()),
(@evento_luis, 'Compañeros de trabajo (15)', 'oficina.luis@email.com', '5545678901', SHA2(CONCAT(UUID(), 'companeros'), 256), 'pendiente', 15, NULL, NULL),
(@evento_luis, 'Amigos de la prepa (10)', 'prepa.amigos@email.com', '5556789012', SHA2(CONCAT(UUID(), 'prepa'), 256), 'confirmado', 10, '¡La generación del 96 presente!', NOW()),
(@evento_luis, 'Amigos de la uni (8)', 'uni.amigos@email.com', '5567890123', SHA2(CONCAT(UUID(), 'uniamigos'), 256), 'confirmado', 8, 'Los de sistemas 2014 reunidos de nuevo.', NOW());

-- =============================================================================
-- SAMPLE FOTOS - Sample photos
-- =============================================================================
INSERT INTO `fotos_evento` (`evento_id`, `invitado_id`, `archivo_original`, `archivo_path`, `archivo_url`, `descripcion`, `tamano_archivo`, `mime_type`, `ancho`, `alto`, `aprobada`, `activo`) VALUES
(@evento_maria, NULL, 'portada_boda.jpg', 'uploads/eventos/1/portada_abc123.webp', '/uploads/eventos/1/portada_abc123.webp', 'Portada de la invitación', 245760, 'image/webp', 1200, 675, 1, 1),
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'roberto.gonzalez@email.com'), 'foto_roberto.jpg', 'uploads/eventos/1/foto_def456.webp', '/uploads/eventos/1/foto_def456.webp', 'Llegada de los padrinos', 1843200, 'image/webp', 1920, 1080, 1, 1),
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'patricia.lopez@email.com'), 'foto_patricia.jpg', 'uploads/eventos/1/foto_ghi789.webp', '/uploads/eventos/1/foto_ghi789.webp', 'Novia lista', 2150400, 'image/webp', 1920, 1080, 1, 1),
(@evento_carlos, (SELECT id FROM invitados WHERE evento_id = @evento_carlos AND email = 'rosa.abuela@email.com'), 'abuela_rosa.jpg', 'uploads/eventos/2/foto_jkl012.webp', '/uploads/eventos/2/foto_jkl012.webp', 'Abuela emocionada', 1566720, 'image/webp', 1920, 1080, 1, 1),
(@evento_carlos, (SELECT id FROM invitados WHERE evento_id = @evento_carlos AND email = 'valentina.amiga@email.com'), 'valentina_amiga.jpg', 'uploads/eventos/2/foto_mno345.webp', '/uploads/eventos/2/foto_mno345.webp', 'Mejor amiga', 1879040, 'image/webp', 1920, 1080, 1, 1),
(@evento_ana, NULL, 'portada_bautizo.jpg', 'uploads/eventos/3/portada_pqr678.webp', '/uploads/eventos/3/portada_pqr678.webp', 'Portada bautizo', 298496, 'image/webp', 1200, 675, 1, 1),
(@evento_ana, (SELECT id FROM invitados WHERE evento_id = @evento_ana AND email = 'jose.maria.padrinos@email.com'), 'padrinos_emilio.jpg', 'uploads/eventos/3/foto_stu901.webp', '/uploads/eventos/3/foto_stu901.webp', 'Padrinos con Emilio', 2031616, 'image/webp', 1920, 1080, 1, 1),
(@evento_luis, (SELECT id FROM invitados WHERE evento_id = @evento_luis AND email = 'mariana.novia@email.com'), 'mariana_luis.jpg', 'uploads/eventos/4/foto_vwx234.webp', '/uploads/eventos/4/foto_vwx234.webp', 'Novia feliz', 2293760, 'image/webp', 1920, 1080, 1, 1),
(@evento_luis, (SELECT id FROM invitados WHERE evento_id = @evento_luis AND email = 'diego.amigo@email.com'), 'diego_amigo.jpg', 'uploads/eventos/4/foto_yz567.webp', '/uploads/eventos/4/foto_yz567.webp', 'Mejor amigo', 1761280, 'image/webp', 1920, 1080, 1, 1);

-- =============================================================================
-- ACTIVIDADES - Sample activities
-- =============================================================================
INSERT INTO `actividades` (`evento_id`, `invitado_id`, `usuario_id`, `tipo_actividad`, `descripcion`, `metadata`, `creado_en`) VALUES
(@evento_maria, NULL, (SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com'), 'creacion_evento', 'Evento creado', '{"plantilla": "boda-clasica-elegante"}', NOW()),
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'roberto.gonzalez@email.com'), NULL, 'rsvp_confirmado', 'RSVP: confirmado', '{"respuesta": "confirmado", "num_acompanantes": 1}', NOW()),
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'fernando.martinez@email.com'), NULL, 'rsvp_confirmado', 'RSVP: confirmado', '{"respuesta": "confirmado", "num_acompanantes": 2}', NOW()),
(@evento_carlos, NULL, (SELECT id FROM usuarios WHERE email = 'carlos.rodriguez@email.com'), 'creacion_evento', 'Evento creado', '{"plantilla": "xv-anos-princesa"}', NOW()),
(@evento_carlos, (SELECT id FROM invitados WHERE evento_id = @evento_carlos AND email = 'rosa.abuela@email.com'), NULL, 'rsvp_confirmado', 'RSVP: confirmado', '{"respuesta": "confirmado"}', NOW()),
(@evento_ana, NULL, (SELECT id FROM usuarios WHERE email = 'ana.martinez@email.com'), 'creacion_evento', 'Evento creado', '{"plantilla": "bautizo-angel"}', NOW());

-- =============================================================================
-- NOTIFICACIONES - Sample notifications
-- =============================================================================
INSERT INTO `notificaciones` (`usuario_id`, `tipo`, `titulo`, `mensaje`, `leida`, `datos`, `creado_en`) VALUES
((SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com'), 'rsvp_nuevo', 'Nueva confirmación', 'Roberto González confirmó su asistencia', 0, '{"invitado": "Roberto González", "evento": "Boda de María y Carlos"}', NOW()),
((SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com'), 'rsvp_nuevo', 'Nueva confirmación', 'Fernando Martínez confirmó con 2 acompañantes', 0, '{"invitado": "Fernando Martínez", "acompanantes": 2}', NOW()),
((SELECT id FROM usuarios WHERE email = 'carlos.rodriguez@email.com'), 'rsvp_nuevo', 'Nueva confirmación', 'La abuela Rosa confirmó asistencia', 1, '{"invitado": "Abuela Rosa"}', NOW()),
((SELECT id FROM usuarios WHERE email = 'ana.martinez@email.com'), 'pago_recibido', 'Pago aprobado', 'Tu pago de $149 MXN fue aprobado', 1, '{"orden_id": 3, "monto": 149}', NOW());

-- =============================================================================
-- EMAIL_LOGS - Sample email logs
-- =============================================================================
INSERT INTO `email_logs` (`evento_id`, `invitado_id`, `tipo_email`, `destinatario`, `asunto`, `estado`, `proveedor`, `proveedor_id`, `enviado_en`, `creado_en`) VALUES
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'roberto.gonzalez@email.com'), 'rsvp_confirmado', 'roberto.gonzalez@email.com', 'Confirmación de asistencia - Boda de María y Carlos', 'enviado', 'sendgrid', 'sg_12345', NOW(), NOW()),
(@evento_maria, (SELECT id FROM invitados WHERE evento_id = @evento_maria AND email = 'fernando.martinez@email.com'), 'rsvp_confirmado', 'fernando.martinez@email.com', 'Confirmación de asistencia - Boda de María y Carlos', 'enviado', 'sendgrid', 'sg_12346', NOW(), NOW()),
(@evento_carlos, (SELECT id FROM invitados WHERE evento_id = @evento_carlos AND email = 'rosa.abuela@email.com'), 'rsvp_confirmado', 'rosa.abuela@email.com', 'Confirmación de asistencia - XV Años de Sofía', 'enviado', 'sendgrid', 'sg_12347', NOW(), NOW());

-- =============================================================================
-- PAGOS_SUSCRIPCION - Sample subscription payments
-- =============================================================================
-- Create a subscription for María (Premium Mensual)
SET @plan_premium = (SELECT id FROM planes_suscripcion WHERE nombre = 'Premium Mensual');
INSERT INTO `suscripciones` (`usuario_id`, `plan_id`, `ciclo_facturacion`, `estado`, `fecha_inicio`, `fecha_fin`, `proximo_pago`, `mp_subscription_id`) VALUES
((SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com'), @plan_premium, 'mensual', 'activa', '2026-01-15', '2026-02-15', '2026-02-15', 'SUB_123456789')
ON DUPLICATE KEY UPDATE 
    estado = VALUES(estado),
    proximo_pago = VALUES(proximo_pago);

SET @suscripcion_maria = (SELECT id FROM suscripciones WHERE usuario_id = (SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com') AND plan_id = @plan_premium);

INSERT INTO `pagos_suscripcion` (`suscripcion_id`, `orden_id`, `monto`, `moneda`, `estado`, `mp_payment_id`, `periodo_inicio`, `periodo_fin`, `pagado_en`) VALUES
(@suscripcion_maria, NULL, 199.00, 'MXN', 'aprobado', 'PAY_SUB_123456', '2026-01-15 00:00:00', '2026-02-15 00:00:00', NOW()),
(@suscripcion_maria, NULL, 199.00, 'MXN', 'aprobado', 'PAY_SUB_123457', '2026-02-15 00:00:00', '2026-03-15 00:00:00', NOW())
ON DUPLICATE KEY UPDATE 
    estado = VALUES(estado),
    pagado_en = VALUES(pagado_en);

-- =============================================================================
-- AUDITORIA - Sample audit logs
-- =============================================================================
INSERT INTO `auditoria` (`usuario_id`, `accion`, `tabla_afectada`, `registro_id`, `valores_anteriores`, `valores_nuevos`, `ip`, `user_agent`, `creado_en`) VALUES
((SELECT id FROM usuarios WHERE email = 'admin@invitaciones.com'), 'crear', 'plantillas', '12', NULL, '{"slug": "nueva-plantilla", "nombre": "Nueva Plantilla"}', '127.0.0.1', 'Mozilla/5.0', NOW()),
((SELECT id FROM usuarios WHERE email = 'maria.gonzalez@email.com'), 'actualizar', 'eventos', '1', '{"titulo_evento": "Boda de María y Carlos", "fecha_evento": "2026-06-15 18:00:00"}', '{"titulo_evento": "Boda de María y Carlos - Actualizada", "fecha_evento": "2026-06-15 19:00:00"}', '192.168.1.100', 'Mozilla/5.0', NOW()),
((SELECT id FROM usuarios WHERE email = 'carlos.rodriguez@email.com'), 'actualizar', 'invitados', '15', '{"respuesta_rsvp": "pendiente"}', '{"respuesta_rsvp": "confirmado"}', '192.168.1.101', 'Mozilla/5.0', NOW());

-- =============================================================================
-- FINAL: Enable events
-- =============================================================================
SET GLOBAL event_scheduler = ON;

-- =============================================================================
-- END OF SEED DATA
-- =============================================================================