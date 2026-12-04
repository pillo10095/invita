-- =============================================================================
-- Migration: Extended Tables for Invita
-- Created: 2026-01-30
-- Description: Add extended tables for email logs, notifications, coupons, subscriptions, audit log
-- =============================================================================

-- =============================================================================
-- EXTENDED TABLES
-- =============================================================================

-- 8. CONFIGURACION - Platform settings
CREATE TABLE IF NOT EXISTS `configuracion` (
    `clave` VARCHAR(100) NOT NULL,
    `valor` TEXT NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `tipo` ENUM('string', 'int', 'float', 'bool', 'json') NOT NULL DEFAULT 'string',
    `actualizado_en` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. EMAIL_LOGS - Email delivery tracking
CREATE TABLE IF NOT EXISTS `email_logs` (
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
CREATE TABLE IF NOT EXISTS `notificaciones` (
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
CREATE TABLE IF NOT EXISTS `cupones` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(50) NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `tipo_descuento` ENUM('porcentaje', 'monto_fijo') NOT NULL,
    `valor_descuento` DECIMAL(10,2) NOT NULL,
    `uso_maximo` INT UNSIGNED DEFAULT NULL,
    `uso_actual` INT UNSIGNED NOT NULL DEFAULT 0,
    `usuario_id` INT UNSIGNED DEFAULT NULL,
    `plantilla_id` INT UNSIGNED DEFAULT NULL,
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
CREATE TABLE IF NOT EXISTS `planes_suscripcion` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `precio_mensual` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_anual` DECIMAL(10,2) DEFAULT NULL,
    `max_eventos` INT UNSIGNED NOT NULL DEFAULT 1,
    `max_fotos_evento` INT UNSIGNED NOT NULL DEFAULT 50,
    `max_invitados_evento` INT UNSIGNED DEFAULT NULL,
    `funciones` JSON DEFAULT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `orden` INT UNSIGNED NOT NULL DEFAULT 0,
    `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_nombre` (`nombre`),
    KEY `idx_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. SUSCRIPCIONES - Client subscriptions
CREATE TABLE IF NOT EXISTS `suscripciones` (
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
CREATE TABLE IF NOT EXISTS `pagos_suscripcion` (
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
CREATE TABLE IF NOT EXISTS `auditoria` (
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
-- ADDITIONAL INDEXES FOR PERFORMANCE
-- =============================================================================

CREATE INDEX IF NOT EXISTS `idx_ordenes_usuario_estatus` ON `ordenes` (`usuario_id`, `estatus`);
CREATE INDEX IF NOT EXISTS `idx_eventos_usuario_activo` ON `eventos` (`usuario_id`, `activo`);
CREATE INDEX IF NOT EXISTS `idx_invitados_evento_respuesta` ON `invitados` (`evento_id`, `respuesta_rsvp`);
CREATE INDEX IF NOT EXISTS `idx_fotos_evento_aprobada` ON `fotos_evento` (`evento_id`, `aprobada`);
CREATE INDEX IF NOT EXISTS `idx_actividades_evento_creado` ON `actividades` (`evento_id`, `creado_en`);
CREATE INDEX IF NOT EXISTS `idx_email_logs_evento_estado` ON `email_logs` (`evento_id`, `estado`);
CREATE INDEX IF NOT EXISTS `idx_notificaciones_usuario_creado` ON `notificaciones` (`usuario_id`, `creado_en`);
CREATE INDEX IF NOT EXISTS `idx_auditoria_tabla_fecha` ON `auditoria` (`tabla_afectada`, `creado_en`);
CREATE INDEX IF NOT EXISTS `idx_cupones_fecha_activo` ON `cupones` (`fecha_inicio`, `fecha_fin`, `activo`);
CREATE INDEX IF NOT EXISTS `idx_suscripciones_proximo_pago` ON `suscripciones` (`proximo_pago`);
CREATE INDEX IF NOT EXISTS `idx_pagos_suscripcion_fecha` ON `pagos_suscripcion` (`pagado_en`);

-- =============================================================================
-- EVENTS (Scheduled tasks) - Enable with: SET GLOBAL event_scheduler = ON;
-- =============================================================================

-- Event: Clean expired tokens daily
CREATE EVENT IF NOT EXISTS `evt_limpiar_tokens_expirados`
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
    DELETE FROM `invitados` 
    WHERE `respuesta_rsvp` = 'pendiente' 
    AND `creado_en` < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Event: Send RSVP reminders daily at 8 AM
CREATE EVENT IF NOT EXISTS `evt_enviar_recordatorios_rsvp`
ON SCHEDULE EVERY 1 DAY
STARTS '08:00:00'
DO
    CALL `sp_enviar_recordatorios_rsvp`();

-- Event: Verify pending payments every 30 minutes
CREATE EVENT IF NOT EXISTS `evt_verificar_pagos_pendientes`
ON SCHEDULE EVERY 30 MINUTE
DO
    CALL `sp_verificar_pagos_pendientes`;

-- Event: Clean old logs monthly
CREATE EVENT IF NOT EXISTS `evt_limpiar_logs_antiguos`
ON SCHEDULE EVERY 1 MONTH
STARTS '02:00:00'
DO
    DELETE FROM `email_logs` WHERE `creado_en` < DATE_SUB(NOW(), INTERVAL 30 DAY);
    DELETE FROM `notificaciones` WHERE `leida` = 1 AND `leida_en` < DATE_SUB(NOW(), INTERVAL 30 DAY);
    DELETE FROM `auditoria` WHERE `creado_en` < DATE_SUB(NOW(), INTERVAL 90 DAY);
    DELETE FROM `actividades` WHERE `creado_en` < DATE_SUB(NOW(), INTERVAL 180 DAY);

-- =============================================================================
-- GRANTS (run as root)
-- =============================================================================
-- CREATE USER 'invitaciones_user'@'%' IDENTIFIED BY 'secure_password';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- GRANT EXECUTE ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- GRANT EVENT ON `invitaciones_saas`.* TO 'invitaciones_user'@'%';
-- FLUSH PRIVILEGES;