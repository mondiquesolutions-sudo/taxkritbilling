# TaxKrit GST ERP — cPanel Web Hosting Production Deployment Guide

**Version**: 2.0.0 Enterprise Production  
**Branding**: Developed by **Mondique Solutions (OPC) Private Limited**  
**Tagline**: *SIMPLIFY TAX. EMPOWER TOMORROW.*

---

## 🚀 Quick 5-Step cPanel Deployment Process

### Step 1: Set PHP Version in cPanel
1. Log in to your **cPanel Dashboard**.
2. Search for **"Select PHP Version"** or **"MultiPHP Manager"**.
3. Set your domain to **PHP 8.2** or **PHP 8.3**.
4. In **PHP Extensions**, ensure the following are enabled:
   * `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `gd`, `xml`, `openssl`, `bcmath`, `zip`.

---

### Step 2: Upload & Extract Codebase in File Manager
1. In cPanel, open **File Manager**.
2. Navigate to your website's document root (typically `public_html` for main domain, or `public_html/taxkrit` for subdomain).
3. Click **Upload** and upload `TaxKrit-cPanel-Deployment.zip`.
4. Right-click the uploaded zip file and select **Extract**.
5. Ensure the extracted files are directly inside your document root:
   ```
   public_html/
   ├── app/
   ├── bootstrap/
   ├── config/
   ├── database/
   │   └── schema.sql        <-- Ready for 1-click phpMyAdmin import
   ├── public/
   ├── resources/
   ├── routes/
   ├── storage/
   ├── vendor/
   ├── .htaccess             <-- Pre-configured root redirect to /public
   ├── index.php             <-- cPanel root runner
   ├── cpanel-deploy.php     <-- 1-click installer & diagnostic tool
   └── .env                  <-- Your production credentials
   ```

---

### Step 3: Create MySQL Database in cPanel
1. In cPanel, click **"MySQL® Database Wizard"**.
2. **Step 1: Create Database** — Enter database name (e.g., `taxkrit_db`). Note full name: `username_taxkrit_db`.
3. **Step 2: Create Database User** — Enter username (e.g., `taxkrit_user`) and a strong password. Note full username: `username_taxkrit_user`.
4. **Step 3: Add User to Database** — Check **"ALL PRIVILEGES"** and click **Make Changes**.

---

### Step 4: Import Database Schema
Choose **Option A** or **Option B**:

* **Option A (Via phpMyAdmin - Recommended)**:
  1. In cPanel, open **phpMyAdmin**.
  2. Select your newly created database in the left sidebar.
  3. Click the **Import** tab at the top.
  4. Click **Choose File**, select `database/schema.sql`, and click **Import**.
  5. All tables, seeders, and SuperAdmin login are immediately created!

* **Option B (Automated via Web Installer)**:
  1. Once `.env` is configured (Step 5), visit:
     `https://yourdomain.com/cpanel-deploy.php?key=mondique2026`
  2. The script runs migrations and creates symlinks automatically.

---

### Step 5: Configure `.env` File
1. In cPanel File Manager, ensure hidden files are visible (Click **Settings** at top-right -> check **"Show Hidden Files (dotfiles)"**).
2. Copy `.env.cpanel.example` to `.env` (or edit existing `.env`):
   ```ini
   APP_NAME="TaxKrit GST ERP"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=username_taxkrit_db
   DB_USERNAME=username_taxkrit_user
   DB_PASSWORD=YourDatabasePasswordHere
   ```
3. Save changes.

---

## 🔑 Default Credentials

### Global SuperAdmin Portal (`/superadmin/login`):
* **Email**: `care.mondique@gmail.com`
* **Password**: `Adminsuper@123`
* **Capabilities**: Issue and manage licenses, configure global SMTP mail and default payment gateways.

### Business ERP Portal (`/login`):
* Create your first business from the SuperAdmin dashboard, or use your registered business staff accounts.

---

## 🛠️ Verification & Support

* **Run Diagnostics**: Visit `https://yourdomain.com/cpanel-deploy.php?key=mondique2026` to verify PHP version, database connectivity, and permissions.
* **Security Reminder**: After verifying your deployment, delete or rename `cpanel-deploy.php` from your File Manager.
* **Technical Support**: Contact `care@mondique.in` or visit [https://mondique.in](https://mondique.in).
