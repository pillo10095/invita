-- =============================================================================
-- Rollback: Extended Tables for Invita
-- Created: 2026-01-30
-- Description: Remove extended tables for email logs, notifications, coupons, subscriptions, audit log
-- =============================================================================

-- Drop events first
DROP EVENT IF EXISTS `evt_limpiar_logs_antiguos`;
DROP EVENT IF EXISTS `evt_verificar_pagos_pendientes`;
DROP EVENT IF EXISTS `evt_enviar_recordatorios_rsvp`;
DROP EVENT IF EXISTS `evt_limpiar_tokens_expirados`;

-- Drop indexes
DROP INDEX IF EXISTS `idx_ordenes_usuario_estatus` ON `ordenes`;
DROP INDEX IF EXISTS `idx_eventos_usuario_activo` ON `eventos`;
DROP INDEX IF EXISTS `idx_invitados_evento_respuesta` ON `invitados`;
DROP INDEX IF EXISTS `idx_fotos_evento_aprobada` ON `fotos_evento`;
DROP INDEX IF NOT EXISTS `idx_actividades_evento_creado` ON `actividades`;
DROP INDEX IF NOT EXISTS `idx_email_logs_evento_estado` ON `email_logs`;
DROP INDEX IF NOT EXISTS `idx_notificaciones_usuario_creado` ON `notificaciones`;
DROP INDEX IF NOT EXISTS `idx_auditoria_tabla_fecha` ON `auditoria`;
DROP INDEX IF NOT EXISTS `idx_cupones_fecha_activo` ON `cupones`;
DROP INDEX IF NOT EXISTS `idx_suscripciones_proximo_pago` ON `suscripciones`;
DROP INDEX IF NOT EXISTS `idx_pagos_suscripcion_fecha` ON `pagos_suscripcion`;

-- Drop extended tables (in reverse dependency order)
DROP TABLE IF EXISTS `auditoria`;
DROP TABLE IF EXISTS `pagos_suscripcion`;
DROP TABLE IF EXISTS `suscripciones`;
DROP TABLE IF EXISTS `planes_suscripcion`;
DROP TABLE IF EXISTS `cupones`;
DROP TABLE IF EXISTS `notificaciones`;
DROP TABLE IF EXISTS `email_logs`;
DROP TABLE IF EXISTS `configuracion`;

-- Drop events
DROP EVENT IF EXISTS `evt_limpiar_logs_antiguos`;
DROP EVENT IF EXISTS `evt_verificar_pagos_pendientes`;
DROP EVENT IF EXISTS `evt_enviar_recordatorios_rsvp`;
DROP EVENT IF EXISTS `evt_limpiar_tokens_expirados`;

-- Drop events from core schema (if they exist)
DROP EVENT IF EXISTS `evt_limpiar_tokens_expirados`;
DROP EVENT IF EXISTS `evt_enviar_recordatorios_rsvp`;
DROP EVENT IF EXISTS `evt_verificar_pagos_pendientes`;
DROP EVENT IF EXISTS `evt_limpiar_logs_antiguos`;

-- Note: Core tables (usuarios, plantillas, ordenes, eventos, invitados, fotos_evento, actividades, configuracion)
-- are NOT dropped here as they are part of the core schema (01_create_database.sql)