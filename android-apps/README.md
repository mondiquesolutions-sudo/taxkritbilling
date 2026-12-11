# TaxKrit Android Applications Suite (2 Dedicated Apps)

This folder contains the **two separate Android applications** built with **Flutter (Dart)** and connected to the Laravel `/api/v1/*` backend (`routes/api.php`):

---

## App 1: SuperAdmin Mobile App (`superadmin_flutter_app`)
**Target Users:** Software Owner / Global SuperAdmin (`care.mondique@gmail.com` / `Adminsuper@123`)

### Key Features:
- **Multi-Tenant Business & License Provisioning**: Create new tenant businesses on the go with GSTIN, PAN, CIN, FSSAI License, D-U-N-S, and IEC Code.
- **Software License Key Generation**: Automatically generates `TXKT-XXXX-XXXX-XXXX-XXXX` license keys bound to subscription plans (`STARTER_ANNUAL`, `ENTERPRISE_ERP`).
- **License Lifecycle Controls**:
  - **+1 Year Renewal** with 1 tap.
  - **Suspend / Activate** tenant access immediately across both Web and Android.
  - **Reset Android Device Hardware Locks** (`activated_android_devices`) when a client upgrades or replaces their phones.
- **Live SaaS KPIs**: Total Tenants, Active Licenses, Expired/Suspended Licenses, and Monthly Recurring Revenue (MRR).

### Run / Build APK:
```bash
cd android-apps/superadmin_flutter_app
flutter pub get
flutter run
# Or build release APK:
flutter build apk --release
```

---

## App 2: Business Admin & Staff ERP App (`business_erp_flutter_app`)
**Target Users:**
- **Business Admin / Accountant / Sales / Inventory Staff** (created via SuperAdmin or Business Admin)
- Clean, license-bound mobile ERP with zero mock data.

### Key Features:
1. **Hardware-Bound Software License Enforcement (`X-Android-Device-Id`)**:
   - Sends the Android device's hardware identifier on every request; enforced by `EnsureActiveSoftwareLicense` middleware.
2. **Full Invoicing & Voucher Management**:
   - Switch between **Sales Invoice**, **Purchase Bill**, **Sales Return (Credit Note)**, **Purchase Order (PO)**, and **Quotation**.
   - 1-Tap conversion of **Quotation → Sales Invoice** and **Purchase Order → Purchase Bill**.
3. **8 Payment Gateways Collection & Checkout**:
   - Collect or pay invoices via **Razorpay**, **Stripe**, **PhonePe PG**, **Paytm PG**, **Cashfree**, **Instamojo**, **Dynamic BHIM UPI QR**, or **NEFT/RTGS Bank Transfer**.
4. **GST 1, 2, 3B & Accounting Reports**:
   - Live mobile access to **GSTR-3B** (with Rule 88A ITC set-off), **GSTR-1**, **GSTR-2**, **Profit & Loss (P&L)**, **Balance Sheet**, and **Item-Wise Margin Report**.
5. **Multi-Unit Inventory & Client/Vendor Master**:
   - Create and browse products with **Product Groups**, **HSN/SAC codes**, **Primary & Secondary Unit conversion rates** (e.g., `1 BOX = 12 PCS`), **Purchase Amount**, and **Sales Amount**.
6. **Business Profile & Statutory Identifiers**:
   - View and update **GSTIN**, **PAN Card**, **CIN**, **FSSAI License**, **D-U-N-S Number**, **IEC Code**, **TAN**, **MSME/Udyam**, and Bank/UPI details.
7. **Dedicated Client & Vendor Portal View**:
   - When a Client or Vendor logs in, the app automatically switches into the **Client/Vendor Self-Service Portal** showing only their own ledger balance, invoices/POs, payment receipts, and instant online payment buttons.

### Run / Build APK:
```bash
cd android-apps/business_erp_flutter_app
flutter pub get
flutter run
# Or build release APK:
flutter build apk --release
```
