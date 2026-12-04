-- =============================================================================
-- INVITA - Digital Invitation SaaS Database Schema
-- MySQL 8.0 (utf8mb4) - Run once to create schema
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `invitaciones_saas` 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `invitaciones_saas`;

-- =============================================================================
-- 1. USUARIOS - Platform users (Admin, Client)
-- =============================================================================
CREATE TABLE `usuarios` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `apellido_paterno` VARCHAR(100) NOT NULL,
    `apellido_materno` VARCHAR(100) DEFAULT NULL,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `telefono` VARCHAR(20) DEFAULT NULL,
    `celular` VARCHAR(20) DEFAULT NULL,
    `rol` ENUM('admin', 'cliente') NOT NULL DEFAULT 'cliente',
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `ultimo_acceso` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email` (`email`),
    KEY `idx_rol_activo` (`rol`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 2. PLANTILLAS - Invitation templates
-- =============================================================================
CREATE TABLE `plantillas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(100) NOT NULL,
    `nombre` VARCHAR(200) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `categoria` VARCHAR(100) NOT NULL, -- 'bodas', 'xv_anos', 'bautizos', 'cumpleanos', 'corporativos'
    `precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_promocional` DECIMAL(10,2) DEFAULT NULL,
    `imagen_principal` VARCHAR(500) DEFAULT NULL,
    `imagenes_gallery` JSON DEFAULT NULL, -- Array de URLs
    `configuracion` JSON DEFAULT NULL, -- Colores, fuentes, layout por defecto
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `orden` INT UNSIGNED NOT NULL DEFAULT 0,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_categoria_activo` (`categoria`, `activo`),
    KEY `idx_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 3. ORDENES - Orders/Purchases
-- =============================================================================
CREATE TABLE `ordenes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `plantilla_id` INT UNSIGNED NOT NULL,
    `preference_id` VARCHAR(100) DEFAULT NULL, -- Mercado Pago preference ID
    `external_reference` VARCHAR(100) DEFAULT NULL,
    `monto` DECIMAL(10,2) NOT NULL,
    `moneda` CHAR(3) NOT NULL DEFAULT 'MXN',
    `estatus` ENUM('pendiente', 'aprobado', 'rechazado', 'cancelado', 'reembolsado') NOT NULL DEFAULT 'pendiente',
    `payer_email` VARCHAR(255) DEFAULT NULL,
    `payer_name` VARCHAR(255) DEFAULT NULL,
    `mp_payment_id` VARCHAR(100) DEFAULT NULL,
    `mp_status` VARCHAR(50) DEFAULT NULL,
    `mp_status_detail` VARCHAR(100) DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `aprobado_en` DATETIME DEFAULT NULL,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_usuario` (`usuario_id`),
    KEY `idx_plantilla` (`plantilla_id`),
    KEY `idx_preference` (`preference_id`),
    KEY `idx_estatus` (`estatus`),
    KEY `idx_creado` (`creado_en`),
    CONSTRAINT `fk_orden_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_orden_plantilla` FOREIGN KEY (`plantilla_id`) REFERENCES `plantillas` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 4. EVENTOS - Events created by clients
-- =============================================================================
CREATE TABLE `eventos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `orden_id` INT UNSIGNED DEFAULT NULL, -- Orden que activó este evento
    `plantilla_id` INT UNSIGNED NOT NULL,
    `slug_url` VARCHAR(100) NOT NULL, -- URL amigable: "maria-y-juan-boda"
    `token_unico` CHAR(64) NOT NULL, -- Token único 64 chars (32 bytes hex)
    `tipo_evento` ENUM('boda', 'xv_anos', 'bautizo', 'cumpleanos', 'corporativo', 'otro') NOT NULL DEFAULT 'otro',
    `titulo_evento` VARCHAR(200) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `fecha_evento` DATETIME NOT NULL,
    `lugar` VARCHAR(200) NOT NULL,
    `direccion` TEXT DEFAULT NULL,
    `latitud` DECIMAL(10, 8) DEFAULT NULL,
    `longitud` DECIMAL(11, 8) DEFAULT NULL,
    `dress_code` VARCHAR(200) DEFAULT NULL,
    `regalo_info` TEXT DEFAULT NULL,
    `notas_adicionales` TEXT DEFAULT NULL,
    `imagen_portada` VARCHAR(500) DEFAULT NULL,
    `configuracion_personalizada` JSON DEFAULT NULL, -- Override de plantilla: colores, fuentes, textos
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug_url` (`slug_url`),
    UNIQUE KEY `uk_token_unico` (`token_unico`),
    KEY `idx_usuario` (`usuario_id`),
    KEY `idx_orden` (`orden_id`),
    KEY `idx_plantilla` (`plantilla_id`),
    KEY `idx_fecha_evento` (`fecha_evento`),
    KEY `idx_activo` (`activo`),
    CONSTRAINT `fk_evento_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_evento_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_evento_plantilla` FOREIGN KEY (`plantilla_id`) REFERENCES `plantillas` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 5. INVITADOS - Guests for each event
-- =============================================================================
CREATE TABLE `invitados` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED NOT NULL,
    `nombre_completo` VARCHAR(200) NOT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `telefono` VARCHAR(20) DEFAULT NULL,
    `token_rsvp` CHAR(32) NOT NULL, -- 16 bytes = 32 hex chars
    `respuesta_rsvp` ENUM('pendiente', 'confirmado', 'rechazado') NOT NULL DEFAULT 'pendiente',
    `num_acompanantes` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `comentario` TEXT DEFAULT NULL,
    `respondido_en` DATETIME DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_token_rsvp` (`token_rsvp`),
    KEY `idx_evento` (`evento_id`),
    KEY `idx_respuesta` (`respuesta_rsvp`),
    KEY `idx_token_rsvp` (`token_rsvp`),
    CONSTRAINT `fk_invitado_evento` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 6. FOTOS_EVENTO - Event photo album
-- =============================================================================
CREATE TABLE `fotos_evento` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED NOT NULL,
    `invitado_id` INT UNSIGNED DEFAULT NULL, -- Quién subió la foto
    `archivo_original` VARCHAR(255) NOT NULL,
    `archivo_path` VARCHAR(500) NOT NULL, -- Path relativo: uploads/eventos/{evento_id}/archivo.webp
    `archivo_url` VARCHAR(500) NOT NULL, -- URL pública: /uploads/eventos/{id}/archivo.webp
    `descripcion` VARCHAR(500) DEFAULT NULL,
    `tamano_archivo` INT UNSIGNED NOT NULL, -- Bytes
    `mime_type` VARCHAR(50) NOT NULL,
    `ancho` INT UNSIGNED DEFAULT NULL,
    `alto` INT UNSIGNED DEFAULT NULL,
    `aprobada` TINYINT(1) NOT NULL DEFAULT 0, -- Moderación
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evento` (`evento_id`),
    KEY `idx_invitado` (`invitado_id`),
    KEY `idx_aprobada` (`aprobada`),
    CONSTRAINT `fk_foto_evento` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_foto_invitado` FOREIGN KEY (`invitado_id`) REFERENCES `invitados` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 7. ACTIVIDADES - Activity log / CRM activities
-- =============================================================================
CREATE TABLE `actividades` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED DEFAULT NULL,
    `invitado_id` INT UNSIGNED DEFAULT NULL,
    `usuario_id` INT UNSIGNED DEFAULT NULL, -- Quién realizó la actividad
    `tipo_actividad` ENUM(
        'creacion_evento', 'edicion_evento', 'pago_recibido', 
        'rsvp_confirmado', 'rsvp_rechazado', 'foto_subida',
        'foto_aprobada', 'email_enviado', 'whatsapp_enviado',
        'recordatorio_enviado', 'otro'
    ) NOT NULL,
    `descripcion` TEXT NOT NULL,
    `metadata` JSON DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evento` (`evento_id`),
    KEY `idx_invitado` (`invitado_id`),
    KEY `idx_usuario` (`usuario_id`),
    KEY `idx_tipo` (`tipo_actividad`),
    KEY `idx_creado` (`creado_en`),
    CONSTRAINT `fk_actividad_evento` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_actividad_invitado` FOREIGN KEY (`invitado_id`) REFERENCES `invitados` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_actividad_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 8. CONFIGURACION - Platform settings
-- =============================================================================
CREATE TABLE `configuracion` (
    `clave` VARCHAR(100) NOT NULL,
    `valor` TEXT NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `tipo` ENUM('string', 'int', 'float', 'bool', 'json') NOT NULL DEFAULT 'string',
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- INSERT DEFAULT CONFIGURATION
-- =============================================================================
INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`, `tipo`) VALUES
('app_name', 'Invita', 'Nombre de la plataforma', 'string'),
('app_url', 'https://tu-dominio.com', 'URL base de la aplicación', 'string'),
('mp_webhook_url', '', 'URL del webhook de Mercado Pago', 'string'),
('upload_max_size', '10485760', 'Tamaño máximo de subida en bytes (10MB)', 'int'),
('upload_path', 'public/uploads', 'Ruta base para uploads', 'string'),
('max_fotos_evento', '100', 'Máximo de fotos por evento', 'int'),
('max_fotos_free', '50', 'Máximo fotos en plan gratis', 'int'),
('max_fotos_premium', '500', 'Máximo fotos en plan premium', 'int'),
('rsvp_recordatorio_dias', '1,3,7', 'Días para enviar recordatorios RSVP', 'string'),
('email_desde', 'noreply@tudominio.com', 'Email remitente', 'string'),
('email_nombre', 'Invita', 'Nombre remitente', 'string');

-- =============================================================================
-- INSERT ADMIN USER (password: admin123 - CHANGE IN PRODUCTION!)
-- =============================================================================
INSERT INTO `usuarios` (`nombre`, `apellido_paterno`, `apellido_materno`, `email`, `password_hash`, `rol`, `activo`) VALUES
('Admin', 'Invita', 'Sistema', 'admin@invitaciones.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);

-- =============================================================================
-- SAMPLE PLANTILLAS
-- =============================================================================
INSERT INTO `plantillas` (`slug`, `nombre`, `descripcion`, `categoria`, `precio`, `precio_promocional`, `imagen_principal`, `configuracion`, `activo`, `orden`) VALUES
('boda-clasica-elegante', 'Boda Clásica Elegante', 'Diseño atemporal con tipografía serif y tonos dorados', 'bodas', 299.00, 199.00, '/assets/templates/boda-clasica.jpg', '{"colores": {"primario": "#D4A574", "secundario": "#F5F0E8", "texto": "#2C2C2C"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}', 1, 1),
('boda-moderna-minimal', 'Boda Moderna Minimalista', 'Líneas limpias, mucho espacio blanco, tipografía sans-serif', 'bodas', 299.00, NULL, '/assets/templates/boda-moderna.jpg', '{"colores": {"primario": "#2D2D2D", "secundario": "#F5F5F5", "texto": "#333333"}, "fuentes": {"titulo": "Inter", "cuerpo": "Inter"}}', 1, 2),
('xv-anos-princesa', 'XV Años Princesa', 'Rosa pastel, detalles florales, tipografía romántica', 'xv_anos', 249.00, 199.00, '/assets/templates/xv-princesa.jpg', '{"colores": {"primario": "#E8B4B8", "secundario": "#FFF0F2", "texto": "#4A2C2C"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}', 1, 3),
('xv-anos-moderno', 'XV Años Moderno', 'Tonos jewel tones, geometría, estilo contemporáneo', 'xv_anos', 249.00, NULL, '/assets/templates/xv-moderno.jpg', '{"colores": {"primario": "#6B4E8C", "secundario": "#F3F0F7", "texto": "#2D1B3D"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}', 1, 4),
('bautizo-angel', 'Bautizo Ángel', 'Blanco, celeste, detalles de ángeles y cruces', 'bautizos', 199.00, 149.00, '/assets/templates/bautizo-angel.jpg', '{"colores": {"primario": "#7EC8E3", "secundario": "#F0F8FF", "texto": "#1A3C5E"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}', 1, 5),
('cumpleanos-elegante', 'Cumpleaños Elegante', 'Versátil para cualquier edad, tonos neutros con acento', 'cumpleanos', 149.00, NULL, '/assets/templates/cumple-elegante.jpg', '{"colores": {"primario": "#8B7D6B", "secundario": "#F5F2ED", "texto": "#3D3D3D"}, "fuentes": {"titulo": "Playfair Display", "cuerpo": "Inter"}}', 1, 6);

-- =============================================================================
-- VIEWS FOR COMMON QUERIES
-- =============================================================================

-- Vista: Eventos con info de usuario y plantilla
CREATE OR REPLACE VIEW `v_eventos_completos` AS
SELECT 
    e.*,
    u.nombre AS usuario_nombre,
    u.email AS usuario_email,
    p.nombre AS plantilla_nombre,
    p.categoria AS plantilla_categoria
FROM eventos e
JOIN usuarios u ON e.usuario_id = u.id
JOIN plantillas p ON e.plantilla_id = p.id;

-- Vista: Invitados con stats de RSVP
CREATE OR REPLACE VIEW `v_invitados_rsvp` AS
SELECT 
    i.*,
    e.titulo_evento,
    e.slug_url,
    e.token_unico,
    CASE 
        WHEN i.respuesta_rsvp = 'confirmado' THEN 1 ELSE 0 END AS confirmado,
    CASE 
        WHEN i.respuesta_rsvp = 'rechazado' THEN 1 ELSE 0 END AS rechazado,
    CASE 
        WHEN i.respuesta_rsvp = 'pendiente' THEN 1 ELSE 0 END AS pendiente
FROM invitados i
JOIN eventos e ON i.evento_id = e.id
WHERE i.activo = 1;

-- Vista: Stats de evento
CREATE OR REPLACE VIEW `v_evento_stats` AS
SELECT 
    e.id,
    e.titulo_evento,
    e.slug_url,
    COUNT(DISTINCT i.id) AS total_invitados,
    SUM(CASE WHEN i.respuesta_rsvp = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
    SUM(CASE WHEN i.respuesta_rsvp = 'rechazado' THEN 1 ELSE 0 END) AS rechazados,
    SUM(CASE WHEN i.respuesta_rsvp = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
    COUNT(DISTINCT f.id) AS total_fotos,
    SUM(CASE WHEN f.aprobada = 1 THEN 1 ELSE 0 END) AS fotos_aprobadas
FROM eventos e
LEFT JOIN invitados i ON e.id = i.evento_id AND i.activo = 1
LEFT JOIN fotos_evento f ON e.id = f.evento_id AND f.activo = 1
WHERE e.activo = 1
GROUP BY e.id;

-- =============================================================================
-- STORED PROCEDURES
-- =============================================================================

DELIMITER //

-- Procedimiento: Crear evento desde orden aprobado
CREATE PROCEDURE `sp_crear_evento_desde_orden`(
    IN p_orden_id INT UNSIGNED,
    OUT p_evento_id INT UNSIGNED
)
BEGIN
    DECLARE v_usuario_id INT UNSIGNED;
    DECLARE v_plantilla_id INT UNSIGNED;
    DECLARE v_slug_base VARCHAR(100);
    DECLARE v_slug_final VARCHAR(100);
    DECLARE v_counter INT DEFAULT 0;
    
    -- Obtener datos de la orden
    SELECT usuario_id, plantilla_id INTO v_usuario_id, v_plantilla_id
    FROM ordenes WHERE id = p_orden_id AND estatus = 'aprobado';
    
    IF v_usuario_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Orden no encontrada o no aprobada';
    END IF;
    
    -- Generar slug base desde plantilla
    SELECT LOWER(REPLACE(REPLACE(nombre, ' ', '-'), 'ó', 'o')) INTO v_slug_base
    FROM plantillas WHERE id = v_plantilla_id;
    
    SET v_slug_final = v_slug_base;
    SET v_counter = 1;
    
    -- Asegurar unicidad del slug
    WHILE EXISTS(SELECT 1 FROM eventos WHERE slug_url = v_slug_final) DO
        SET v_counter = v_counter + 1;
        SET v_slug_final = CONCAT(v_slug_base, '-', v_counter);
    END WHILE;
    
    -- Crear evento
    INSERT INTO eventos (
        usuario_id, orden_id, plantilla_id, slug_url, token_unico,
        tipo_evento, titulo_evento, descripcion, fecha_evento, lugar,
        configuracion_personalizada, activo
    ) VALUES (
        v_usuario_id, p_orden_id, v_plantilla_id, v_slug_final,
        SHA2(CONCAT(UUID(), NOW()), 256), -- token_unico
        'otro', 'Mi Evento', 'Descripción del evento', 
        DATE_ADD(NOW(), INTERVAL 30 DAY), -- fecha por defecto 30 días
        'Por definir',
        '{}', 1
    );
    
    SET p_evento_id = LAST_INSERT_ID();
    
    -- Actualizar orden con evento_id
    UPDATE ordenes SET evento_id = p_evento_id WHERE id = p_orden_id;
    
END //

-- Procedimiento: Obtener stats de evento
CREATE PROCEDURE `sp_evento_stats`(IN p_evento_id INT UNSIGNED)
BEGIN
    SELECT 
        e.titulo_evento,
        e.slug_url,
        COUNT(DISTINCT i.id) AS total_invitados,
        SUM(CASE WHEN i.respuesta_rsvp = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
        SUM(CASE WHEN i.respuesta_rsvp = 'rechazado' THEN 1 ELSE 0 END) AS rechazados,
        SUM(CASE WHEN i.respuesta_rsvp = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
        COUNT(DISTINCT f.id) AS total_fotos,
        SUM(CASE WHEN f.aprobada = 1 THEN 1 ELSE 0 END) AS fotos_aprobadas,
        COALESCE(SUM(f.tamano_archivo), 0) AS tamano_total_fotos
    FROM eventos e
    LEFT JOIN invitados i ON e.id = i.evento_id AND i.activo = 1
    LEFT JOIN fotos_evento f ON e.id = f.evento_id AND f.activo = 1
    WHERE e.id = p_evento_id
    GROUP BY e.id;
END //

DELIMITER ;

-- =============================================================================
-- TRIGGERS
-- =============================================================================

DELIMITER //

-- Trigger: Log actividad al crear invitado
CREATE TRIGGER `trg_invitado_after_insert` AFTER INSERT ON `invitados`
FOR EACH ROW
BEGIN
    INSERT INTO actividades (evento_id, invitado_id, tipo_actividad, descripcion, metadata)
    VALUES (NEW.evento_id, NEW.id, 'otro', 'Invitado agregado', JSON_OBJECT('nombre', NEW.nombre_completo));
END //

-- Trigger: Log actividad al responder RSVP
CREATE TRIGGER `trg_invitado_after_update` AFTER UPDATE ON `invitados`
FOR EACH ROW
BEGIN
    IF OLD.respuesta_rsvp != NEW.respuesta_rsvp THEN
        INSERT INTO actividades (evento_id, invitado_id, tipo_actividad, descripcion, metadata)
        VALUES (
            NEW.evento_id, 
            NEW.id, 
            CASE NEW.respuesta_rsvp 
                WHEN 'confirmado' THEN 'rsvp_confirmado'
                WHEN 'rechazado' THEN 'rsvp_rechazado'
                ELSE 'otro'
            END,
            CONCAT('RSVP: ', NEW.respuesta_rsvp),
            JSON_OBJECT('anterior', OLD.respuesta_rsvp, 'nuevo', NEW.respuesta_rsvp)
        );
    END IF;
END //

-- Trigger: Log actividad al subir foto
CREATE TRIGGER `trg_foto_after_insert` AFTER INSERT ON `fotos_evento`
FOR EACH ROW
BEGIN
    INSERT INTO actividades (evento_id, invitado_id, tipo_actividad, descripcion, metadata)
    VALUES (NEW.evento_id, NEW.invitado_id, 'foto_subida', 'Foto subida al álbum', 
        JSON_OBJECT('archivo', NEW.archivo_original, 'tamano', NEW.tamano_archivo));
END //

DELIMITER ;

-- =============================================================================
-- INDEXES FOR PERFORMANCE
-- =============================================================================

-- Índices compuestos para queries frecuentes
CREATE INDEX `idx_ordenes_usuario_estatus` ON `ordenes` (`usuario_id`, `estatus`);
CREATE INDEX `idx_eventos_usuario_activo` ON `eventos` (`usuario_id`, `activo`);
CREATE INDEX `idx_invitados_evento_respuesta` ON `invitados` (`evento_id`, `respuesta_rsvp`);
CREATE INDEX `idx_fotos_evento_aprobada` ON `fotos_evento` (`evento_id`, `aprobada`);
CREATE INDEX `idx_actividades_evento_creado` ON `actividades` (`evento_id`, `creado_en`);

-- =============================================================================
-- GRANTS (ejecutar como root)
-- =============================================================================
-- CREATE USER 'invitaciones_user'@'%' IDENTIFIED BY 'password_seguro';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- FLUSH PRIVILEGES;

-- =============================================================================
-- FIN DEL SCRIPT
-- =============================================================================