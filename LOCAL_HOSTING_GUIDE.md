# TaxKrit GST ERP — Windows Local Hosting & Offline Setup Guide

**Software**: TaxKrit GST ERP &bull; Version 2.0.0 Enterprise Production  
**Developer**: Mondique Solutions (OPC) Private Limited  
**Tagline**: *SIMPLIFY TAX. EMPOWER TOMORROW.*  
**Local Package Download**: [TaxKrit-Local-Hosting-Package.zip](file:///C:/Users/Sourabh%20K/Downloads/TaxKrit-Local-Hosting-Package.zip)

---

## ⚡ 1-Click Fast Start (Zero Technical Knowledge Required)

If you have **XAMPP**, **Laragon**, or **PHP 8.2+** installed on your Windows PC:

```
TaxKrit-Local-Hosting-Package/
├── START-TAXKRIT-ERP.bat   <-- Double-click to start local server (http://127.0.0.1:8000)
├── START-LAN-SERVER.bat     <-- Double-click to share across your office WiFi / LAN network
├── IMPORT-DATABASE.bat      <-- Double-click to automatically create & import MySQL database
├── STOP-TAXKRIT-ERP.bat     <-- Double-click to stop local server
├── TaxKrit-ERP-Launcher.exe <-- Windows launcher icon
└── database/
    └── production_database.sql <-- Pre-seeded production database
```

---

## 🚀 3-Step Setup Instructions

### Step 1: Start MySQL in XAMPP
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **MySQL** (port 3306).
   *(Apache is optional if you use our built-in 1-click batch server)*.

### Step 2: Initialize Database (1-Click)
1. Double-click **`IMPORT-DATABASE.bat`**.
2. The script will automatically:
   * Connect to local MySQL (`root` with blank password)
   * Create database `gst_erp_system`
   * Import all 42 tables, subscription plans, default GST configurations, and the SuperAdmin account
   * Finish in ~3 to 5 seconds!
   *(Alternatively: open `http://localhost/phpmyadmin`, create database `gst_erp_system`, and import `database/production_database.sql`)*.

### Step 3: Launch TaxKrit GST ERP
Choose your mode:

* **For Single PC / Offline use**:
  Double-click **`START-TAXKRIT-ERP.bat`**.
  Your browser will automatically open at:
  👉 **`http://127.0.0.1:8000/login`**

* **For Multi-PC Office WiFi / Local Network use**:
  Double-click **`START-LAN-SERVER.bat`**.
  It automatically detects your computer's local IP (e.g. `192.168.1.15`) and broadcasts the server so billing staff and accountants on other office PCs, laptops, and tablets can access:
  👉 **`http://192.168.1.XX:8000/login`**

---

## 🔑 Default Master Credentials

| Portal / Module | URL Endpoint | Default Login User | Default Password |
|---|---|---|---|
| **Global SuperAdmin Master Portal** | `http://127.0.0.1:8000/superadmin/login` | `taxkritbilling@gmail.com` | `Adminsuper@123` |
| **Business User ERP Portal** | `http://127.0.0.1:8000/login` | Registered Business Email | Password set at signup |
| **Business Self-Service Registration** | `http://127.0.0.1:8000/signup` | Self-Service | — |
| **GST Return Center (PDF & Excel)** | `http://127.0.0.1:8000/gst-center` | Business User | — |
| **Financial Accounting (P&L, Balance Sheet)** | `http://127.0.0.1:8000/reports/accounting` | Business User | — |
| **Customer Support Desk** | `http://127.0.0.1:8000/support` | Tenant Users | — |

---

## 🖥️ Alternative: Running under XAMPP Apache (`http://localhost/taxkrit`)

If you prefer serving through XAMPP's Apache web server instead of the batch file:
1. Extract or copy the folder into `C:\xampp\htdocs\taxkrit`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open your browser and navigate to:
   👉 **`http://localhost/taxkrit/public/`** (or `http://localhost/taxkrit/` via the pre-configured `.htaccess`).

---

## 🛑 How to Stop the Server

* Simply close the command prompt window where `START-TAXKRIT-ERP.bat` or `START-LAN-SERVER.bat` is running, OR:
* Double-click **`STOP-TAXKRIT-ERP.bat`** to instantly release port 8000.

---

&copy; 2026 **TaxKrit GST ERP**. All Rights Reserved.  
*Developed & Maintained by Mondique Solutions (OPC) Private Limited.*
