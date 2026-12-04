# Invita - Digital Invitation SaaS

Plataforma de invitaciones digitales para eventos (bodas, XV años, bautizos, cumpleaños, corporativos) en México.

## 🚀 Características Principales

- **Plantillas personalizables** - Bodas, XV años, bautizos, cumpleaños, eventos corporativos
- **Editor visual** - Colores, fuentes, textos, imágenes
- **RSVP integrado** - Confirmaciones en tiempo real con token único
- **Álbum de fotos** - Subida, moderación, descarga ZIP
- **Pagos con Mercado Pago** - Checkout Pro, webhooks, MXN
- **Multi-tenant** - Admin plataforma + clientes independientes

## 🛠 Stack Tecnológico

| Capa | Tecnología |
|------|------------|
| **Frontend** | HTML5 + Tailwind CSS (CDN) + Vanilla JS (ES6 modules) |
| **Backend** | PHP 8.2+ (puro, sin framework), PDO + prepared statements |
| **Database** | MySQL 8.0 (utf8mb4) |
| **Pagos** | Mercado Pago SDK PHP (`mercadopago/dx-php`), Checkout Pro |
| **Archivos** | Local `/uploads/eventos/{evento_id}/` con GD (redimensionar, WebP) |
| **Auth** | `password_hash`/`password_verify`, sesiones PHP, roles (admin/cliente) |

## 📁 Estructura del Proyecto

```
invita/
├── public/                 # Document root
│   ├── index.php          # Frontpage / Tienda
│   ├── invitacion.php     # Vista pública invitado (slug + token)
│   ├── subir_foto.php     # Upload fotos al álbum
│   ├── rsvp_responder.php # Procesar RSVP
│   ├── rsvp_buscar.php    # Buscar invitado por nombre
│   ├── pago/              # Pago éxito/fallo/pendiente
│   ├── webhook/           # Webhook Mercado Pago
│   ├── assets/            # CSS, JS, imágenes estáticas
│   └── uploads/           # Uploads de usuarios
├── src/
│   ├── Model/             # Modelos (Usuario, Plantilla, Orden, Evento, Invitado, FotoEvento)
│   ├── Service/           # Servicios (MercadoPago, Token, Image, Zip)
│   └── View/              # Helpers de vista
├── config/
│   ├── database.php       # Conexión PDO
│   └── mercadopago.php    # Config MP
├── database/
│   └── schema.sql         # Esquema completo (tablas, vistas, triggers, SPs)
├── vendor/                # Composer dependencies
├── composer.json
├── .env.example
└── README.md
```

## ⚙️ Instalación

### 1. Requisitos
- PHP 8.2+
- MySQL 8.0+
- Composer
- Extensiones: `pdo_mysql`, `gd`, `zip`, `curl`, `mbstring`, `json`

### 2. Clonar y configurar
```bash
cd invita
composer install
cp .env.example .env
# Editar .env con tus credenciales
```

### 3. Base de datos
```bash
mysql -u root -p < database/schema.sql
```

### 4. Servidor de desarrollo
```bash
php -S localhost:8000 -t public
```

### 5. Configurar Mercado Pago
1. Crear cuenta en [Mercado Pago Developers](https://www.mercadopago.com.mx/developers)
2. Obtener credenciales (Access Token, Public Key)
3. Configurar webhook: `https://tudominio.com/webhook/mercadopago`
4. Actualizar `.env` con credenciales

## 🗄️ Esquema de Base de Datos

### Tablas Principales
| Tabla | Descripción |
|-------|-------------|
| `usuarios` | Admin y clientes (rol: admin/cliente) |
| `plantillas` | Templates de invitaciones (categoría, precio, config JSON) |
| `ordenes` | Compras via Mercado Pago (preference_id, estatus) |
| `eventos` | Eventos creados por clientes (slug, token único, config personalizada) |
| `invitados` | Lista de invitados por evento (token RSVP, respuesta) |
| `fotos_evento` | Álbum de fotos (moderación, aprobada, WebP) |
| `actividades` | Log CRM (creación, RSVP, fotos, emails) |
| `configuracion` | Settings de plataforma |

### Vistas Útiles
- `v_eventos_completos` - Eventos con usuario y plantilla
- `v_invitados_rsvp` - Invitados con estado RSVP
- `v_evento_stats` - Stats por evento (invitados, fotos, RSVP)

## 🔐 Autenticación y Roles

| Rol | Permisos |
|-----|----------|
| **admin** | Gestión completa: plantillas, órdenes, usuarios, stats globales |
| **cliente** | Sus eventos, plantillas, invitados, fotos, RSVP, álbum |

## 💳 Flujo de Pago (Mercado Pago)

1. Cliente elige plantilla → `crear_preferencia.php`
2. Redirige a Checkout Pro → Usuario paga
3. Webhook `webhook/mercadopago.php` recibe notificación
4. Si `approved` → Crea `evento` + `actividad` + actualiza `orden`
5. Redirige a `/pago/exito` → Cliente ve su panel

## 📱 Flujo Invitado (RSVP)

1. Cliente comparte enlace: `https://tudominio.com/invitacion/{slug}/{token}`
2. Invitado ve invitación completa (detalles, mapa, cuenta regresiva, álbum)
3. Busca su nombre o usa enlace personalizado con `?rsvp={token_rsvp}`
4. Confirma/Rechaza → Guarda respuesta + `actividad` + notifica cliente

## 📸 Álbum de Fotos

- Subida: `subir_foto.php` (GD → redimensionar 1920px max → WebP 85% quality)
- Moderación: Admin/Cliente aprueba/rechaza
- Descarga: `ZipService` crea ZIP stream para descarga

## 🌐 URLs y Rutas

| Ruta | Descripción |
|------|-------------|
| `/` | Frontpage / Tienda |
| `/invitacion/{slug}/{token}` | Vista pública invitado |
| `/subir_foto.php?e={slug}&t={token}` | Upload fotos |
| `/rsvp_responder.php` | POST RSVP |
| `/rsvp_buscar.php` | Buscar invitado |
| `/pago/exito\|fallo\|pendiente` | Resultados pago |
| `/webhook/mercadopago` | Webhook MP |
| `/cliente/panel.php` | Panel cliente |
| `/admin/` | Panel admin |

## 🔧 Configuración (.env)

```env
# Database
DB_HOST=localhost
DB_NAME=invitaciones_saas
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4

# Mercado Pago
MP_ACCESS_TOKEN=APP_USR-xxx
MP_PUBLIC_KEY=APP_USR-xxx
MP_WEBHOOK_SECRET=whsec_xxx

# App
APP_URL=https://tudominio.com
APP_ENV=production
SESSION_LIFETIME=7200

# Uploads
UPLOAD_MAX_SIZE=10485760
UPLOAD_PATH=public/uploads
```

## 🚀 Despliegue en Producción

### 1. Servidor Web (Nginx/Apache)
```nginx
# Nginx example
server {
    listen 80;
    server_name tudominio.com;
    root /var/www/invita/public;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
}
```

### 2. PHP-FPM
```ini
; php.ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 60
memory_limit = 256M
```

### 3. SSL (Let's Encrypt)
```bash
certbot --nginx -d tudominio.com
```

### 4. Cron Jobs
```bash
# Limpiar uploads temporales cada hora
0 * * * * find /var/www/invita/public/uploads -type f -mmin +60 -delete

# Recordatorios RSVP diario 10:00
0 10 * * * /usr/bin/php /var/www/invita/scripts/rsvp_recordatorios.php
```

## 🧪 Testing

```bash
# Tests unitarios
./vendor/bin/phpunit

# Code style
./vendor/bin/phpcs --standard=PSR12 src/
```

## 📊 Monitoreo y Logs

- **Logs PHP**: `/var/log/php_errors.log`
- **Access/Error**: Nginx/Apache logs
- **Mercado Pago**: Dashboard MP > Notificaciones
- **Actividades**: Tabla `actividades` para auditoría CRM

## 🔒 Seguridad

- ✅ Prepared statements (PDO) - No SQL injection
- ✅ `password_hash`/`verify` - Hash seguro
- ✅ CSRF tokens en formularios
- ✅ Validación MIME real (finfo) + GD re-encode
- ✅ Webhook signature verification (HMAC SHA256)
- ✅ Tokens únicos criptográficos (random_bytes)
- ✅ Headers de seguridad (CSP, HSTS, X-Frame-Options)
- ✅ Sanitización HTML output (`htmlspecialchars`)

## 📈 Roadmap

- [ ] Panel admin completo (CRUD plantillas, usuarios, stats)
- [ ] Panel cliente (mis eventos, editar, preview, invitados CSV)
- [ ] Email transaccional (SendGrid/SES) - confirmaciones, recordatorios
- [ ] WhatsApp Business API - notificaciones RSVP
- [ ] Dominios personalizados (CNAME)
- [ ] App móvil (PWA)
- [ ] Multi-idioma (ES/EN)
- [ ] API pública para integraciones

## 🤝 Contribuir

1. Fork del repo
2. Crear branch (`git checkout -b feature/nueva-funcionalidad`)
3. Commit (`git commit -am 'Add nueva funcionalidad'`)
4. Push (`git push origin feature/nueva-funcionalidad`)
5. Pull Request

## 📄 Licencia

MIT License - Ver [LICENSE](LICENSE) para detalles.

## 👥 Autores

- **Miguel Vazquez** - Desarrollador principal

---

**Invita** - Haciendo que cada evento sea inolvidable 💍🎉