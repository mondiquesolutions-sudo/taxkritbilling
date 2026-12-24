<?php

use App\Http\Controllers\Api\FirebaseCallableApiController;
use App\Http\Controllers\Api\MobileAndPortalApiController;
use App\Http\Controllers\BusinessBankAccountController;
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

    // Customer Self-Service Portal Mobile APIs
    Route::post('/customer/login', [\App\Http\Controllers\CustomerPortalController::class, 'login']);
    Route::get('/customer/dashboard', [\App\Http\Controllers\CustomerPortalController::class, 'dashboard']);

    // AI Voice Assistant for Hands-Free Accounting & Invoicing
    Route::post('/ai/voice-agent', [\App\Http\Controllers\Api\VoiceAiAgentController::class, 'handleVoiceCommand']);
    Route::post('/voice-agent', [\App\Http\Controllers\Api\VoiceAiAgentController::class, 'handleVoiceCommand']);
    Route::post('/ai/reminders', [SuperAdminLicenseController::class, 'triggerAiReminders']);

    // GST API & Live GSTIN Verification Engine (Powered by GstZEN with Alternate Provider Fallback)
    Route::get('/gst/providers', [\App\Http\Controllers\Api\GstApiController::class, 'providers']);
    Route::post('/gst/test-provider', [\App\Http\Controllers\Api\GstApiController::class, 'testProvider']);
    Route::get('/gstin/{gstin}/filing-status', [\App\Http\Controllers\Api\GstApiController::class, 'filingStatus']);
    Route::get('/gstin/{gstin}', [\App\Http\Controllers\Api\GstApiController::class, 'lookup']);
    Route::get('/gst/{gstin}', [\App\Http\Controllers\Api\GstApiController::class, 'lookup']);
    Route::post('/gstin/lookup', [\App\Http\Controllers\Api\GstApiController::class, 'lookup']);
    Route::post('/gst/calculate', [\App\Http\Controllers\Api\GstApiController::class, 'calculate']);
    Route::get('/gst/states', [\App\Http\Controllers\Api\GstApiController::class, 'states']);

    // Guest API Suite (Public unauthenticated access for Mobile & Web)
    Route::prefix('guest')->group(function () {
        Route::get('/gst/providers', [\App\Http\Controllers\Api\GstApiController::class, 'providers']);
        Route::get('/gstin/{gstin}/filing-status', [\App\Http\Controllers\Api\GstApiController::class, 'filingStatus']);
        Route::get('/gstin/{gstin}', [\App\Http\Controllers\Api\GstApiController::class, 'lookup']);
        Route::post('/gstin-lookup', [\App\Http\Controllers\Api\GstApiController::class, 'lookup']);
        Route::post('/calculate-gst', [\App\Http\Controllers\Api\GstApiController::class, 'calculate']);
        Route::get('/states', [\App\Http\Controllers\Api\GstApiController::class, 'states']);
        Route::get('/plans', [\App\Http\Controllers\Api\GstApiController::class, 'plans']);
    });

    // Public Auth, Plans, Mobile Signup, Multi-GSTIN Branch Discovery & License Verification
    Route::get('/auth/plans', [MultiGstinAndCommunicationController::class, 'apiGetPlans']);
    Route::post('/auth/register', [MultiGstinAndCommunicationController::class, 'apiRegisterBusiness']);
    Route::post('/auth/discover-branches', [MultiGstinAndCommunicationController::class, 'discoverUserBranches']);
    Route::post('/auth/login', [MobileAndPortalApiController::class, 'login']);
    Route::post('/auth/send-otp', [MultiGstinAndCommunicationController::class, 'sendLoginOtp']);
    Route::post('/auth/verify-otp', [MultiGstinAndCommunicationController::class, 'apiVerifyLoginOtp']);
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
        Route::put('/plans/{plan}', [SuperAdminLicenseController::class, 'updateSubscriptionPlan']);
        Route::delete('/plans/{plan}', [SuperAdminLicenseController::class, 'deleteSubscriptionPlan']);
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
        Route::post('/business/signature', [BusinessProfileController::class, 'uploadSignature']);

        // Multi-Bank Accounts Management
        Route::get('/business/bank-accounts', [BusinessBankAccountController::class, 'index']);
        Route::post('/business/bank-accounts', [BusinessBankAccountController::class, 'store']);
        Route::put('/business/bank-accounts/{bankAccount}', [BusinessBankAccountController::class, 'update']);
        Route::post('/business/bank-accounts/{bankAccount}', [BusinessBankAccountController::class, 'update']);
        Route::post('/business/bank-accounts/{bankAccount}/set-default', [BusinessBankAccountController::class, 'setDefault']);
        Route::delete('/business/bank-accounts/{bankAccount}', [BusinessBankAccountController::class, 'destroy']);

        // Switch Bank on Invoice
        Route::post('/invoices/{invoice}/switch-bank', [BusinessBankAccountController::class, 'switchInvoiceBank']);

        // Client & Vendor Master Directory & Ledgers
        Route::get('/parties', [PartyController::class, 'index']);
        Route::post('/parties', [PartyController::class, 'store']);
        Route::put('/parties/{party}', [PartyController::class, 'update']);
        Route::post('/parties/{party}', [PartyController::class, 'update']);
        Route::delete('/parties/{party}', [PartyController::class, 'destroy']);
        Route::get('/parties/{party}/ledger', [PartyController::class, 'showLedger']);
        Route::get('/parties/lookup-gstin/{gstin}', [PartyController::class, 'lookupGstin']);
        Route::post('/parties/gstin-autofill', [PartyController::class, 'gstnAutoFill']);

        // Inventory Management (Product Groups, Multi-Unit, HSN, Purchase/Sales Amount)
        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::post('/inventory/groups', [InventoryController::class, 'storeProductGroup']);
        Route::post('/inventory/units', [InventoryController::class, 'storeUnit']);
        Route::post('/inventory/products', [InventoryController::class, 'storeProduct']);
        Route::put('/inventory/products/{product}', [InventoryController::class, 'updateProduct']);
        Route::post('/inventory/products/{product}', [InventoryController::class, 'updateProduct']);

        // AI Bill Scan & Auto-Create Purchase Bill
        Route::post('/invoices/ai-scan-bill', [InvoiceAndPaymentController::class, 'aiBillScan']);
        Route::post('/invoices/auto-create-from-bill', [InvoiceAndPaymentController::class, 'autoCreatePurchaseBillFromUpload']);

        // Invoices (Sales, Purchase, Sales Return, Purchase Return, Purchase Order, Quotation)
        Route::get('/invoices', [InvoiceAndPaymentController::class, 'index']);
        Route::post('/invoices', [InvoiceAndPaymentController::class, 'store']);
        Route::get('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'show']);
        Route::put('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'update']);
        Route::delete('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'destroy']);
        Route::post('/invoices/{invoice}/cancel', [InvoiceAndPaymentController::class, 'cancel']);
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

        // Services Catalog & AMC Management
        Route::get('/services-and-amc', [\App\Http\Controllers\ServicesAndAmcController::class, 'index']);
        Route::post('/services', [\App\Http\Controllers\ServicesAndAmcController::class, 'serviceStore']);
        Route::post('/amc-contracts', [\App\Http\Controllers\ServicesAndAmcController::class, 'amcStore']);
        Route::post('/amc-contracts/{contract}/visits', [\App\Http\Controllers\ServicesAndAmcController::class, 'visitStore']);

        // CRM Leads & Pipeline
        Route::get('/crm', [\App\Http\Controllers\CrmController::class, 'index']);
        Route::post('/crm/leads', [\App\Http\Controllers\CrmController::class, 'leadStore']);
        Route::patch('/crm/leads/{lead}/stage', [\App\Http\Controllers\CrmController::class, 'leadUpdateStage']);
        Route::post('/crm/activities', [\App\Http\Controllers\CrmController::class, 'activityStore']);

        // Payroll & HR
        Route::get('/payroll', [\App\Http\Controllers\PayrollController::class, 'apiIndex']);
        Route::post('/payroll/generate', [\App\Http\Controllers\PayrollController::class, 'apiGenerate']);
        Route::post('/payroll/{record}/mark-paid', [\App\Http\Controllers\PayrollController::class, 'apiMarkPaid']);
        Route::post('/payroll/staff-salary/{user}', [\App\Http\Controllers\PayrollController::class, 'updateStaffProfile']);
        Route::post('/payroll/leaves/{leave}/decision', [\App\Http\Controllers\PayrollController::class, 'approveLeave']);
        Route::post('/payroll/attendance', [\App\Http\Controllers\PayrollController::class, 'storeAttendance']);
        Route::post('/payroll/attendance/{attendance}/decision', [\App\Http\Controllers\PayrollController::class, 'approveAttendance']);
        Route::post('/staff', [\App\Http\Controllers\StaffController::class, 'store']);

        // Employee Self-Service Portal APIs
        Route::get('/employee-portal', [\App\Http\Controllers\EmployeePortalController::class, 'apiIndex']);
        Route::post('/employee-portal/check-in', [\App\Http\Controllers\EmployeePortalController::class, 'checkIn']);
        Route::post('/employee-portal/check-out', [\App\Http\Controllers\EmployeePortalController::class, 'checkOut']);
        Route::post('/employee-portal/leaves', [\App\Http\Controllers\EmployeePortalController::class, 'applyLeave']);

        // AI Copilot
        Route::get('/ai-copilot/pulse', [\App\Http\Controllers\AiCopilotController::class, 'apiPulse']);
        Route::post('/ai-copilot/chat', [\App\Http\Controllers\AiCopilotController::class, 'chat']);
    });
});

