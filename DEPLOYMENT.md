# AgriHub Deployment Guide

## Architecture

```
Frontend (React/Vite)  →  Netlify (free)
Backend (PHP + MySQL)  →  InfinityFree or 000webhost (free)
```

---

## Step 1 — Backend: Free PHP Hosting

### Option A: InfinityFree (works for demos/academic projects)
**What works:** PHP, MySQL, phpMyAdmin, file upload, 5GB storage, unlimited bandwidth.  
**Limitations:** No remote MySQL access (manage DB via phpMyAdmin only), no PHP version picker (you get PHP 8.1 as of 2024 — compatible with this project), hits are throttled on very high traffic.

1. Sign up at https://www.infinityfree.com
2. Create a new hosting account (subdomain like `yourusername.infinityfreeapp.com`)
3. Log in to **VistaPanel** → **MySQL Databases**
   - Create a database (note the full name, e.g. `epiz_12345_agrihub`)
   - Create a MySQL user with a strong password
   - Assign the user to the database with **All Privileges**
4. In VistaPanel → **phpMyAdmin** → select your database → **Import**
   - Upload `server/agrihub/agrihub_database.sql`
   - Click Go

### Option B: 000webhost (slightly easier panel)
1. Sign up at https://www.000webhost.com
2. Create a site → go to **Manage** → **Database** → create a MySQL database
3. Use **phpMyAdmin** to import the SQL file

---

## Step 2 — Update Backend Credentials

Edit `server/agrihub/config/database.php`:

```php
define('DB_HOST', 'sql123.infinityfree.com'); // from cPanel
define('DB_USER', 'epiz_12345_agrihub');       // your MySQL username
define('DB_PASS', 'your_strong_password');      // your MySQL password
define('DB_NAME', 'epiz_12345_agrihub');        // your database name
```

> InfinityFree shows these credentials in cPanel → MySQL Databases.

---

## Step 3 — Upload Backend Files

In cPanel → **File Manager** → navigate to `htdocs/` (the public web root):

1. Create a folder called `agrihub` inside `htdocs/`
2. Upload the **entire contents** of `server/agrihub/` into `htdocs/agrihub/`

Your backend URL will be:
```
https://yourusername.infinityfreeapp.com/agrihub
```

Test it by visiting:
```
https://yourusername.infinityfreeapp.com/agrihub/auth/login.php
```
You should get a JSON response (405 Method Not Allowed is correct — it's a POST-only endpoint).

---

## Step 4 — Update CORS

Edit `server/agrihub/cors.php` — replace the placeholder with your real Netlify URL:

```php
$allowed_origins = [
    'http://localhost:5173',
    'https://your-app-name.netlify.app', // ← your actual Netlify URL
];
```

Re-upload `cors.php` after editing.

---

## Step 5 — Frontend: Deploy to Netlify

### Option A: Netlify CLI (simplest)

```bash
npm install -g netlify-cli
netlify login
netlify deploy --prod
```

### Option B: Netlify Web UI (drag & drop)

1. Go to https://app.netlify.com and sign up (free)
2. Click **Add new site** → **Deploy manually**
3. Drag the `dist/` folder into the deploy area
4. Copy your site URL (e.g. `https://amazing-app-123.netlify.app`)

### Option C: GitHub Auto-deploy (best for ongoing updates)

1. Push this repo to GitHub
2. In Netlify → **Add new site** → **Import from Git**
3. Select your repo
4. Set:
   - **Build command:** `npm run build`
   - **Publish directory:** `dist`
5. Go to **Site settings** → **Environment variables** → Add:
   ```
   VITE_API_URL = https://yourusername.infinityfreeapp.com/agrihub
   ```
6. Trigger a deploy

> The `netlify.toml` file already handles SPA routing (all paths redirect to `index.html`).

---

## Step 6 — Set Frontend API URL

Before building for production, set the backend URL.

**If using Netlify environment variables** (Option C above): just set `VITE_API_URL` in the Netlify UI — no file changes needed.

**If building locally** then drag-and-drop: edit `.env.production`:

```env
VITE_API_URL=https://yourusername.infinityfreeapp.com/agrihub
```

Then rebuild:
```bash
npm run build
```

---

## Step 7 — Test the Deployment

1. Open your Netlify URL
2. You should see the AgriHub login page
3. Log in with the default admin:
   - **Email:** `admin@agrihub.ug`
   - **Password:** `admin123`
4. Change the admin password immediately after first login!

---

## Default Credentials

| Role    | Email                  | Password   |
|---------|------------------------|------------|
| Admin   | admin@agrihub.ug       | admin123   |

---

## File Structure After Deployment

```
Netlify (frontend):
  dist/index.html         → serves the React app
  dist/assets/            → JS/CSS bundles

Free PHP Host (htdocs/agrihub/):
  auth/
    login.php
    register.php
    me.php
  config/
    database.php          ← UPDATE with your DB credentials
    jwt.php
  cors.php                ← UPDATE with your Netlify URL
  dashboard/stats.php
  produce/ (index, create, verify)
  prices/  (index, create, delete)
  transactions/ (index, create)
  users/   (index, create, update_role, delete)
  profile/ (stats, update, change_password)
  notifications/ (index, mark_read)
  agrihub_database.sql    ← import once into your MySQL database
```

---

## Troubleshooting

| Problem | Likely Cause | Fix |
|---------|-------------|-----|
| Login fails with CORS error | `cors.php` has wrong origin | Update `$allowed_origins` with exact Netlify URL |
| "Database connection failed" | Wrong DB credentials | Update `config/database.php` |
| Page refreshes give 404 | Netlify SPA routing not set | Ensure `netlify.toml` is in repo root |
| Blank page after deploy | Wrong `VITE_API_URL` | Check env variable in Netlify dashboard |
| 401 on all API calls | JWT secret mismatch | Ensure `config/jwt.php` secret is same across all files |

---

## Free Hosting Limitations

| Platform | Storage | Bandwidth | PHP | MySQL |
|----------|---------|-----------|-----|-------|
| InfinityFree | 5 GB | Unlimited | ✅ | ✅ (400MB) |
| 000webhost | 300 MB | 3 GB/mo | ✅ | ✅ (1 DB) |
| Netlify | 100 GB/mo | 100 GB/mo | ❌ (frontend only) | ❌ |

InfinityFree may add a small delay on first request (cold start). This is normal on free tier.
