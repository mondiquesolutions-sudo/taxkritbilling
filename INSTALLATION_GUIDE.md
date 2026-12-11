# Complete Installation, Deployment & Usage Guide
## TaxKrit GST, Invoicing, Accounting, Inventory & License-Based ERP
**(Laravel + MySQL Web Application + SuperAdmin Control Center + 2 Flutter Android Applications)**
*Tagline: Simplify Tax. Empower Tomorrow.*

---

## 1. System Requirements

### For the Web Application & API Server
- **PHP**: `8.2` or higher (with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `gd`, `fileinfo`, `xml` extensions enabled)
- **Database**: **MySQL `8.0+`** or **MariaDB `10.6+`**
- **Composer**: `2.x`
- **Local Stack (Windows/Mac/Linux)**: XAMPP, Laragon, WAMP, Herd, or Docker / Linux LEMP Stack (Nginx/Apache)

### For the 2 Android Applications
- **Flutter SDK**: `3.19+` (Dart `3.2+`)
- **Android Studio / Android SDK**: API Level 34 (Android 14) + Android Command-Line Tools
- **Java JDK**: JDK 17

---

## 2. Project Folder Structure Inside the ZIP Archive

```text
gst-erp-system/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/MobileAndPortalApiController.php        # Android & Portal REST API Controller
│   │   │   ├── SuperAdmin/SuperAdminLicenseController.php  # SuperAdmin Tenant & License Key Engine
│   │   │   ├── BusinessProfileController.php               # Logo, GSTIN, FSSAI, DUNS, IEC, PAN, CIN & 8 Gateways
│   │   │   ├── GstAndAccountingReportController.php        # GSTR-1, 2, 3B + P&L, Balance Sheet, Item-Wise Reports
│   │   │   ├── InventoryController.php                     # Product Groups, Units, Multi-Unit Products, HSN
│   │   │   ├── InvoiceAndPaymentController.php             # Sales, Purchase, Return, PO, Quotation, Payments
│   │   │   └── PartyController.php                         # Client & Vendor Management + Ledgers
│   │   └── Middleware/
│   │       └── EnsureActiveSoftwareLicense.php             # Enforces License Validity & Android Device Lock
│   ├── Models/                                             # All 16 Eloquent Models
│   └── Services/
│       ├── AccountingAndReportService.php                  # Double-Entry Ledgers, P&L, Balance Sheet, Registers
│       ├── GstCalculationAndReportService.php              # CGST/SGST/IGST Engine + GSTR-1, 2, 3B (Rule 88A ITC)
│       ├── InvoiceLifecycleService.php                     # 6 Document Types + Multi-Unit Stock + Conversion
│       └── MultiPaymentGatewayService.php                  # Razorpay, Stripe, PhonePe, Paytm, Cashfree, Instamojo, UPI
├── database/
│   ├── schema.sql                                          # Direct MySQL Import Script (18 Tables)
│   ├── migrations/2026_01_01_000001_create_erp_complete_schema.php
│   └── seeders/DatabaseSeeder.php                          # Pre-populated Demo Data & Default Users
├── resources/views/                                        # Responsive Blade + Tailwind + Alpine.js UI Views
├── routes/
│   ├── web.php                                             # Web Application Routes
│   └── api.php                                             # Android & Portal REST API v1 Routes
├── android-apps/
│   ├── superadmin_flutter_app/                             # Android App #1: SuperAdmin License & Tenant App
│   └── business_erp_flutter_app/                           # Android App #2: Business Admin, Client & Vendor App
├── .env.example
├── composer.json
├── INSTALLATION_GUIDE.md
└── README.md
```

---

## 3. Step-by-Step Backend & Web Application Installation

### Step 3.1: Install XAMPP or Laragon (If on Windows)
1. Download and install **Laragon** (https://laragon.org) or **XAMPP** (https://www.apachefriends.org) with PHP 8.2+ and MySQL.
2. Start **Apache** and **MySQL** from the control panel.
3. Install **Composer** from https://getcomposer.org.

### Step 3.2: Create the MySQL Database
Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or your MySQL terminal and run:
```sql
CREATE DATABASE gst_erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

*(Optional Direct SQL Import)*: If you want to create all 18 tables immediately without running migrations first, import `database/schema.sql` directly into `gst_erp_system`:
```bash
mysql -u root -p gst_erp_system < database/schema.sql
```

### Step 3.3: Install Laravel Dependencies & Initialize the Project
If you are placing these files into a fresh Laravel 11 installation or directly running Composer in `gst-erp-system`:

```bash
# 1. Navigate to the project folder
cd gst-erp-system

# 2. Copy the environment configuration file
cp .env.example .env

# 3. Install Composer packages (Laravel, Sanctum, DomPDF, Razorpay, Stripe, Cashfree)
composer install

# 4. Generate the application encryption key
php artisan key:generate

# 5. Run database migrations and seed the demo data (SuperAdmin, Business, License, Products, Invoices)
php artisan migrate --seed

# 6. Link public storage for Company Logo, Authorized Signatory & PAN Card uploads
php artisan storage:link

# 7. Start the local web & API server (accessible to both Browser & Android Emulator)
php artisan serve --host=0.0.0.0 --port=8000
```

Now open **`http://localhost:8000`** in your browser.

---

## 4. Default Login Credentials & Clean Setup

After running `php artisan migrate --seed` (or running the Windows Offline Installer), the database is initialized **100% clean with ZERO demo businesses, ZERO demo branches, ZERO demo products, ZERO demo clients/vendors, and ZERO demo transactions**.

The initial master SuperAdmin account is ready to use:

| Role / Portal | URL | Email | Password | Scope & Notes |
| :--- | :--- | :--- | :--- | :--- |
| **Global SuperAdmin** | `http://127.0.0.1:8000/superadmin/login` | `care.mondique@gmail.com` | `Adminsuper@123` | Full access to SuperAdmin Control Center (Licenses, SaaS Gateways, Mail & Tenant Provisioning) |

*Next Steps: Log into the SuperAdmin portal with `care.mondique@gmail.com` / `Adminsuper@123` to register your business profile, set statutory numbers (GSTIN, PAN, CIN, FSSAI), and issue an active license.*

---

## 5. Configuring the 7 Indian Payment Gateways

You can configure payment gateways globally in `.env` OR per-tenant business from the Web UI at **`/business/profile` → Section 2: Multi-Payment Gateway Integrations**:

1. **Razorpay**: Enter `Key ID` (`rzp_test_...` or `rzp_live_...`) and `Key Secret`.
2. **PhonePe PG**: Enter `Merchant ID` and `Salt Key` (supports SHA-256 `X-VERIFY` checksums).
3. **Paytm PG**: Enter `MID` and `Merchant Key`.
4. **Cashfree Payments**: Enter `App ID` and `Secret Key`.
5. **Instamojo**: Enter `API Key` and `Auth Token`.
6. **Dynamic BHIM UPI QR**: Set your `Merchant UPI VPA ID` (e.g., `yourbusiness@hdfcbank`) in the Business Profile; every invoice automatically generates an NPCI-compliant `upi://pay` string.
7. **NEFT / RTGS / IMPS Bank Transfer**: Set your Bank Name, Branch, Account Number, and IFSC Code in the Business Profile.

---

## 6. Building & Running the 2 Android Applications (Flutter)

### Important Note on API Base URL
- When testing on the **Android Emulator**, use `http://10.0.2.2:8000/api/v1` (pre-filled on the login screen).
- When testing on a **Physical Android Phone** over Wi-Fi, enter your computer's local IP (e.g. `http://192.168.1.100:8000/api/v1`) or your live domain (`https://erp.yourdomain.com/api/v1`) directly on the mobile login screen.

### 6.1 Build App #1: SuperAdmin Mobile App
```bash
cd android-apps/superadmin_flutter_app

# If running in a fresh Flutter environment, generate platform runners once:
flutter create . --project-name taxkrit_superadmin_app

# Install packages & run on connected device/emulator
flutter pub get
flutter run

# Build installable Android APK
flutter build apk --release
```
- **Output APK Path**: `android-apps/superadmin_flutter_app/build/app/outputs/flutter-apk/app-release.apk`

### 6.2 Build App #2: Business Admin, Client & Vendor ERP App
```bash
cd android-apps/business_erp_flutter_app

# If running in a fresh Flutter environment, generate platform runners once:
flutter create . --project-name taxkrit_business_erp_app

# Install packages & run on connected device/emulator
flutter pub get
flutter run

# Build installable Android APK
flutter build apk --release
```
- **Output APK Path**: `android-apps/business_erp_flutter_app/build/app/outputs/flutter-apk/app-release.apk`

---

## 7. Production Server Deployment (cPanel / VPS / Ubuntu Nginx)

1. Upload the project files or clone your repository onto your server.
2. Point your web server's **Document Root** to `/path/to/gst-erp-system/public`.
3. Set folder permissions for `storage` and `bootstrap/cache`:
   ```bash
   chmod -R 775 storage bootstrap/cache
   ```
4. Configure `.env` with `APP_ENV=production`, `APP_DEBUG=false`, your live `APP_URL`, and your production MySQL credentials.
5. Run optimization commands:
   ```bash
   composer install --optimize-autoloader --no-dev
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
