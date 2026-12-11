# TaxKrit GST, Invoicing, Accounting & Inventory ERP (Web + SuperAdmin + Android API)
*Tagline: Simplify Tax. Empower Tomorrow.*

Complete Multi-Tenant, License-Based Enterprise ERP built on **Laravel + MySQL + Blade/Alpine.js + Sanctum REST API** for Web and Android applications.

---

## Included Modules & Capabilities

1. **SuperAdmin & Software License Management**
   - Multi-tenant business provisioning with Subscription Plans (`STARTER_ANNUAL`, `ENTERPRISE_ERP`).
   - Unique License Key generation (`TXKT-XXXX-XXXX-XXXX-XXXX`), validity enforcement, 1-click renewal, suspension, and Android hardware device ID binding (`X-Android-Device-Id`).
2. **Business Profile & Statutory Compliance Identifiers**
   - Company Logo, Authorized Signatory Stamp, and PAN Card attachment uploads.
   - Dedicated fields for **GSTIN**, **PAN Number**, **CIN (Company Identification Number)**, **FSSAI Food License**, **D-U-N-S Number**, **IEC (Importer Exporter Code)**, **TAN**, and **MSME/Udyam Number**.
3. **Full Invoice & Voucher Management (6 Workflows)**
   - **Sales Invoice (Tax Invoice)** with automatic Intra-State (**CGST + SGST**) vs Inter-State (**IGST**) calculation.
   - **Purchase Bill** with Input Tax Credit (ITC) capture and inward stock addition.
   - **Sales Return (Credit Note)** with tax reversal and stock restoration.
   - **Purchase Order (PO)** with 1-click conversion into a Purchase Bill.
   - **Quotation / Estimate** with 1-click conversion into a Sales Invoice.
   - **Payment Received & Vendor Payouts** with automatic invoice status updates (`unpaid`, `partial`, `paid`).
4. **GST Management (GSTR-1, GSTR-2, GSTR-3B, ITC Set-Off & Return Filing)**
   - **GSTR-1**: B2B, B2CL, B2CS, Credit Notes (CDNR), and HSN-wise Outward Summary.
   - **GSTR-2**: Registered & Unregistered Inward Supplies and Eligible ITC Register.
   - **GSTR-3B**: Automated Rule 88A Input Tax Credit cross-utilization (`IGST -> CGST -> SGST`) and Net Cash Tax Payable calculation, plus JSON return export and ARN filing archive.
5. **Account Management & Financial Reports**
   - Automated Double-Entry Chart of Accounts & Journal Voucher engine.
   - **Profit & Loss Statement (Trading & P&L)** with Opening Stock, Purchases, Closing Stock Valuation, COGS, Gross Profit, and Net Profit.
   - **Balance Sheet** (Assets, Sundry Debtors, Closing Inventory, GST Input Credit vs Sundry Creditors, Output GST Liability, and Owner Capital/Equity).
   - **Sales Report**, **Purchase-Wise Report**, and **Item-Wise Sales, Purchase & Margin Report**.
6. **Inventory Management (Product Groups, Multi-Unit & HSN)**
   - Product Groups with default HSN and GST rates.
   - Multi-Unit conversion engine (Primary Base Unit + Secondary Bulk Unit with conversion factor, e.g., `1 BOX = 12 PCS` or `1 BAG = 25 KG`, plus unlimited alternate units).
   - Separate Purchase Price and Sales Price tracking.
7. **Multi-Payment Gateway Integration (7 Indian Gateways)**
   - **Razorpay**, **PhonePe PG**, **Paytm PG**, **Cashfree Payments**, **Instamojo**, **Dynamic BHIM UPI QR (`upi://pay`)**, and **NEFT/RTGS/IMPS Bank Transfer**.
8. **Client & Vendor Management (Web Portal + Android API)**
   - Dedicated Client & Vendor master with GSTIN, FSSAI, DUNS, PAN, credit limits, and statement ledgers.
   - Optional self-service portal login for Clients and Vendors across Web and Android.

---

## Quick Setup Instructions (XAMPP / Laragon / PHP & MySQL)

1. **Create Database in MySQL**:
   ```sql
   CREATE DATABASE gst_erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   *(You can either import `database/schema.sql` directly via phpMyAdmin/MySQL CLI or run `php artisan migrate --seed`.)*

2. **Install Composer Dependencies & Configure Environment**:
   ```bash
   cp .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

3. **Default Seeded Master Login Credentials (ZERO Demo Data)**:
   - **SuperAdmin**: `care.mondique@gmail.com` / `Adminsuper@123` (URL: `http://127.0.0.1:8000/superadmin/login`)

   *(All demo businesses, demo branches, demo products, demo clients, and demo invoices have been completely removed. Database starts 100% clean for production use. Register your business profile from the SuperAdmin control portal.)*
