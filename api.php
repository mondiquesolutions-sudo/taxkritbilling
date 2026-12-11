<?php

use App\Http\Controllers\Api\FirebaseCallableApiController;
use App\Http\Controllers\Api\MobileAndPortalApiController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\GstAndAccountingReportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceAndPaymentController;
use App\Http\Controllers\MultiGstinAndCommunicationController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\SuperAdmin\SuperAdminLicenseController;
use App\Http\Middleware\EnsureActiveSoftwareLicense;
use App\Http\Middleware\EnsureSuperAdminOnly;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\IntegrationController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

require __DIR__.'/integrations.php';

/*
|--------------------------------------------------------------------------
| Android Application & Headless Web REST API v1 (Sanctum Protected)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public Auth, Multi-GSTIN Branch Discovery & Software License Verification for Android App
    Route::post('/auth/discover-branches', [MultiGstinAndCommunicationController::class, 'discoverUserBranches']);
    Route::post('/auth/login', [MobileAndPortalApiController::class, 'login']);
    Route::post('/auth/logout', [MobileAndPortalApiController::class, 'logout']);
    Route::post('/license/verify', [MobileAndPortalApiController::class, 'verifyLicenseKey']);

    // Firebase Cloud Functions (asia-south1) Callable API Endpoints (getS3UploadUrl, sendMsg91Otp, verifyGstin)
    Route::prefix('firebase')->group(function () {
        Route::post('/getS3UploadUrl', [FirebaseCallableApiController::class, 'getS3UploadUrl']);
        Route::post('/sendMsg91Otp', [FirebaseCallableApiController::class, 'sendMsg91Otp']);
        Route::post('/verifyGstin', [FirebaseCallableApiController::class, 'verifyGstin']);
    });

    // ---------------------------------------------------------------------
    // 1. STRICTLY ISOLATED SUPERADMIN MOBILE API (`/api/v1/superadmin/*`)
    //    Protected by EnsureSuperAdminOnly (Restricted to 6 SaaS Modules)
    // ---------------------------------------------------------------------
    Route::middleware(['auth:sanctum', EnsureSuperAdminOnly::class])->prefix('superadmin')->group(function () {
        Route::post('/auth/login', [SuperAdminLicenseController::class, 'login']);
        Route::get('/overview', [SuperAdminLicenseController::class, 'dashboard']);
        Route::get('/tenants', [SuperAdminLicenseController::class, 'dashboard']);
        Route::get('/licenses/preview-key', [SuperAdminLicenseController::class, 'previewAutoLicenseKey']);
        Route::get('/licenses/preview-auto-key', [SuperAdminLicenseController::class, 'previewAutoLicenseKey']);
        Route::post('/licenses/auto-generate', [SuperAdminLicenseController::class, 'autoGenerateLicenseForBusiness']);
        Route::patch('/licenses/{license}', [SuperAdminLicenseController::class, 'updateLicenseStatus']);
        Route::post('/licenses/{license}/action', [SuperAdminLicenseController::class, 'updateLicenseStatus']);

        Route::post('/plans', [SuperAdminLicenseController::class, 'storeSubscriptionPlan']);
        Route::post('/tenants', [SuperAdminLicenseController::class, 'storeTenantAndLicense']);
        Route::put('/business-profile/{business}', [SuperAdminLicenseController::class, 'updateBusinessUserProfile']);
        Route::post('/business-profile/{business}', [SuperAdminLicenseController::class, 'updateBusinessUserProfile']);

        Route::post('/payment-gateways', [SuperAdminLicenseController::class, 'updatePaymentGateway']);
        Route::post('/mail-settings', [SuperAdminLicenseController::class, 'updateMailConfiguration']);
        Route::post('/mail-test', [SuperAdminLicenseController::class, 'sendTestEmail']);
    });

    // ---------------------------------------------------------------------
    // 2. BUSINESS USER ERP API (Protected by License; Client/Vendor Portals Removed)
    // ---------------------------------------------------------------------
    Route::middleware(['auth:sanctum', EnsureActiveSoftwareLicense::class])->group(function () {

        // Business Admin / Staff Dashboard KPI Summary
        Route::get('/dashboard', [MobileAndPortalApiController::class, 'dashboardSummary']);

        // Multi-Branch GSTINs, Active Branch Switcher & Business Staff User Creation
        Route::get('/business/branches-and-users', [MultiGstinAndCommunicationController::class, 'branchesAndUsersIndex']);
        Route::post('/business/branches', [MultiGstinAndCommunicationController::class, 'storeBranchGstin']);
        Route::post('/business/branches/switch', [MultiGstinAndCommunicationController::class, 'switchActiveBranch']);
        Route::post('/business/users', [MultiGstinAndCommunicationController::class, 'storeBusinessUser']);

        // Business Profile, NEFT/RTGS/IMPS Account Settings & Invoice Settings (7 Themes)
        Route::post('/business/profile', [BusinessProfileController::class, 'update']);
        Route::post('/business/payment-gateways', [BusinessProfileController::class, 'updatePaymentGateways']);
        Route::get('/business/invoice-settings', [BusinessProfileController::class, 'invoiceSettings']);
        Route::post('/business/invoice-settings', [BusinessProfileController::class, 'updateInvoiceSettings']);

        // Client & Vendor Master Directory & Ledgers
        Route::get('/parties', [PartyController::class, 'index']);
        Route::post('/parties', [PartyController::class, 'store']);
        Route::put('/parties/{party}', [PartyController::class, 'update']);
        Route::post('/parties/{party}', [PartyController::class, 'update']);
        Route::get('/parties/{party}/ledger', [PartyController::class, 'showLedger']);
        Route::get('/parties/lookup-gstin/{gstin}', [PartyController::class, 'lookupGstin']);
        Route::post('/parties/gstin-autofill', [PartyController::class, 'gstnAutoFill']);

        // Inventory Management (Product Groups, Multi-Unit, HSN, Purchase/Sales Amount)
        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::post('/inventory/groups', [InventoryController::class, 'storeProductGroup']);
        Route::post('/inventory/units', [InventoryController::class, 'storeUnit']);
        Route::post('/inventory/products', [InventoryController::class, 'storeProduct']);

        // AI Bill Scan & Auto-Create Purchase Bill
        Route::post('/invoices/ai-scan-bill', [InvoiceAndPaymentController::class, 'aiBillScan']);
        Route::post('/invoices/auto-create-from-bill', [InvoiceAndPaymentController::class, 'autoCreatePurchaseBillFromUpload']);

        // Invoices (Sales, Purchase, Sales Return, Purchase Return, Purchase Order, Quotation)
        Route::get('/invoices', [InvoiceAndPaymentController::class, 'index']);
        Route::post('/invoices', [InvoiceAndPaymentController::class, 'store']);
        Route::get('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'show']);
        Route::post('/invoices/{invoice}/convert', [InvoiceAndPaymentController::class, 'convertDocument']);
        Route::get('/invoices/{invoice}/pdf', [InvoiceAndPaymentController::class, 'downloadPdf']);
        Route::post('/invoices/{invoice}/send', [InvoiceAndPaymentController::class, 'sendToCustomer']);

        // Payment Received & 7 Indian Payment Gateways Integration (Razorpay, PhonePe, Paytm, Cashfree, Instamojo, UPI, Bank)
        Route::get('/payments', [InvoiceAndPaymentController::class, 'paymentsIndex']);
        Route::post('/payments', [InvoiceAndPaymentController::class, 'storePayment']);
        Route::post('/invoices/{invoice}/pay-online', [InvoiceAndPaymentController::class, 'initiateOnlineGateway']);

        // GST Reports (GSTR-1, GSTR-2, GSTR-3B) & Accounting Reports (P&L, Balance Sheet, Item-Wise)
        Route::get('/reports/gst', [GstAndAccountingReportController::class, 'gstCenter']);
        Route::post('/reports/gst/file', [GstAndAccountingReportController::class, 'fileGstReturn']);
        Route::get('/reports/accounting', [GstAndAccountingReportController::class, 'accountingReports']);
    });
});

