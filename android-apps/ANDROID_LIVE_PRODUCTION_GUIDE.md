# TaxKrit GST ERP — Android Application Live Production Development Guide

**Software**: TaxKrit GST ERP &bull; Mobile Application Suite (v2.0.0 Enterprise)  
**Developer**: Mondique Solutions (OPC) Private Limited  
**Tagline**: *SIMPLIFY TAX. EMPOWER TOMORROW.*  
**Source Code Folder**: `C:\TaxKrit-GST-ERP\android-apps`  
**Direct APK Download**: [TaxKrit-GST-ERP.apk](file:///C:/TaxKrit-GST-ERP/public/downloads/TaxKrit-GST-ERP.apk) (Web: `http://127.0.0.1:8000/downloads/TaxKrit-GST-ERP.apk`)

---

## 📱 1. Architecture of the 2 Android Applications

TaxKrit includes two dedicated Flutter/Dart mobile applications connected to your Laravel 11 REST API (`/api/v1/*`):

| Application | Folder | Target Users | Key Capabilities |
|---|---|---|---|
| **Business ERP Mobile App** | `android-apps/business_erp_flutter_app` | Business Admin, Accountants, Sales Staff, Billing Counters | Sales Invoicing, Purchase Bills, Camera AI Scanner, 7 Payment Gateways, GSTR-1/3B Reports, Multi-Unit Inventory, Bluetooth Thermal Receipt Printing |
| **SuperAdmin SaaS App** | `android-apps/superadmin_flutter_app` | Software Owners, SaaS Administrators | Instant License Key Generation (`TXKT-XXXX`), +1 Year Renewals, Hardware Device Lock Resets, Tenant Business Creation, MRR KPIs |

---

## 🚀 2. Step-by-Step Live Production Build Guide

### Step 1: Development Environment Prerequisites
Ensure the following tools are installed on your machine:
* **Flutter SDK**: Version 3.22.x or higher (`flutter --version`)
* **Java Development Kit (JDK)**: OpenJDK 17 or 21
* **Android Studio**: With Android SDK Build-Tools 34.0.0 and Command-line Tools
* **Git**: Version 2.40+

```bash
# Verify environment health
flutter doctor -v
```

---

### Step 2: Configure Live Production API URL
Open `android-apps/business_erp_flutter_app/lib/services/erp_api_service.dart`:

```dart
class ErpMobileApiService {
  // Set your live production HTTPS domain
  static String defaultProductionUrl = 'https://yourdomain.com/api/v1';
  static String baseUrl = defaultProductionUrl;
```

> [!IMPORTANT]
> Android 9+ (API 28+) strictly forbids unencrypted HTTP cleartext traffic by default. Your live API domain **must have a valid SSL/TLS certificate (HTTPS)**. The included `network_security_config.xml` is pre-configured to enforce secure HTTPS for all production communication.

---

### Step 3: Generate Production Release Keystore
To sign your APK/AAB for production and Google Play Store, generate a secure Java Keystore:

```bash
cd android-apps/business_erp_flutter_app/android

# Run Java keytool to create upload-keystore.jks
keytool -genkey -v -keystore app/upload-keystore.jks ^
  -storetype JKS -keyalg RSA -keysize 2048 -validity 10000 ^
  -alias taxkrit_release_key
```

You will be prompted to enter a password and your organization details:
* **First and Last Name**: Mondique Solutions
* **Organizational Unit**: Mobile Software Division
* **Organization**: Mondique Solutions (OPC) Private Limited
* **City / Locality**: Mumbai
* **State**: Maharashtra
* **Country Code**: IN

---

### Step 4: Configure `key.properties`
In `android-apps/business_erp_flutter_app/android/`, create a file named **`key.properties`**:

```properties
storePassword=YourKeystorePasswordHere
keyPassword=YourKeyPasswordHere
keyAlias=taxkrit_release_key
storeFile=upload-keystore.jks
```

> [!CAUTION]
> Never commit `key.properties` or `*.jks` to a public Git repository. Add both to your `.gitignore`. Keep a safe offline backup of `upload-keystore.jks` — if lost, Google Play will not allow you to update your app!

---

### Step 5: Android Manifest & Device Permissions
The production `AndroidManifest.xml` (`android/app/src/main/AndroidManifest.xml`) is configured with:

```xml
<!-- Core Network Access -->
<uses-permission android:name="android.permission.INTERNET" />
<uses-permission android:name="android.permission.ACCESS_NETWORK_STATE" />

<!-- Camera for AI Bill Scanner & QR Payments -->
<uses-permission android:name="android.permission.CAMERA" />

<!-- Bluetooth for 58mm/80mm POS Thermal Receipt Printers -->
<uses-permission android:name="android.permission.BLUETOOTH_CONNECT" />
<uses-permission android:name="android.permission.BLUETOOTH_SCAN" android:usesPermissionFlags="neverForLocation" />

<!-- PDF Invoice & Excel Exports -->
<uses-permission android:name="android.permission.READ_MEDIA_IMAGES" />
```

---

### Step 6: Build for Production

#### Option A: Build Production APK (For Direct Website Download & Side-loading)
This creates signed, universal or per-architecture APKs that clients can download directly from your website:

```bash
cd android-apps/business_erp_flutter_app

# 1. Clean and fetch packages
flutter clean
flutter pub get

# 2. Build Release APK (Universal)
flutter build apk --release

# Output path:
# build/app/outputs/flutter-apk/app-release.apk

# 3. (Recommended for Smaller File Sizes): Build Split-per-ABI APKs:
flutter build apk --release --split-per-abi
# Generates ~12MB optimized APKs for ARM64 and ARMv7 devices.
```

#### Option B: Build Android App Bundle (.aab) (For Google Play Store)
Google Play requires `.aab` format:

```bash
flutter build appbundle --release

# Output path:
# build/app/outputs/bundle/release/app-release.aab
```

---

## 🏪 3. Google Play Store Submission Checklist

When uploading `app-release.aab` to the **Google Play Console**:

1. **Target SDK Requirement**: Set to **API 34** (Android 14) in `build.gradle` (already pre-configured).
2. **App Category**: Business / Productivity / Accounting.
3. **Data Safety Form**:
   * **Financial Info**: Yes (Invoices, payments, party ledgers). Handled securely via HTTPS.
   * **Camera**: Optional for bill scanning and invoice attachment capture.
   * **Data Encryption**: Check **"Data is encrypted in transit (HTTPS)"**.
4. **App Access / Reviewer Credentials**:
   * Provide Google Reviewers with test business login credentials:
     * **Email**: `customercaremsopl@gmail.com`
     * **Password**: `Adminsuper@123`
     * **Device ID**: `AND-GOOGLE-REVIEW-01`
5. **Privacy Policy URL**:
   * Host privacy policy at `https://yourdomain.com/privacy-policy` (disclosing camera and accounting data handling).

---

## 🔄 4. Direct In-App OTA Update Mechanism

To distribute updates directly to customers without waiting for Play Store approvals:
1. Upload the newly compiled APK to your production server at:
   `https://yourdomain.com/downloads/TaxKrit-GST-ERP.apk`
2. The Laravel backend provides the version check endpoint:
   `GET https://yourdomain.com/api/v1/app-version`
   Response:
   ```json
   {
       "latest_version": "2.0.1",
       "latest_version_code": 2,
       "download_url": "https://yourdomain.com/downloads/TaxKrit-GST-ERP.apk",
       "mandatory_update": false,
       "release_notes": "Added instant WhatsApp PDF sharing & faster thermal printing."
   }
   ```
3. When `latest_version_code` > device's current version, the Flutter app prompts the user:
   *"A new version of TaxKrit ERP is available. Update now?"* and downloads the APK directly.

---

## ☁️ 5. Automated Cloud CI/CD via GitHub Actions

To build release APKs and AABs automatically on every Git commit without needing a local Flutter installation, create `.github/workflows/build-android.yml`:

```yaml
name: Build TaxKrit Android Release

on:
  push:
    branches: [ main, production ]
  workflow_dispatch:

jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4

      - name: Set up Java 17
        uses: actions/setup-java@v4
        with:
          distribution: 'temurin'
          java-version: '17'

      - name: Set up Flutter
        uses: subosito/flutter-action@v2
        with:
          flutter-version: '3.22.x'
          channel: 'stable'

      - name: Build Release APK & Bundle
        run: |
          cd android-apps/business_erp_flutter_app
          flutter pub get
          flutter build apk --release
          flutter build appbundle --release

      - name: Upload APK Artifact
        uses: actions/upload-artifact@v4
        with:
          name: TaxKrit-GST-ERP-Release-APK
          path: android-apps/business_erp_flutter_app/build/app/outputs/flutter-apk/app-release.apk

      - name: Upload AAB Artifact
        uses: actions/upload-artifact@v4
        with:
          name: TaxKrit-GST-ERP-PlayStore-AAB
          path: android-apps/business_erp_flutter_app/build/app/outputs/bundle/release/app-release.aab
```

---

&copy; 2026 **TaxKrit GST ERP**. All Rights Reserved.  
*Developed & Maintained by Mondique Solutions (OPC) Private Limited.*
