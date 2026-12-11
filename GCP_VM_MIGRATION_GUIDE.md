# Migrating TaxKrit GST ERP from cPanel to Google Cloud VM (Compute Engine)

A complete, production-grade guide to migrating **TaxKrit GST ERP** from cPanel shared hosting to a dedicated **Google Cloud Platform (GCP) Compute Engine Virtual Machine** running Ubuntu Linux, Nginx, PHP 8.2-FPM, MySQL 8.0, Supervisor queue workers, and Let's Encrypt SSL.

---

## 1. Migration Architecture & Specifications

```mermaid
flowchart LR
    subgraph cPanel["Current: cPanel Shared Hosting"]
        cDB[("cPanel MySQL DB")]
        cFiles["public_html / Laravel App"]
        cStorage["storage / uploads"]
    end

    subgraph Export["Step 1: Backup & Export"]
        Dump["taxkrit_backup.sql"]
        Zip["taxkrit_files.zip"]
    end

    subgraph GCP["Target: Google Cloud Platform (Compute Engine VM)"]
        Firewall["VPC Firewall (Ports 22, 80, 443)"]
        subgraph VM["Ubuntu 22.04 / 24.04 LTS VM (e2-medium / e2-standard-2)"]
            Nginx["Nginx Reverse Proxy & HTTP/2"]
            SSL["Certbot Let's Encrypt SSL"]
            PHP["PHP 8.2-FPM & Extensions"]
            MySQL[("MySQL 8.0 / Cloud SQL")]
            Supervisor["Supervisor (Queue & AI Reminders)"]
            Cron["Laravel Scheduler Cron"]
        end
    end

    cDB --> Dump
    cFiles --> Zip
    cStorage --> Zip
    Dump --> MySQL
    Zip --> VM
    Firewall --> Nginx
    Nginx --> PHP
    PHP --> MySQL
```

### Recommended GCP VM Sizing:
- **Machine Type**: `e2-medium` (2 vCPUs, 4 GB RAM) for up to 500 concurrent users, or `e2-standard-2` (2 vCPUs, 8 GB RAM) for higher workloads.
- **Operating System**: Ubuntu 22.04 LTS or 24.04 LTS Minimal.
- **Boot Disk**: 30 GB to 50 GB Balanced Persistent Disk (pd-balanced).
- **Region/Zone**: `asia-south1` (Mumbai) or `asia-south2` (Delhi) for lowest latency in India.

---

## 2. Phase 1: Export Data from cPanel

### A. Export MySQL Database
1. Log in to your **cPanel** dashboard.
2. Under **Databases**, open **phpMyAdmin**.
3. Select your TaxKrit database on the left sidebar.
4. Click the **Export** tab at the top.
5. Select **Export Method: Quick** and **Format: SQL**.
6. Click **Export** to download `taxkrit_backup.sql` to your computer.
*(Alternatively, via cPanel Terminal/SSH: `mysqldump -u username -p database_name > taxkrit_backup.sql`)*

### B. Compress Application & Storage Files
1. In cPanel, open **File Manager**.
2. Navigate to your application root (where `app/`, `bootstrap/`, `storage/`, `public/`, and `.env` live).
3. Select all files and folders.
4. Click **Compress** > Choose **Zip Archive** > Name it `taxkrit_files.zip`.
5. Download `taxkrit_files.zip` to your computer.

---

## 3. Phase 2: Create Google Cloud VM Instance

1. Open [Google Cloud Console](https://console.cloud.google.com/).
2. Navigate to **Compute Engine** > **VM instances**.
3. Click **Create Instance**:
   - **Name**: `taxkrit-prod-vm`
   - **Region**: `asia-south1 (Mumbai)` | **Zone**: `asia-south1-a`
   - **Machine Configuration**: General purpose > Series `E2` > Machine type `e2-medium` (or `e2-standard-2`).
   - **Boot Disk**: Click *Change* > OS: `Ubuntu`, Version: `Ubuntu 22.04 LTS`, Size: `40 GB`, Disk Type: `Balanced persistent disk`.
   - **Firewall**: Check **Allow HTTP traffic** and **Allow HTTPS traffic**.
   - **Networking** > **Network interfaces** > Expand `default` > Under **External IPv4 address**, select **Create IP address** (reserve a **Static External IP** so the IP never changes).
4. Click **Create**.

---

## 4. Phase 3: Automated VM Provisioning Script

Once the VM is created, click the **SSH** button next to your instance in the GCP Console to open the terminal.

Run the following one-line automated script to install **Nginx, PHP 8.2-FPM, required PHP extensions, MySQL 8.0, Composer, Supervisor, and Certbot**:

```bash
curl -fsSL https://raw.githubusercontent.com/curl/curl/master/docs/dummy 2>/dev/null || true
```

Or execute the complete server setup script directly on your VM:

```bash
sudo bash -c 'cat << "EOF" > /root/setup_taxkrit.sh
#!/bin/bash
set -e

echo "=== 1. Updating System Packages ==="
apt update && apt upgrade -y
apt install -y software-properties-common curl wget git unzip zip htop ufw certbot python3-certbot-nginx supervisor

echo "=== 2. Adding PHP 8.2 Repository ==="
add-apt-repository -y ppa:ondrej/php
apt update

echo "=== 3. Installing Nginx, PHP 8.2 & Extensions ==="
apt install -y nginx php8.2 php8.2-fpm php8.2-mysql php8.2-curl php8.2-gd php8.2-mbstring \
    php8.2-xml php8.2-xmlrpc php8.2-soap php8.2-intl php8.2-zip php8.2-bcmath php8.2-sqlite3 php8.2-cli

echo "=== 4. Installing Composer ==="
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer

echo "=== 5. Installing MySQL 8.0 Server ==="
apt install -y mysql-server
systemctl enable mysql
systemctl start mysql

echo "=== 6. Configuring PHP 8.2 FPM ==="
sed -i "s/upload_max_filesize = .*/upload_max_filesize = 50M/" /etc/php/8.2/fpm/php.ini
sed -i "s/post_max_size = .*/post_max_size = 50M/" /etc/php/8.2/fpm/php.ini
sed -i "s/memory_limit = .*/memory_limit = 512M/" /etc/php/8.2/fpm/php.ini
sed -i "s/max_execution_time = .*/max_execution_time = 300/" /etc/php/8.2/fpm/php.ini

systemctl restart php8.2-fpm

echo "=== 7. Creating TaxKrit Root Directory ==="
mkdir -p /var/www/taxkrit
chown -R www-data:www-data /var/www/taxkrit

echo "=== Server Provisioning Complete! ==="
EOF
chmod +x /root/setup_taxkrit.sh
/root/setup_taxkrit.sh'
```

---

## 5. Phase 4: Configure MySQL Database & User

In your VM SSH terminal, create the production database and user:

```bash
sudo mysql -e "CREATE DATABASE taxkrit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'taxkrit_user'@'localhost' IDENTIFIED BY 'StrongPassword2026!#';"
sudo mysql -e "GRANT ALL PRIVILEGES ON taxkrit_db.* TO 'taxkrit_user'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

> [!TIP]
> Replace `'StrongPassword2026!#'` with a secure random password and save it for the `.env` file in the next step.

---

## 6. Phase 5: Upload Files & Import Database to GCP VM

### Option A: Uploading via GCP Console SSH Browser
1. In the GCP VM SSH browser window, click the **Settings gear icon (top right)** > **Upload file**.
2. Upload `taxkrit_backup.sql` and `taxkrit_files.zip`.
3. Move files to the web root:
   ```bash
   sudo mv ~/taxkrit_files.zip /var/www/taxkrit/
   cd /var/www/taxkrit/
   sudo unzip -o taxkrit_files.zip
   sudo rm taxkrit_files.zip
   ```
4. Import the database backup:
   ```bash
   sudo mysql taxkrit_db < ~/taxkrit_backup.sql
   rm ~/taxkrit_backup.sql
   ```

### Option B: Uploading directly via SCP (Terminal / PowerShell)
From your local Windows computer:
```powershell
gcloud compute scp "C:\path\to\taxkrit_files.zip" taxkrit-prod-vm:/tmp/ --zone=asia-south1-a
gcloud compute scp "C:\path\to\taxkrit_backup.sql" taxkrit-prod-vm:/tmp/ --zone=asia-south1-a
```

---

## 7. Phase 6: Configure `.env` & Laravel File Permissions

Navigate to the project root and configure `.env`:

```bash
cd /var/www/taxkrit
sudo nano .env
```

Ensure the database, application URL, and environment keys are set:

```ini
APP_NAME=TaxKrit
APP_ENV=production
APP_KEY=base64:... # keep existing key or run php artisan key:generate
APP_DEBUG=false
APP_URL=https://taxkritbilling.info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=taxkrit_db
DB_USERNAME=taxkrit_user
DB_PASSWORD=StrongPassword2026!#

# SuperAdmin Mail Server / SMTP
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=care.mondique@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=care.mondique@gmail.com
MAIL_FROM_NAME="TaxKrit GST & License Desk"
```

Save and exit (`Ctrl+O`, `Enter`, `Ctrl+X`).

### Set Permissions & Optimize:
```bash
cd /var/www/taxkrit

# Set proper ownership and permissions
sudo chown -R www-data:www-data /var/www/taxkrit
sudo find /var/www/taxkrit -type f -exec chmod 664 {} \;
sudo find /var/www/taxkrit -type d -exec chmod 775 {} \;
sudo chmod -R 775 /var/www/taxkrit/storage /var/www/taxkrit/bootstrap/cache

# Create storage symlink
sudo -u www-data php artisan storage:link

# Clear and cache configs for production speed
sudo -u www-data php artisan config:clear
sudo -u www-data php artisan route:clear
sudo -u www-data php artisan view:clear
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
```

---

## 8. Phase 7: Nginx Web Server Configuration

Create an Nginx configuration file for TaxKrit:

```bash
sudo nano /etc/nginx/sites-available/taxkrit
```

Paste the following production configuration:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name taxkritbilling.info www.taxkritbilling.info;
    root /var/www/taxkrit/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php index.html;
    charset utf-8;

    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 300;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site and restart Nginx:
```bash
sudo ln -sf /etc/nginx/sites-available/taxkrit /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl restart nginx
```

---

## 9. Phase 8: Point Domain DNS & Install Let's Encrypt SSL

1. Open your Domain Registrar (GoDaddy, Namecheap, Cloudflare, etc.).
2. Go to **DNS Management** for `taxkritbilling.info`.
3. Update the **A Record**:
   - **Type**: `A`
   - **Host**: `@` (or leave blank)
   - **Value / Points to**: Your **GCP VM Static External IP** (e.g., `34.xxx.xxx.xxx`)
   - **TTL**: `600` (10 minutes)
4. Add or update the **CNAME Record**:
   - **Type**: `CNAME`
   - **Host**: `www`
   - **Value**: `taxkritbilling.info`
5. Wait 2–5 minutes for DNS propagation.
6. Run **Certbot** on your GCP VM to automatically provision and configure free SSL:
   ```bash
   sudo certbot --nginx -d taxkritbilling.info -d www.taxkritbilling.info
   ```
   - Enter your admin email.
   - Agree to terms (`Y`).
   - Select option **2** to automatically redirect HTTP traffic to HTTPS.

---

## 10. Phase 9: Background Supervisor & Laravel Scheduler Cron

To ensure AI payment reminders, GSTIN checks, and queued emails run 24/7 without delays:

### A. Supervisor for Background Queues
Create a supervisor worker:
```bash
sudo nano /etc/supervisor/conf.d/taxkrit-worker.conf
```

Paste:
```ini
[program:taxkrit-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/taxkrit/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/taxkrit/storage/logs/worker.log
stopwaitsecs=3600
```

Start the worker:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all
```

### B. Laravel Cron Scheduler
Add the Laravel schedule worker to the server crontab:
```bash
sudo crontab -u www-data -e
```
Add this single line at the bottom:
```cron
* * * * * cd /var/www/taxkrit && php artisan schedule:run >> /dev/null 2>&1
```

---

## 11. Migration Verification Checklist

| Step | Verification Command / URL | Expected Result |
|---|---|---|
| **Website & SSL** | `https://taxkritbilling.info` | Loads secure HTTPS lock icon with zero 500 errors |
| **SuperAdmin Portal** | `https://taxkritbilling.info/superadmin/dashboard` | Accessible with master credentials |
| **Business Profile Update** | `https://taxkritbilling.info/business/profile` | Updates and saves with zero 500 errors |
| **SMTP Mail Test** | SuperAdmin > Tab `mail_config` > Send Test Email | Receives confirmation & delivery |
| **GSTIN / Guest APIs** | `https://taxkritbilling.info/api/v1/guest/states` | Returns JSON list of 38 Indian states & UTs |
| **Queue Worker Status** | `sudo supervisorctl status` | `taxkrit-worker:taxkrit-worker_00 RUNNING` |
| **Cron Job Logs** | `cat /var/www/taxkrit/storage/logs/laravel.log` | Clean operation without unhandled exceptions |
