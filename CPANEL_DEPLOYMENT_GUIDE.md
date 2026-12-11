# TaxKrit GST ERP — cPanel & Shared Web Hosting Deployment Guide

**Software**: TaxKrit GST ERP &bull; Version 2.0.0 Enterprise Production  
**Developer**: Mondique Solutions (OPC) Private Limited  
**Tagline**: *SIMPLIFY TAX. EMPOWER TOMORROW.*  
**Production Archive**: [TaxKrit-cPanel-Deployment.zip](file:///C:/Users/Sourabh%20K/.gemini/antigravity/brain/99343e6a-f43e-4580-a7bd-755214a8d5a4/TaxKrit-cPanel-Deployment.zip)

---

## 🔑 Master Authentication Credentials

### 1. Global SuperAdmin Master Portal (`/superadmin/login`)
* **Primary SuperAdmin Email**: `taxkritbilling@gmail.com`
* **Master Password**: `Adminsuper@123`
* **Secondary / Support SuperAdmin**: `care.mondique@gmail.com` / `Adminsuper@123`
* **Features**: Manage businesses & tenants, issue/renew licenses & subscription plans, configure global payment gateways (Razorpay, PhonePe, Paytm, Cashfree, BHIM UPI), setup system-wide SMTP email, and review tenant support tickets.

### 2. Business ERP Portal (`/login`)
* **Default Business Admin**: `customercaremsopl@gmail.com` (or create any new business from the SuperAdmin portal or self-service signup at `/signup`).
* **Password**: `Adminsuper@123` (or the password configured during business registration).

---

## 📦 What Is Inside `TaxKrit-cPanel-Deployment.zip`

The deployment zip is pre-bundled with all production vendor dependencies so **no SSH or composer commands are required**:

```
TaxKrit-cPanel-Deployment.zip
├── app/                        # Complete backend controllers, models, services & exports
├── bootstrap/                  # Framework boot & clean cache directory
├── config/                     # Application & payment gateway configurations
├── database/
│   ├── production_database.sql # Complete pre-seeded database dump (READY FOR 1-CLICK PHPMYADMIN IMPORT)
│   └── schema.sql              # Clean DDL schema with SuperAdmin seeds
├── public/                     # CSS, JS, logos, icons, fonts, invoices, bill scanner uploads
├── resources/                  # Blade views (Business dashboard, SuperAdmin, PDF & Excel export templates)
├── routes/                     # Web, API, and console routes
├── storage/                    # Pre-created app, framework cache, sessions, and log directories (writable)
├── vendor/                     # 100% pre-compiled composer dependencies (including Barryvdh DomPDF)
├── .htaccess                   # Root rewrite engine to serve directly from public_html
├── index.php                   # Root runner for shared hosting
├── cpanel-deploy.php           # 1-Click web installer & diagnostic dashboard
├── .env.cpanel.example         # Production environment template
└── CPANEL_DEPLOYMENT_GUIDE.md  # Step-by-step deployment handbook
```

---

## 🚀 5-Step cPanel Deployment Guide

### Step 1: Set PHP Version to 8.2 or 8.3
1. Log into your **cPanel** control panel.
2. In the search box, type **Select PHP Version** or **MultiPHP Manager**.
3. Select your domain or document root and switch PHP version to **PHP 8.2** or **PHP 8.3**.
4. In **PHP Extensions / Options**, verify the following extensions are enabled (most are enabled by default):
   * `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `gd`, `xml`, `openssl`, `bcmath`, `zip`.

---

### Step 2: Upload & Extract the Deployment Zip
1. In cPanel, click **File Manager**.
2. Navigate to your target website directory:
   * **For main domain**: navigate to `public_html/`.
   * **For subdomain / addon domain**: navigate to `public_html/taxkrit/` (or your subdomain folder).
3. Click **Upload** in the top toolbar and upload:
   `TaxKrit-cPanel-Deployment.zip` (78.15 MB).
4. Right-click `TaxKrit-cPanel-Deployment.zip` in File Manager and select **Extract**.
5. Once extracted, you will see the files directly in `public_html/` with `.htaccess` and `index.php` at the root.

---

### Step 3: Create MySQL Database & User
1. In cPanel, navigate to **MySQL® Database Wizard**.
2. **Step 1: Create Database**:
   * Example: `cpaneluser_taxkrit`
3. **Step 2: Create Database User**:
   * Example: `cpaneluser_dbuser`
   * Password: Create a strong password (e.g., `TaxKrit@2026Secure!`)
4. **Step 3: Add User to Database**:
   * Check the box: **ALL PRIVILEGES**.
   * Click **Make Changes**.

---

### Step 4: Import Database Dump in phpMyAdmin
1. In cPanel, open **phpMyAdmin**.
2. From the left sidebar, click on your newly created database (`cpaneluser_taxkrit`).
3. Click the **Import** tab on the top menu bar.
4. Click **Choose File** and upload:
   `database/production_database.sql`
5. Click **Import** at the bottom.
6. All 42 tables, subscription plans, default GST configurations, and the SuperAdmin account (`taxkritbilling@gmail.com`) will be loaded instantly!

---

### Step 5: Configure `.env`
1. In cPanel File Manager, ensure hidden files are visible:
   * Click **Settings** (top right gear icon) &rarr; check **"Show Hidden Files (dotfiles)"** &rarr; click **Save**.
2. Find the file `.env.cpanel.example`, right-click it, and select **Rename** &rarr; change name to `.env`.
   *(Or edit existing `.env`)*
3. Right-click `.env` and select **Edit**:
   ```ini
   APP_NAME="TaxKrit GST ERP"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cpaneluser_taxkrit
   DB_USERNAME=cpaneluser_dbuser
   DB_PASSWORD=TaxKrit@2026Secure!

   # Master SuperAdmin credentials
   SUPERADMIN_EMAIL=taxkritbilling@gmail.com
   SUPERADMIN_PASSWORD=Adminsuper@123

   # Outbound SMTP Mail (Use your cPanel Webmail or Google Workspace SMTP)
   MAIL_MAILER=smtp
   MAIL_HOST=mail.yourdomain.com
   MAIL_PORT=465
   MAIL_USERNAME=billing@yourdomain.com
   MAIL_PASSWORD=YourEmailPassword
   MAIL_ENCRYPTION=ssl
   MAIL_FROM_ADDRESS=billing@yourdomain.com
   MAIL_FROM_NAME="TaxKrit GST ERP"
   ```
4. Click **Save Changes**.

---

## 🩺 Diagnostic & Automatic Setup Web Tool

TaxKrit includes a built-in diagnostic and installer script. Open your web browser and visit:

```
https://yourdomain.com/cpanel-deploy.php?key=mondique2026
```

This automated web tool performs:
* PHP Version compatibility check
* PHP Extensions check (`pdo_mysql`, `curl`, `mbstring`, `gd`, `fileinfo`, `bcmath`)
* Directory write permissions check for `storage/` and `bootstrap/cache/`
* MySQL live connection verification
* Automatic execution of any missing migrations (`php artisan migrate --force`)
* Automatic storage symlink creation (`php artisan storage:link`)
* Automatic clearing and warming of configuration, view, and route caches

> [!NOTE]
> Once you verify that your website is running smoothly, you may delete `cpanel-deploy.php` from your File Manager for security.

---

## 🛠️ File Permissions on Shared Hosting

If your host requires manual permission adjustments:
* Directories: `755`
* Files: `644`
* Writable directories:
  * `storage/` and all subdirectories: `775` (or `755` if running suPHP / FastCGI)
  * `bootstrap/cache/`: `775`

---

## 🌐 Production URLs Quick Reference

| Portal / Module | URL Endpoint | Default Login User | Default Password |
|---|---|---|---|
| **Global SuperAdmin Master Portal** | `https://yourdomain.com/superadmin/login` | `taxkritbilling@gmail.com` | `Adminsuper@123` |
| **Business User ERP Portal** | `https://yourdomain.com/login` | Registered Business Email | Password set at signup |
| **Business Registration & Subscription Plan** | `https://yourdomain.com/signup` | Self-Service | — |
| **GST Return Center & PDF/Excel Exports** | `https://yourdomain.com/gst-center` | Business User | — |
| **Financial Accounting Statements & Exports** | `https://yourdomain.com/reports/accounting` | Business User | — |
| **Support Desk & Contact Updates** | `https://yourdomain.com/support` | Tenant Users | — |
| **Deployment Diagnostic Tool** | `https://yourdomain.com/cpanel-deploy.php?key=mondique2026` | — | — |

---

&copy; 2026 **TaxKrit GST ERP**. All Rights Reserved.  
*Developed & Maintained by Mondique Solutions (OPC) Private Limited.*
