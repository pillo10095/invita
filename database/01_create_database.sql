-- =============================================================================
-- INVITA - Digital Invitation SaaS Database Schema
-- MySQL 8.0+ (utf8mb4) - Core Schema
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `invitaciones_saas` 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `invitaciones_saas`;

-- =============================================================================
-- CORE TABLES
-- =============================================================================

-- 1. USUARIOS - Platform users (Admin, Client)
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
    `email_verificado` TINYINT(1) NOT NULL DEFAULT 0,
    `ultimo_acceso` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email` (`email`),
    KEY `idx_rol_activo` (`rol`, `activo`),
    KEY `idx_email_verificado` (`email_verificado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. PLANTILLAS - Invitation templates
CREATE TABLE `plantillas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(100) NOT NULL,
    `nombre` VARCHAR(200) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `categoria` VARCHAR(100) NOT NULL,
    `precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_promocional` DECIMAL(10,2) DEFAULT NULL,
    `imagen_principal` VARCHAR(500) DEFAULT NULL,
    `imagenes_gallery` JSON DEFAULT NULL,
    `configuracion` JSON DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `orden` INT UNSIGNED NOT NULL DEFAULT 0,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_categoria_activo` (`categoria`, `activo`),
    KEY `idx_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ORDENES - Orders/Purchases
CREATE TABLE `ordenes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `plantilla_id` INT UNSIGNED NOT NULL,
    `preference_id` VARCHAR(100) DEFAULT NULL,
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

-- 4. EVENTOS - Events created by clients
CREATE TABLE `eventos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `orden_id` INT UNSIGNED DEFAULT NULL,
    `plantilla_id` INT UNSIGNED NOT NULL,
    `slug_url` VARCHAR(100) NOT NULL,
    `token_unico` CHAR(64) NOT NULL,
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
    `configuracion_personalizada` JSON DEFAULT NULL,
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

-- 5. INVITADOS - Guests for each event
CREATE TABLE `invitados` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED NOT NULL,
    `nombre_completo` VARCHAR(200) NOT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `telefono` VARCHAR(20) DEFAULT NULL,
    `token_rsvp` CHAR(32) NOT NULL,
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

-- 6. FOTOS_EVENTO - Event photo album
CREATE TABLE `fotos_evento` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED NOT NULL,
    `invitado_id` INT UNSIGNED DEFAULT NULL,
    `archivo_original` VARCHAR(255) NOT NULL,
    `archivo_path` VARCHAR(500) NOT NULL,
    `archivo_url` VARCHAR(500) NOT NULL,
    `descripcion` VARCHAR(500) DEFAULT NULL,
    `tamano_archivo` INT UNSIGNED NOT NULL,
    `mime_type` VARCHAR(50) NOT NULL,
    `ancho` INT UNSIGNED DEFAULT NULL,
    `alto` INT UNSIGNED DEFAULT NULL,
    `aprobada` TINYINT(1) NOT NULL DEFAULT 0,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evento` (`evento_id`),
    KEY `idx_invitado` (`invitado_id`),
    KEY `idx_aprobada` (`aprobada`),
    CONSTRAINT `fk_foto_evento` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_foto_invitado` FOREIGN KEY (`invitado_id`) REFERENCES `invitados` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. ACTIVIDADES - Activity log / CRM activities
CREATE TABLE `actividades` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED DEFAULT NULL,
    `invitado_id` INT UNSIGNED DEFAULT NULL,
    `usuario_id` INT UNSIGNED DEFAULT NULL,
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
-- EXTENDED TABLES
-- =============================================================================

-- 8. CONFIGURACION - Platform settings
CREATE TABLE `configuracion` (
    `clave` VARCHAR(100) NOT NULL,
    `valor` TEXT NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `tipo` ENUM('string', 'int', 'float', 'bool', 'json') NOT NULL DEFAULT 'string',
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. EMAIL_LOGS - Email delivery tracking
CREATE TABLE `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `evento_id` INT UNSIGNED DEFAULT NULL,
    `invitado_id` INT UNSIGNED DEFAULT NULL,
    `tipo_email` VARCHAR(50) NOT NULL,
    `destinatario` VARCHAR(255) NOT NULL,
    `asunto` VARCHAR(255) NOT NULL,
    `estado` ENUM('pendiente', 'enviado', 'fallido', 'rebotado') NOT NULL DEFAULT 'pendiente',
    `proveedor` VARCHAR(50) DEFAULT NULL,
    `proveedor_id` VARCHAR(100) DEFAULT NULL,
    `intentos` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `error_mensaje` TEXT DEFAULT NULL,
    `enviado_en` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_evento` (`evento_id`),
    KEY `idx_invitado` (`invitado_id`),
    KEY `idx_estado` (`estado`),
    KEY `idx_creado` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. NOTIFICACIONES - In-app notifications
CREATE TABLE `notificaciones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `tipo` VARCHAR(50) NOT NULL,
    `titulo` VARCHAR(255) NOT NULL,
    `mensaje` TEXT NOT NULL,
    `leida` TINYINT(1) NOT NULL DEFAULT 0,
    `datos` JSON DEFAULT NULL,
    `leida_en` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_usuario_leida` (`usuario_id`, `leida`),
    KEY `idx_creado` (`creado_en`),
    CONSTRAINT `fk_notificacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. CUPONES - Discount coupons
CREATE TABLE `cupones` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(50) NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `tipo_descuento` ENUM('porcentaje', 'monto_fijo') NOT NULL,
    `valor_descuento` DECIMAL(10,2) NOT NULL,
    `uso_maximo` INT UNSIGNED DEFAULT NULL,
    `uso_actual` INT UNSIGNED NOT NULL DEFAULT 0,
    `usuario_id` INT UNSIGNED DEFAULT NULL, -- NULL = global, specific user if set
    `plantilla_id` INT UNSIGNED DEFAULT NULL, -- NULL = all templates
    `fecha_inicio` DATETIME NOT NULL,
    `fecha_fin` DATETIME NOT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_codigo` (`codigo`),
    KEY `idx_fecha` (`fecha_inicio`, `fecha_fin`),
    KEY `idx_activo` (`activo`),
    CONSTRAINT `fk_cupon_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_cupon_plantilla` FOREIGN KEY (`plantilla_id`) REFERENCES `plantillas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. PLANES_SUSCRIPCION - Subscription plans for clients
CREATE TABLE `planes_suscripcion` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `precio_mensual` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_anual` DECIMAL(10,2) DEFAULT NULL,
    `max_eventos` INT UNSIGNED NOT NULL DEFAULT 1,
    `max_fotos_evento` INT UNSIGNED NOT NULL DEFAULT 50,
    `max_invitados_evento` INT UNSIGNED DEFAULT NULL,
    `funciones` JSON DEFAULT NULL, -- {"dominio_personalizado": true, "soporte_prioritario": true}
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `orden` INT UNSIGNED NOT NULL DEFAULT 0,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_nombre` (`nombre`),
    KEY `idx_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. SUSCRIPCIONES - Client subscriptions
CREATE TABLE `suscripciones` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `ciclo_facturacion` ENUM('mensual', 'anual') NOT NULL DEFAULT 'mensual',
    `estado` ENUM('activa', 'cancelada', 'vencida', 'pausada') NOT NULL DEFAULT 'activa',
    `fecha_inicio` DATETIME NOT NULL,
    `fecha_fin` DATETIME DEFAULT NULL,
    `proximo_pago` DATETIME DEFAULT NULL,
    `mp_subscription_id` VARCHAR(100) DEFAULT NULL,
    `cancelada_en` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_usuario_estado` (`usuario_id`, `estado`),
    KEY `idx_proximo_pago` (`proximo_pago`),
    CONSTRAINT `fk_suscripcion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_suscripcion_plan` FOREIGN KEY (`plan_id`) REFERENCES `planes_suscripcion` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. PAGOS_SUSCRIPCION - Subscription payments history
CREATE TABLE `pagos_suscripcion` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `suscripcion_id` INT UNSIGNED NOT NULL,
    `orden_id` INT UNSIGNED DEFAULT NULL,
    `monto` DECIMAL(10,2) NOT NULL,
    `moneda` CHAR(3) NOT NULL DEFAULT 'MXN',
    `estado` ENUM('pendiente', 'aprobado', 'rechazado', 'reembolsado') NOT NULL DEFAULT 'pendiente',
    `mp_payment_id` VARCHAR(100) DEFAULT NULL,
    `periodo_inicio` DATETIME NOT NULL,
    `periodo_fin` DATETIME NOT NULL,
    `pagado_en` DATETIME DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_suscripcion` (`suscripcion_id`),
    KEY `idx_estado` (`estado`),
    KEY `idx_pagado_en` (`pagado_en`),
    CONSTRAINT `fk_pago_suscripcion` FOREIGN KEY (`suscripcion_id`) REFERENCES `suscripciones` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. AUDITORIA - Audit log for sensitive operations
CREATE TABLE `auditoria` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED DEFAULT NULL,
    `accion` VARCHAR(100) NOT NULL,
    `tabla_afectada` VARCHAR(50) NOT NULL,
    `registro_id` VARCHAR(50) DEFAULT NULL,
    `valores_anteriores` JSON DEFAULT NULL,
    `valores_nuevos` JSON DEFAULT NULL,
    `ip` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_usuario` (`usuario_id`),
    KEY `idx_tabla_registro` (`tabla_afectada`, `registro_id`),
    KEY `idx_creado` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- VIEWS
-- =============================================================================

-- Vista: Eventos completos con info de usuario y plantilla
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
    CASE WHEN i.respuesta_rsvp = 'confirmado' THEN 1 ELSE 0 END AS confirmado,
    CASE WHEN i.respuesta_rsvp = 'rechazado' THEN 1 ELSE 0 END AS rechazado,
    CASE WHEN i.respuesta_rsvp = 'pendiente' THEN 1 ELSE 0 END AS pendiente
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
    SUM(CASE WHEN f.aprobada = 1 THEN 1 ELSE 0 END) AS fotos_aprobadas,
    COALESCE(SUM(f.tamano_archivo), 0) AS tamaño_total_fotos
FROM eventos e
LEFT JOIN invitados i ON e.id = i.evento_id AND i.activo = 1
LEFT JOIN fotos_evento f ON e.id = f.evento_id AND f.activo = 1
WHERE e.activo = 1
GROUP BY e.id;

-- Vista: Órdenes con detalles
CREATE OR REPLACE VIEW `v_ordenes_completas` AS
SELECT 
    o.*,
    u.nombre AS usuario_nombre,
    u.email AS usuario_email,
    u.apellido_paterno,
    u.apellido_materno,
    p.nombre AS plantilla_nombre,
    p.categoria AS plantilla_categoria
FROM ordenes o
JOIN usuarios u ON o.usuario_id = u.id
JOIN plantillas p ON o.plantilla_id = p.id;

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
        SHA2(CONCAT(UUID(), NOW()), 256),
        'otro', 'Mi Evento', 'Descripción del evento', 
        DATE_ADD(NOW(), INTERVAL 30 DAY),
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
        COALESCE(SUM(f.tamano_archivo), 0) AS tamaño_total_fotos
    FROM eventos e
    LEFT JOIN invitados i ON e.id = i.evento_id AND i.activo = 1
    LEFT JOIN fotos_evento f ON e.id = f.evento_id AND f.activo = 1
    WHERE e.id = p_evento_id
    GROUP BY e.id;
END //

-- Procedimiento: Limpiar tokens expirados
CREATE PROCEDURE `sp_limpiar_tokens_expirados`()
BEGIN
    DELETE FROM invitados 
    WHERE respuesta_rsvp = 'pendiente' 
    AND creado_en < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    DELETE FROM email_logs 
    WHERE creado_en < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    DELETE FROM notificaciones 
    WHERE leida = 1 
    AND leida_en < DATE_SUB(NOW(), INTERVAL 30 DAY);
END //

-- Procedimiento: Enviar recordatorios RSVP
CREATE PROCEDURE `sp_enviar_recordatorios_rsvp`()
BEGIN
    DECLARE v_dias INT DEFAULT 0;
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_invitado_id INT UNSIGNED;
    DECLARE v_token VARCHAR(32);
    DECLARE v_email VARCHAR(255);
    DECLARE v_nombre VARCHAR(200);
    DECLARE v_evento_titulo VARCHAR(200);
    DECLARE v_evento_slug VARCHAR(100);
    DECLARE v_evento_token CHAR(64);
    
    DECLARE cur CURSOR FOR
        SELECT i.id, i.token_rsvp, i.email, i.nombre_completo,
               e.titulo_evento, e.slug_url, e.token_unico
        FROM invitados i
        JOIN eventos e ON i.evento_id = e.id
        WHERE i.respuesta_rsvp = 'pendiente'
        AND i.activo = 1
        AND e.activo = 1
        AND e.fecha_evento > NOW()
        AND e.fecha_evento <= DATE_ADD(NOW(), INTERVAL 7 DAY);
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur;
    
    read_loop: LOOP
        FETCH cur INTO v_invitado_id, v_token, v_email, v_nombre, v_evento_titulo, v_evento_slug, v_evento_token;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Aquí se llamaría al servicio de email
        -- INSERT INTO email_logs ...
        
    END LOOP;
    
    CLOSE cur;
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

-- Trigger: Log actividad al aprobar foto
CREATE TRIGGER `trg_foto_after_update` AFTER UPDATE ON `fotos_evento`
FOR EACH ROW
BEGIN
    IF OLD.aprobada != NEW.aprobada THEN
        INSERT INTO actividades (evento_id, invitado_id, tipo_actividad, descripcion, metadata)
        VALUES (
            NEW.evento_id, 
            NEW.invitado_id, 
            CASE NEW.aprobada WHEN 1 THEN 'foto_aprobada' ELSE 'foto_rechazada' END,
            CONCAT('Foto ', IF(NEW.aprobada = 1, 'aprobada', 'rechazada')),
            JSON_OBJECT('archivo', NEW.archivo_original, 'aprobada', NEW.aprobada)
        );
    END IF;
END //

-- Trigger: Auditoría de cambios en usuarios
CREATE TRIGGER `trg_usuario_audit` AFTER UPDATE ON `usuarios`
FOR EACH ROW
BEGIN
    INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, valores_anteriores, valores_nuevos)
    VALUES (NEW.id, 'actualizar', 'usuarios', NEW.id, 
        JSON_OBJECT('nombre', OLD.nombre, 'email', OLD.email, 'rol', OLD.rol, 'activo', OLD.activo),
        JSON_OBJECT('nombre', NEW.nombre, 'email', NEW.email, 'rol', NEW.rol, 'activo', NEW.activo)
    );
END //

-- Trigger: Auditoría de órdenes
CREATE TRIGGER `trg_orden_audit` AFTER UPDATE ON `ordenes`
FOR EACH ROW
BEGIN
    IF OLD.estatus != NEW.estatus THEN
        INSERT INTO auditoria (accion, tabla_afectada, registro_id, valores_anteriores, valores_nuevos)
        VALUES ('cambiar_estatus', 'ordenes', NEW.id,
            JSON_OBJECT('estatus', OLD.estatus),
            JSON_OBJECT('estatus', NEW.estatus)
        );
    END IF;
END //

DELIMITER ;

-- =============================================================================
-- ADDITIONAL INDEXES FOR PERFORMANCE
-- =============================================================================

-- Composite indexes for common queries
CREATE INDEX `idx_ordenes_usuario_estatus` ON `ordenes` (`usuario_id`, `estatus`);
CREATE INDEX `idx_eventos_usuario_activo` ON `eventos` (`usuario_id`, `activo`);
CREATE INDEX `idx_invitados_evento_respuesta` ON `invitados` (`evento_id`, `respuesta_rsvp`);
CREATE INDEX `idx_fotos_evento_aprobada` ON `fotos_evento` (`evento_id`, `aprobada`);
CREATE INDEX `idx_actividades_evento_creado` ON `actividades` (`evento_id`, `creado_en`);
CREATE INDEX `idx_email_logs_evento_estado` ON `email_logs` (`evento_id`, `estado`);
CREATE INDEX `idx_notificaciones_usuario_creado` ON `notificaciones` (`usuario_id`, `creado_en`);
CREATE INDEX `idx_auditoria_tabla_fecha` ON `auditoria` (`tabla_afectada`, `creado_en`);

-- =============================================================================
-- EVENTS (Scheduled tasks)
-- =============================================================================

CREATE EVENT IF NOT EXISTS `evt_limpiar_tokens_expirados`
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
    CALL sp_limpiar_tokens_expirados();

CREATE EVENT IF NOT EXISTS `evt_enviar_recordatorios_rsvp`
ON SCHEDULE EVERY 1 DAY
STARTS '08:00:00'
DO
    CALL sp_enviar_recordatorios_rsvp();

CREATE EVENT IF NOT EXISTS `evt_verificar_pagos_pendientes`
ON SCHEDULE EVERY 30 MINUTE
DO
    CALL sp_verificar_pagos_pendientes();

-- =============================================================================
-- GRANTS (ejecutar como root)
-- =============================================================================
-- CREATE USER 'invitaciones_user'@'%' IDENTIFIED BY 'password_seguro';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- GRANT EXECUTE ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- GRANT EVENT ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- FLUSH PRIVILEGES;

-- =============================================================================
-- FIN DEL SCRIPT
-- =============================================================================