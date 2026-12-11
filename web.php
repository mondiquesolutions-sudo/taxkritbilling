<?php

use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\GstAndAccountingReportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceAndPaymentController;
use App\Http\Controllers\MultiGstinAndCommunicationController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\CaController;
use App\Http\Controllers\SuperAdmin\SuperAdminLicenseController;
use App\Http\Middleware\EnsureActiveSoftwareLicense;
use App\Http\Middleware\EnsureSuperAdminOnly;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Application Routes (Strict Separation: SuperAdmin Portal vs Business ERP)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }
    return auth()->user()->isSuperAdmin()
        ? redirect()->route('superadmin.dashboard')
        : redirect()->route('dashboard');
});

// -------------------------------------------------------------------------
// 1. STRICTLY ISOLATED SUPERADMIN PORTAL (`/superadmin/*`)
//    Restricted to 6 SaaS Master Modules. No Business ERP switch-over.
// -------------------------------------------------------------------------
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', [SuperAdminLicenseController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [SuperAdminLicenseController::class, 'login'])->name('login.submit');
    Route::post('/logout', [SuperAdminLicenseController::class, 'logout'])->name('logout');

    Route::middleware(['auth', EnsureSuperAdminOnly::class])->group(function () {
        Route::get('/dashboard', [SuperAdminLicenseController::class, 'dashboard'])->name('dashboard');
        Route::get('/licenses/preview-auto-key', [SuperAdminLicenseController::class, 'previewAutoLicenseKey'])->name('licenses.preview-key');
        Route::post('/licenses/auto-generate', [SuperAdminLicenseController::class, 'autoGenerateLicenseForBusiness'])->name('licenses.auto-generate');
        Route::patch('/licenses/{license}', [SuperAdminLicenseController::class, 'updateLicenseStatus'])->name('licenses.update');

        Route::post('/plans', [SuperAdminLicenseController::class, 'storeSubscriptionPlan'])->name('plans.store');
        Route::post('/tenants', [SuperAdminLicenseController::class, 'storeTenantAndLicense'])->name('tenants.store');
        Route::put('/business-profile/{business}', [SuperAdminLicenseController::class, 'updateBusinessUserProfile'])->name('business-profile.update');

        Route::post('/payment-gateways', [SuperAdminLicenseController::class, 'updatePaymentGateway'])->name('payment-gateways.update');
        Route::post('/mail-settings', [SuperAdminLicenseController::class, 'updateMailConfiguration'])->name('mail.update');
        Route::post('/mail-test', [SuperAdminLicenseController::class, 'sendTestEmail'])->name('mail.test');
    });
});

// -------------------------------------------------------------------------
// 2. BUSINESS & STAFF MULTI-GSTIN LOGIN ROUTES (CLIENT & VENDOR PORTALS REMOVED)
// -------------------------------------------------------------------------
Route::get('/login', [MultiGstinAndCommunicationController::class, 'showLoginForm'])->name('login');
Route::post('/login/discover-branches', [MultiGstinAndCommunicationController::class, 'discoverUserBranches'])->name('login.discover-branches');
Route::post('/login', [MultiGstinAndCommunicationController::class, 'loginWithGstinBranch'])->name('login.submit');
Route::post('/logout', [MultiGstinAndCommunicationController::class, 'logout'])->name('logout');

// Public, Token & Session Invoice PDF View / Download (No 401 block)
Route::get('/invoices/{invoice}/pdf', [InvoiceAndPaymentController::class, 'downloadPdf'])->name('invoices.pdf');

Route::middleware(['auth', EnsureActiveSoftwareLicense::class])->group(function () {

    // Active Multi-Branch GSTIN Switcher
    Route::post('/branches/switch', [MultiGstinAndCommunicationController::class, 'switchActiveBranch'])->name('branches.switch');

    // Multi-Branch GSTIN Management & Business User Creation Page
    Route::get('/business/branches-and-users', [MultiGstinAndCommunicationController::class, 'branchesAndUsersIndex'])->name('business.branches-users');
    Route::post('/business/branches', [MultiGstinAndCommunicationController::class, 'storeBranchGstin'])->name('business.branches.store');
    Route::post('/business/users', [MultiGstinAndCommunicationController::class, 'storeBusinessUser'])->name('business.users.store');

    // Business Profile (Logo, Signature, GSTIN, FSSAI, DUNS, IEC, PAN Card, CIN), NEFT/RTGS/IMPS & 7 Gateways
    Route::get('/business/profile', [BusinessProfileController::class, 'edit'])->name('business.profile');
    Route::post('/business/profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');
    Route::post('/business/payment-gateways', [BusinessProfileController::class, 'updatePaymentGateways'])->name('business.gateways.update');

    // Invoice Settings & 7 Theme Templates
    Route::get('/business/invoice-settings', [BusinessProfileController::class, 'invoiceSettings'])->name('business.invoice-settings');
    Route::post('/business/invoice-settings', [BusinessProfileController::class, 'updateInvoiceSettings'])->name('business.invoice-settings.update');

    // Client & Vendor Master Directory & Ledgers (For Business User Accounting)
    Route::get('/parties', [PartyController::class, 'index'])->name('parties.index');
    Route::post('/parties', [PartyController::class, 'store'])->name('parties.store');
    Route::put('/parties/{party}', [PartyController::class, 'update'])->name('parties.update');
    Route::get('/parties/{party}/ledger', [PartyController::class, 'showLedger'])->name('parties.ledger');
    Route::get('/parties/lookup-gstin/{gstin}', [PartyController::class, 'lookupGstin'])->name('parties.lookup-gstin');
    Route::post('/parties/gstin-autofill', [PartyController::class, 'gstnAutoFill'])->name('parties.gstin-autofill');

    // Inventory Management (Product Groups, Multi-Unit Conversions, HSN Codes, Purchase & Sales Prices)
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/groups', [InventoryController::class, 'storeProductGroup'])->name('inventory.groups.store');
    Route::post('/inventory/units', [InventoryController::class, 'storeUnit'])->name('inventory.units.store');
    Route::post('/inventory/products', [InventoryController::class, 'storeProduct'])->name('inventory.products.store');

    // AI Bill Scanner & Auto-Create Purchase Bill (Must precede {invoice} routes)
    Route::post('/invoices/ai-scan-bill', [InvoiceAndPaymentController::class, 'aiBillScan'])->name('invoices.ai-scan-bill');
    Route::post('/invoices/auto-create-from-bill', [InvoiceAndPaymentController::class, 'autoCreatePurchaseBillFromUpload'])->name('invoices.auto-create-from-bill');

    // Full Invoice Management (Sales, Purchase, Sales Return, Purchase Return, Purchase Order, Quotation)
    Route::get('/invoices', [InvoiceAndPaymentController::class, 'index'])->name('invoices.index');
    Route::post('/invoices', [InvoiceAndPaymentController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceAndPaymentController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'update'])->name('invoices.update');
    Route::delete('/invoices/{invoice}', [InvoiceAndPaymentController::class, 'destroy'])->name('invoices.destroy');
    Route::post('/invoices/{invoice}/convert', [InvoiceAndPaymentController::class, 'convertDocument'])->name('invoices.convert');
    Route::get('/invoices/{invoice}/pdf', [InvoiceAndPaymentController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/send', [InvoiceAndPaymentController::class, 'sendToCustomer'])->name('invoices.send');
    Route::post('/invoices/{invoice}/upload-vendor-bill', [InvoiceAndPaymentController::class, 'uploadVendorBill'])->name('invoices.upload-vendor-bill');

    // Payment Received, Vendor Payouts & Gateways Checkout
    Route::get('/payments', [InvoiceAndPaymentController::class, 'paymentsIndex'])->name('payments.index');
    Route::post('/payments', [InvoiceAndPaymentController::class, 'storePayment'])->name('payments.store');
    Route::post('/invoices/{invoice}/pay-online', [InvoiceAndPaymentController::class, 'initiateOnlineGateway'])->name('invoices.pay-online');

    // GST Management (GSTR-1, GSTR-2, GSTR-3B Reports, ITC Calculation, Filing & GST JSON Download)
    Route::get('/gst-center', [GstAndAccountingReportController::class, 'gstCenter'])->name('gst.center');
    Route::post('/gst-center/file-return', [GstAndAccountingReportController::class, 'fileGstReturn'])->name('gst.file-return');

    // Account Management (Profit & Loss, Balance Sheet, Sales Report, Purchase Report, Item-Wise Report)
    Route::get('/accounting-reports', [GstAndAccountingReportController::class, 'accountingReports'])->name('reports.accounting');

    // Business Dashboard & Downloads (APK, Windows Setup, Full Source)
    Route::get('/dashboard', [BusinessProfileController::class, 'dashboard'])->name('dashboard');

    // Support Center
    Route::get('/support', [BusinessProfileController::class, 'supportPage'])->name('support');
    Route::post('/support/ticket', [BusinessProfileController::class, 'submitSupportTicket'])->name('support.ticket');

    // Staff Management Module
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Chartered Accountant (CA) & Auditor Module
    Route::get('/ca', [CaController::class, 'index'])->name('ca.index');
    Route::post('/ca', [CaController::class, 'store'])->name('ca.store');
    Route::delete('/ca/{user}', [CaController::class, 'destroy'])->name('ca.destroy');
});
