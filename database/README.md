# Invita Database Setup

Complete database setup for the Invita digital invitation platform.

## 📁 Structure

```
database/
├── 01_create_database.sql      # Core schema (run first)
├── 02_seed_data.sql            # Sample data for development
├── setup.php                   # Automated setup script
├── migrate.php                 # Migration runner
├── migrations/                 # Migration files
│   ├── 20260130_000001_extended_tables.sql
│   └── 20260130_000001_extended_tables_rollback.sql
├── README.md                   # This file
└── schema.sql                  # Legacy complete schema (deprecated)
```

## 🚀 Quick Start

### Option 1: Automated Setup (Recommended)

```bash
# 1. Install dependencies
composer install

# 2. Configure environment
cp .env.example .env
# Edit .env with your database credentials

# 3. Run automated setup
php database/setup.php
```

This will:
1. Create the database
2. Run core schema (tables, views, procedures, triggers)
3. Load seed data (sample users, templates, events, guests)
4. Run migrations
4. Verify setup

### Option 2: Manual Setup

```bash
# 1. Create database
mysql -u root -p < database/01_create_database.sql

# 2. Load seed data (optional)
mysql -u root -p invitaciones_saas < database/02_seed_data.sql
```

## 📊 Database Schema Overview

### Core Tables (7)
| Table | Description |
|-------|-------------|
| `usuarios` | Platform users (admin, client) |
| `plantillas` | Invitation templates |
| `ordenes` | Orders/Purchases via Mercado Pago |
| `eventos` | Events created by clients |
| `invitados` | Guest list with RSVP tokens |
| `fotos_evento` | Event photo album |
| `actividades` | Activity log / CRM activities |

### Extended Tables (8)
| Table | Description |
|-------|-------------|
| `configuracion` | Platform settings |
| `email_logs` | Email delivery tracking |
| `notificaciones` | In-app notifications |
| `cupones` | Discount coupons |
| `planes_suscripcion` | Subscription plans |
| `suscripciones` | Client subscriptions |
| `pagos_suscripcion` | Subscription payments |
| `auditoria` | Audit log |

### Views (4)
- `v_eventos_completos` - Events with user & template info
- `v_invitados_rsvp` - Guests with RSVP status
- `v_evento_stats` - Event statistics
- `v_ordenes_completas` - Orders with client & template info

### Stored Procedures (5)
- `sp_crear_evento_desde_orden` - Create event from approved order
- `sp_evento_stats` - Get event statistics
- `sp_limpiar_tokens_expirados` - Clean expired tokens
- `sp_enviar_recordatorios_rsvp` - Send RSVP reminders
- `sp_verificar_pagos_pendientes` - Check pending payments

### Triggers (6)
- `trg_invitado_after_insert` - Log guest creation
- `trg_invitado_after_update` - Log RSVP changes
- `trg_foto_after_insert` - Log photo uploads
- `trg_foto_after_update` - Log photo approval/rejection
- `trg_usuario_audit` - Audit user changes
- `trg_orden_audit` - Audit order status changes

### Events (Scheduled Tasks)
- `evt_limpiar_tokens_expirados` - Daily cleanup
- `evt_enviar_recordatorios_rsvp` - Daily RSVP reminders at 8 AM
- `evt_verificar_pagos_pendientes` - Check payments every 30 min
- `evt_limpiar_logs_antiguos` - Monthly log cleanup

## 🔧 Migration System

### Run Migrations
```bash
php database/migrate.php migrate
```

### Check Status
```bash
php database/migrate.php status
```

### Rollback (last N migrations)
```bash
php database/migrate.php rollback 1
```

### Create New Migration
```bash
php database/migrate.php create add_new_feature
```

## 🌱 Seed Data

The seed data includes:

### Users (8)
- 1 Admin: `admin@invitaciones.com` / `password123`
- 7 Clients with realistic data

### Templates (11)
- 3 Bodas (Classic, Modern, Rustic)
- 2 XV Años (Princesa, Moderno)
- 2 Bautizos (Ángel, Moderno)
- 2 Cumpleaños (Elegante, Tropical)
- 2 Corporativos (Aniversario, Navidad)

### Sample Events (4)
- María & Carlos Wedding (Jun 2026)
- Sofía's XV Años (Aug 2026)
- Emilio's Baptism (Apr 2026)
- Luis 30th Birthday (Jul 2026)

### Guests (27)
- 10 Wedding guests
- 5 XV Años guests
- 4 Baptism guests
- 8 Birthday guests

### Photos (8)
- 8 Approved photos across events

### Coupons (7)
- BIENVENIDA10, BODA2024, XV15ANOS, BAUTIZO2024, NAVIDAD2024, PRIMERACOMPRA, AGENCIA2024

### Plans (5)
- Free, Evento Único, Premium Mensual, Premium Anual, Enterprise

## 🔐 Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@invitaciones.com | password123 |
| Client | maria.gonzalez@email.com | password123 |
| Client | carlos.rodriguez@email.com | password123 |

*All passwords are hashed with bcrypt (cost 10)*

## 🛠️ Development Commands

```bash
# Full reset (careful!)
php database/setup.php

# Just run migrations
php database/migrate.php migrate

# Check migration status
php database/migrate.php status

# Rollback last migration
php database/migrate.php rollback 1

# Create new migration
php database/migrate.php create add_new_column

# Verify database
php database/setup.php
```

## 📝 Creating Migrations

```bash
# Create new migration
php database/migrate.php create add_user_preferences

# Creates:
# migrations/20260130_120000_add_user_preferences.sql
# migrations/20260130_120000_add_user_preferences_rollback.sql
```

### Migration File Template

```sql
-- Migration: add_user_preferences
-- Created: 2026-01-30 12:00:00

-- Up
ALTER TABLE `usuarios` ADD COLUMN `preferencias` JSON DEFAULT NULL AFTER `celular`;

-- Down (in rollback file)
ALTER TABLE `usuarios` DROP COLUMN `preferencias`;
```

## 🔍 Verification

After setup, verify:

```bash
# Check tables
mysql -u root -p invitaciones_saas -e "SHOW TABLES"

# Check record counts
mysql -u root -p invitaciones_saas -e "
SELECT 'usuarios' as t, COUNT(*) c FROM usuarios UNION
SELECT 'plantillas', COUNT(*) FROM plantillas UNION
SELECT 'ordenes', COUNT(*) FROM ordenes UNION
SELECT 'eventos', COUNT(*) FROM eventos UNION
SELECT 'invitados', COUNT(*) FROM invitados;
"
```

## 🐳 Docker Setup

```bash
# Start all services
docker-compose up -d

# Run setup inside container
docker-compose exec app php database/setup.php

# Access MySQL
docker-compose exec db mysql -u invitaciones_user -p invitaciones_saas
```

## 🔒 Production Checklist

- [ ] Change default passwords
- [ ] Use strong `APP_KEY` and `JWT_SECRET`
- [ ] Configure production Mercado Pago credentials
- [ ] Set up SSL certificates
- [ ] Configure email (SMTP)
- [ ] Set up cron jobs for scheduled tasks
- [ ] Enable MySQL binary logging for replication
- [ ] Set up automated backups
- [ ] Configure monitoring/alerting
- [ ] Run security audit

## 📚 Useful Queries

```sql
-- Event stats
CALL sp_evento_stats(1);

-- Create event from order
CALL sp_crear_evento_desde_orden(1, @evento_id);
SELECT @evento_id;

-- Clean expired tokens
CALL sp_limpiar_tokens_expirados();

-- Send RSVP reminders
CALL sp_enviar_recordatorios_rsvp();

-- View event stats
SELECT * FROM v_evento_stats WHERE id = 1;

-- View pending RSVPs
SELECT * FROM v_invitados_rsvp WHERE respuesta_rsvp = 'pendiente';
```

## 🆘 Troubleshooting

### Migration Fails
```bash
# Check status
php database/migrate.php status

# Check specific migration
cat database/migrations/20260130_000001_extended_tables.sql

# Manual rollback
php database/migrate.php rollback 1
```

### Seed Data Issues
```bash
# Re-run seed only
mysql -u root -p invitaciones_saas < database/02_seed_data.sql
```

### Permission Errors
```bash
# Fix uploads directory
chmod -R 755 public/uploads
chown -R www-data:www-data public/uploads
```

## 📚 Related Files

- `../README.md` - Main project documentation
- `../config/database.php` - Database connection
- `../config/mercadopago.php` - Mercado Pago config
- `../src/Model/*.php` - Eloquent-style models
- `../src/Service/*.php` - Business logic services

---

**Last Updated**: 2026-01-30  
**Version**: 2.1.0  
**Schema Version**: 2.1.0