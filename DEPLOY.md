# 🚀 Invita - Railway Deploy Guide

## Prerequisites
- [ ] GitHub account
- [ ] Railway account (https://railway.app)
- [ ] Mercado Pago **Production** credentials (not sandbox!)

---

## 1. Push to GitHub
```bash
cd C:\Users\migue\invita

# Initialize git (if not done)
git init
git add .
git commit -m "Invita SaaS - Ready for Railway deploy"

# Create repo on GitHub, then:
git remote add origin https://github.com/TU_USUARIO/invita.git
git branch -M main
git push -u origin main
```

---

## 2. Create Railway Project
1. Go to https://railway.app → **New Project**
2. **Deploy from GitHub repo** → Select `invita`
3. Wait for initial deploy (will fail - need MySQL + env vars)

---

## 3. Add MySQL Database
1. In Railway project → **New Service** → **Database** → **MySQL**
2. Wait for provisioning (1-2 min)
3. Copy the generated variables (Railway auto-injects):
   - `MYSQL_HOST` → `mysql.railway.internal`
   - `MYSQL_PORT` → `3306`
   - `MYSQL_USER` → `root`
   - `MYSQL_PASSWORD` → (auto-generated)
   - `MYSQL_DATABASE` → `railway`

---

## 4. Configure Environment Variables
In your **Web Service** (not MySQL), go to **Variables** tab and add:

| Variable | Value | Source |
|----------|-------|--------|
| `DB_HOST` | `mysql.railway.internal` | Railway MySQL |
| `DB_PORT` | `3306` | Railway MySQL |
| `DB_NAME` | `railway` | Railway MySQL |
| `DB_USER` | `root` | Railway MySQL |
| `DB_PASS` | `${MYSQL_PASSWORD}` | Railway MySQL (reference) |
| `MP_ACCESS_TOKEN` | `APP_USR-xxx` | **MercadoPago Production** |
| `MP_PUBLIC_KEY` | `APP_USR-xxx` | **MercadoPago Production** |
| `MP_WEBHOOK_SECRET` | `whsec_xxx` | **MercadoPago Production** |
| `APP_URL` | `https://invita-production.up.railway.app` | Your Railway domain |
| `SESSION_LIFETIME` | `7200` | Default |

> **Important**: Use `${MYSQL_PASSWORD}` syntax to reference the MySQL service variable.

---

## 5. Get MercadoPago Production Credentials
1. Go to https://www.mercadopago.com.mx/developers/panel
2. Select your app → **Credenciales de producción** (NOT prueba)
3. Copy:
   - **Access Token** → `MP_ACCESS_TOKEN`
   - **Public Key** → `MP_PUBLIC_KEY`
4. Go to **Webhooks** → Create webhook:
   - URL: `https://invita-production.up.railway.app/public/webhook/mercadopago.php`
   - Events: `payment` (all)
   - Copy **Secret** → `MP_WEBHOOK_SECRET`

---

## 6. Redeploy
1. In Railway → **Deployments** → **Redeploy**
2. Wait for build + deploy (2-3 min)
3. Check logs for any errors

---

## 7. Run Database Migration
Once deployed, run the schema:
```bash
# Option A: Railway CLI
railway run mysql -h mysql.railway.internal -u root -p railway < database/schema.sql

# Option B: Use a MySQL client (TablePlus, DBeaver, MySQL Workbench)
# Connect to Railway MySQL and run database/schema.sql
```

---

## 8. Test Production Flow
1. Visit `https://invita-production.up.railway.app`
2. Register new account
3. Buy a plantilla (use real card or MP test card)
4. Check webhook fires in Railway logs
5. Verify evento created in client panel

---

## 9. Custom Domain (Optional)
1. Railway → Settings → **Domains** → **Custom Domain**
2. Add `invitaciones.tudominio.com`
3. Configure DNS CNAME → `invita-production.up.railway.app`
4. Update `APP_URL` in Railway variables
5. Update MercadoPago webhook URL

---

## 🔧 Troubleshooting

| Issue | Fix |
|-------|-----|
| `require(index.php)` error | Check `railway.json` has correct `startCommand` |
| DB connection failed | Verify `${MYSQL_PASSWORD}` reference syntax |
| MP webhook 404 | Check `/public/webhook/mercadopago.php` exists |
| Images 404 | Ensure `public/uploads/` is writable |
| Session lost | Check `SESSION_LIFETIME` and HTTPS |

---

## 📞 Support
- Railway Docs: https://docs.railway.app
- MercadoPago Webhooks: https://www.mercadopago.com.mx/developers/es/guides/webhooks
- Logs: Railway → Deployments → View Logs