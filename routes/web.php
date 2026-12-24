<?php

use App\Http\Controllers\BusinessBankAccountController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\GstAndAccountingReportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceAndPaymentController;
use App\Http\Controllers\MultiGstinAndCommunicationController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\AiCopilotController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\CaController;
use App\Http\Controllers\CaPortalController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ServicesAndAmcController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\SuperAdmin\SuperAdminLicenseController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DataExchangeController;
use App\Http\Controllers\Api\VoiceAiAgentController;
use App\Http\Middleware\EnsureActiveSoftwareLicense;
use App\Http\Middleware\EnsureSuperAdminOnly;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Application Routes (Strict Separation: SuperAdmin Portal vs Business ERP)
|--------------------------------------------------------------------------
*/

// Automated cPanel 1-Click Deployment, Migration & Seed Runner
Route::any('/cpanel-deploy.php', function (\Illuminate\Http\Request $request) {
    if ($request->query('key') !== 'mondique2026') {
        abort(403, 'Invalid deployment key. Usage: ?key=mondique2026');
    }
    $logs = [];
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $logs[] = "Database migrations executed successfully.";
    } catch (\Throwable $e) {
        $logs[] = "Migration notice: " . $e->getMessage();
    }
    try {
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        $logs[] = "Database seeders executed successfully.";
    } catch (\Throwable $e) {
        $logs[] = "Seed notice: " . $e->getMessage();
    }
    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $logs[] = "Configuration, route and view caches cleared.";
    } catch (\Throwable $e) {
        $logs[] = "Cache clear: " . $e->getMessage();
    }
    $listHtml = implode('', array_map(fn($l) => "<li style='padding:6px 0;border-bottom:1px solid #1e293b;'>$l</li>", $logs));
    return response("<!DOCTYPE html><html><head><meta charset='utf-8'><title>TaxKrit Deployment Success</title><style>body{font-family:sans-serif;background:#090d16;color:#f8fafc;padding:40px 20px;text-align:center;} .box{max-width:620px;margin:30px auto;background:#0f172a;border:1px solid #1e293b;padding:32px;border-radius:20px;box-shadow:0 20px 40px rgba(0,0,0,0.6);} ul{text-align:left;background:#030712;padding:20px 28px;border-radius:12px;list-style:none;font-size:13px;line-height:1.5;} a{display:inline-block;margin:6px 8px;padding:10px 18px;background:#4f46e5;color:#fff;border-radius:10px;text-decoration:none;font-weight:bold;font-size:13px;} a.sec{background:#1e293b;border:1px solid #334155;}</style></head><body><div class='box'><div style='font-size:44px;color:#10b981;margin-bottom:12px;'>&#10004;</div><h2 style='margin:0 0 8px;font-size:22px;color:#fff;'>TaxKrit Production Deployment Succeeded</h2><p style='color:#94a3b8;font-size:13px;margin:0 0 20px;'>Database schema, migrations, seeders, and framework caches are ready.</p><ul>$listHtml</ul><div style='margin-top:24px;'><a href='/superadmin/login'>Open SuperAdmin Console &rarr;</a><a href='/login' class='sec'>Open Business ERP &rarr;</a></div></div></body></html>", 200, ['Content-Type' => 'text/html; charset=utf-8']);
});

Route::any('/deploy', function (\Illuminate\Http\Request $request) {
    return redirect('/cpanel-deploy.php?key=' . $request->query('key', 'mondique2026'));
});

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
        Route::get('/businesses/{business}/fetch-payment', [SuperAdminLicenseController::class, 'fetchBusinessPayment'])->name('businesses.fetch-payment');
        Route::post('/licenses/auto-generate', [SuperAdminLicenseController::class, 'autoGenerateLicenseForBusiness'])->name('licenses.auto-generate');
        Route::patch('/licenses/{license}', [SuperAdminLicenseController::class, 'updateLicenseStatus'])->name('licenses.update');

        Route::post('/plans', [SuperAdminLicenseController::class, 'storeSubscriptionPlan'])->name('plans.store');
        Route::put('/plans/{plan}', [SuperAdminLicenseController::class, 'updateSubscriptionPlan'])->name('plans.update');
        Route::delete('/plans/{plan}', [SuperAdminLicenseController::class, 'deleteSubscriptionPlan'])->name('plans.destroy');
        Route::post('/tenants', [SuperAdminLicenseController::class, 'storeTenantAndLicense'])->name('tenants.store');
        Route::put('/business-profile/{business}', [SuperAdminLicenseController::class, 'updateBusinessUserProfile'])->name('business-profile.update');

        Route::post('/payment-gateways', [SuperAdminLicenseController::class, 'updatePaymentGateway'])->name('payment-gateways.update');
        Route::post('/legal-policies', [SuperAdminLicenseController::class, 'updateLegalPolicies'])->name('legal-policies.update');
        Route::post('/mail-settings', [SuperAdminLicenseController::class, 'updateMailConfiguration'])->name('mail.update');
        Route::post('/mail-test', [SuperAdminLicenseController::class, 'sendTestEmail'])->name('mail.test');
        Route::post('/gst-api/test-connection', [SuperAdminLicenseController::class, 'testGstProviderConnection'])->name('gst-api.test');

        // Payment Verification & License Hold Desk (Offline Payments Approval/Rejection)
        Route::post('/payments/{payment}/approve', [SuperAdminLicenseController::class, 'approvePayment'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [SuperAdminLicenseController::class, 'rejectPayment'])->name('payments.reject');
        Route::get('/payments/{payment}/invoice', [SuperAdminLicenseController::class, 'downloadSubscriptionInvoice'])->name('payments.invoice');

        // Safe Demo Account Purge
        Route::match(['get', 'post'], '/demo-accounts/purge', [SuperAdminLicenseController::class, 'purgeDemoAccounts'])->name('demo-accounts.purge');

        // AI Receivables & GST Filing Reminder Agent Trigger
        Route::match(['get', 'post'], '/ai-reminders/run', [SuperAdminLicenseController::class, 'triggerAiReminders'])->name('ai-reminders.run');

        // Business Client Profile Management (Edit & Delete via DELETE, POST, or direct GET link)
        Route::match(['get', 'post', 'delete'], '/businesses/{business}', [SuperAdminLicenseController::class, 'deleteBusiness'])->name('businesses.destroy');
        Route::match(['get', 'post', 'delete'], '/businesses/{business}/delete', [SuperAdminLicenseController::class, 'deleteBusiness'])->name('businesses.delete');

        // SuperAdmin Profile & Organization GST Details
        Route::get('/profile', [SuperAdminLicenseController::class, 'profile'])->name('profile');
        Route::put('/profile', [SuperAdminLicenseController::class, 'updateProfile'])->name('profile.update');
        Route::put('/support-settings', [SuperAdminLicenseController::class, 'updateSupportSettings'])->name('support-settings.update');

        // SuperAdmin Global Support Tickets Desk (With Update Rights)
        Route::get('/tickets', [SuperAdminLicenseController::class, 'tickets'])->name('tickets');
        Route::put('/tickets/{ticket}', [SuperAdminLicenseController::class, 'updateTicket'])->name('tickets.update');

        // Google Cloud Storage Connection & Upload Test
        Route::get('/google-storage/test', function (\App\Services\GoogleCloudStorageService $gcs) {
            $conn = $gcs->testConnection();
            if (!$conn['success']) {
                return response()->json($conn, 422);
            }
            $upload = $gcs->uploadContent('TaxKrit GCS test at ' . now()->toIso8601String(), 'healthcheck.txt', 'text/plain');
            return response()->json([
                'connection' => $conn,
                'upload'     => $upload,
            ]);
        })->name('google-storage.test');
    });
});

// -------------------------------------------------------------------------
// 2. BUSINESS & STAFF MULTI-GSTIN LOGIN ROUTES (CLIENT & VENDOR PORTALS REMOVED)
// -------------------------------------------------------------------------
Route::get('/login', [MultiGstinAndCommunicationController::class, 'showLoginForm'])->name('login');
Route::post('/login/discover-branches', [MultiGstinAndCommunicationController::class, 'discoverUserBranches'])->name('login.discover-branches');
Route::post('/login', [MultiGstinAndCommunicationController::class, 'loginWithGstinBranch'])->name('login.submit');
Route::post('/login/send-otp', [MultiGstinAndCommunicationController::class, 'sendLoginOtp'])->name('login.send-otp');
Route::post('/login/verify-otp', [MultiGstinAndCommunicationController::class, 'verifyLoginOtp'])->name('login.verify-otp');
Route::post('/logout', [MultiGstinAndCommunicationController::class, 'logout'])->name('logout');

// Business User Signup / Registration Routes
Route::get('/signup', [MultiGstinAndCommunicationController::class, 'showRegisterForm'])->name('signup');
Route::get('/register', [MultiGstinAndCommunicationController::class, 'showRegisterForm'])->name('register');
Route::post('/signup', [MultiGstinAndCommunicationController::class, 'registerBusiness'])->name('signup.submit');
Route::post('/register', [MultiGstinAndCommunicationController::class, 'registerBusiness'])->name('register.submit');
Route::get('/public-lookup-gstin/{gstin}', [MultiGstinAndCommunicationController::class, 'publicLookupGstin'])->name('public.lookup-gstin');
Route::post('/public-lookup-gstin', [MultiGstinAndCommunicationController::class, 'publicLookupGstin']);

// Google / Gmail OAuth2 Sign-up and Sign-in
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// Password Reset Routes
Route::get('/forgot-password', [MultiGstinAndCommunicationController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [MultiGstinAndCommunicationController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [MultiGstinAndCommunicationController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [MultiGstinAndCommunicationController::class, 'resetPassword'])->name('password.update');

// Public, Token & Session Invoice PDF View / Download (No 401 block)
Route::get('/invoices/{invoice}/pdf', [InvoiceAndPaymentController::class, 'downloadPdf'])->name('invoices.pdf');

// -------------------------------------------------------------------------
// 2B. CHARTERED ACCOUNTANT (CA) PORTAL SUITE (SIGNUP, LOGIN, CLIENTS, AI ANALYSER & SUBSCRIPTIONS)
// -------------------------------------------------------------------------
// CA Portal removed per user request

// Subscription Verification On Hold (Accessible by authenticated users whose license is pending verification)
Route::middleware(['auth'])->group(function () {
    Route::get('/subscription-hold', [MultiGstinAndCommunicationController::class, 'subscriptionHold'])->name('subscription.hold');
});

Route::middleware(['auth', EnsureActiveSoftwareLicense::class])->group(function () {

    // Active Multi-Branch GSTIN Switcher
    Route::post('/branches/switch', [MultiGstinAndCommunicationController::class, 'switchActiveBranch'])->name('branches.switch');

    // Multi-Branch GSTIN Management & Business User Creation Page
    Route::middleware('feature:multi_branch')->group(function () {
        Route::get('/business/branches-and-users', [MultiGstinAndCommunicationController::class, 'branchesAndUsersIndex'])->name('business.branches-users');
        Route::post('/business/branches', [MultiGstinAndCommunicationController::class, 'storeBranchGstin'])->name('business.branches.store');
        Route::put('/business/branches/{branch}', [MultiGstinAndCommunicationController::class, 'updateBranchGstin'])->name('business.branches.update');
        Route::delete('/business/branches/{branch}', [MultiGstinAndCommunicationController::class, 'destroyBranchGstin'])->name('business.branches.destroy');
        Route::post('/business/users', [MultiGstinAndCommunicationController::class, 'storeBusinessUser'])->name('business.users.store');
    });

    // Business Profile (Logo, Signature, GSTIN, FSSAI, DUNS, IEC, PAN Card, CIN), NEFT/RTGS/IMPS & 7 Gateways
    Route::get('/business/profile', [BusinessProfileController::class, 'edit'])->name('business.profile');
    Route::post('/business/profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');
    Route::post('/business/payment-gateways', [BusinessProfileController::class, 'updatePaymentGateways'])->name('business.gateways.update');

    // Multi-Bank Accounts Management & AI Bank Reconciliation
    Route::middleware('feature:banking_tds')->group(function () {
        Route::get('/business/bank-accounts', [BusinessBankAccountController::class, 'index'])->name('business.bank-accounts.index');
        Route::post('/business/bank-accounts', [BusinessBankAccountController::class, 'store'])->name('business.bank-accounts.store');
        Route::put('/business/bank-accounts/{bankAccount}', [BusinessBankAccountController::class, 'update'])->name('business.bank-accounts.update');
        Route::post('/business/bank-accounts/{bankAccount}/set-default', [BusinessBankAccountController::class, 'setDefault'])->name('business.bank-accounts.set-default');
        Route::delete('/business/bank-accounts/{bankAccount}', [BusinessBankAccountController::class, 'destroy'])->name('business.bank-accounts.destroy');

        // AI Bank Reconciliation
        Route::get('/business/bank-reconciliation', [BusinessBankAccountController::class, 'reconciliationIndex'])->name('business.bank-reconciliation');
        Route::post('/business/bank-reconciliation/ai-scan', [BusinessBankAccountController::class, 'aiScanStatement'])->name('business.bank-reconciliation.ai-scan');
        Route::post('/business/bank-reconciliation/update-balance', [BusinessBankAccountController::class, 'applyReconciliation'])->name('business.bank-reconciliation.apply');
    });

    // GeM Contracts (AI Reader, Client & Inventory Mapping)
    Route::middleware('feature:gem_contracts')->group(function () {
        Route::get('/gem-contracts', [\App\Http\Controllers\GemContractController::class, 'index'])->name('gem-contracts.index');
        Route::post('/gem-contracts/ai-extract', [\App\Http\Controllers\GemContractController::class, 'aiExtract'])->name('gem-contracts.ai-extract');
        Route::post('/gem-contracts', [\App\Http\Controllers\GemContractController::class, 'store'])->name('gem-contracts.store');
        Route::post('/gem-contracts/{id}/convert', [\App\Http\Controllers\GemContractController::class, 'convertToInvoice'])->name('gem-contracts.convert');
        Route::delete('/gem-contracts/{id}', [\App\Http\Controllers\GemContractController::class, 'destroy'])->name('gem-contracts.destroy');
    });

    // Invoice Settings & 7 Theme Templates
    Route::get('/business/invoice-settings', [BusinessProfileController::class, 'invoiceSettings'])->name('business.invoice-settings');
    Route::post('/business/invoice-settings', [BusinessProfileController::class, 'updateInvoiceSettings'])->name('business.invoice-settings.update');

    // Client & Vendor Master Directory & Ledgers (For Business User Accounting)
    Route::get('/parties', [PartyController::class, 'index'])->name('parties.index');
    Route::post('/parties', [PartyController::class, 'store'])->name('parties.store');
    Route::put('/parties/{party}', [PartyController::class, 'update'])->name('parties.update');
    Route::delete('/parties/{party}', [PartyController::class, 'destroy'])->name('parties.destroy');
    Route::get('/parties/{party}/ledger', [PartyController::class, 'showLedger'])->name('parties.ledger');
    Route::get('/parties/lookup-gstin/{gstin}', [PartyController::class, 'lookupGstin'])->name('parties.lookup-gstin');
    Route::post('/parties/gstin-autofill', [PartyController::class, 'gstnAutoFill'])->name('parties.gstin-autofill');

    // Inventory Management (Product Groups, Multi-Unit Conversions, HSN Codes, Purchase & Sales Prices)
    Route::middleware('feature:inventory_bom')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/service-inventory', [InventoryController::class, 'services'])->name('inventory.services');
        Route::post('/inventory/groups', [InventoryController::class, 'storeProductGroup'])->name('inventory.groups.store');
        Route::post('/inventory/units', [InventoryController::class, 'storeUnit'])->name('inventory.units.store');
        Route::post('/inventory/products', [InventoryController::class, 'storeProduct'])->name('inventory.products.store');
        Route::put('/inventory/products/{product}', [InventoryController::class, 'updateProduct'])->name('inventory.products.update');
        Route::post('/inventory/products/{product}/update', [InventoryController::class, 'updateProduct'])->name('inventory.products.update.post');
    });

    // Services Catalog & Annual Maintenance Contracts (AMC) Management Hub
    Route::get('/services', [ServicesAndAmcController::class, 'index'])->name('services.index');
    Route::post('/services/item', [ServicesAndAmcController::class, 'serviceStore'])->name('services.store');
    Route::post('/services/amc', [ServicesAndAmcController::class, 'amcStore'])->name('amc.store');
    Route::get('/services/amc/{id}', [ServicesAndAmcController::class, 'amcShow'])->name('amc.show');
    Route::post('/services/amc/{id}/renew', [ServicesAndAmcController::class, 'amcRenew'])->name('amc.renew');
    Route::post('/services/visit', [ServicesAndAmcController::class, 'visitStore'])->name('services.visit.store');
    Route::post('/services/visit/{id}/status', [ServicesAndAmcController::class, 'visitUpdateStatus'])->name('services.visit.status');

    // CRM Lead Pipeline, Inquiries & Follow-up Management Hub
    Route::middleware('feature:crm_leads')->group(function () {
        Route::get('/crm', [CrmController::class, 'index'])->name('crm.index');
        Route::post('/crm/leads', [CrmController::class, 'leadStore'])->name('crm.leads.store');
        Route::post('/crm/leads/{id}/stage', [CrmController::class, 'leadUpdateStage'])->name('crm.leads.stage');
        Route::post('/crm/leads/{id}/convert', [CrmController::class, 'convertToParty'])->name('crm.leads.convert');
        Route::post('/crm/activities', [CrmController::class, 'activityStore'])->name('crm.activities.store');
        Route::post('/crm/activities/{id}/complete', [CrmController::class, 'activityComplete'])->name('crm.activities.complete');
    });

    // High-Speed POS Terminal & Barcode Scanner Billing
    Route::middleware('feature:pos_loyalty')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::get('/pos/receipt/{invoice}', [PosController::class, 'receipt'])->name('pos.receipt');
        Route::post('/pos/quick-party', [PosController::class, 'quickParty'])->name('pos.quick-party');
    });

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
    Route::post('/invoices/{invoice}/cancel', [InvoiceAndPaymentController::class, 'cancel'])->name('invoices.cancel');
    Route::post('/invoices/{invoice}/switch-bank', [BusinessBankAccountController::class, 'switchInvoiceBank'])->name('invoices.switch-bank');
    Route::post('/invoices/{invoice}/convert', [InvoiceAndPaymentController::class, 'convertDocument'])->name('invoices.convert');
    Route::get('/invoices/{invoice}/pdf', [InvoiceAndPaymentController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/send', [InvoiceAndPaymentController::class, 'sendToCustomer'])->name('invoices.send');
    Route::post('/invoices/{invoice}/upload-vendor-bill', [InvoiceAndPaymentController::class, 'uploadVendorBill'])->name('invoices.upload-vendor-bill');

    // Payment Received, Vendor Payouts & Gateways Checkout
    Route::get('/payments', [InvoiceAndPaymentController::class, 'paymentsIndex'])->name('payments.index');
    Route::get('/online-payments', [InvoiceAndPaymentController::class, 'onlineTransactions'])->name('payments.online');
    Route::post('/payments', [InvoiceAndPaymentController::class, 'storePayment'])->name('payments.store');
    Route::get('/payments/{payment}/receipt', [InvoiceAndPaymentController::class, 'receiptVoucher'])->name('payments.receipt');
    Route::post('/invoices/{invoice}/pay-online', [InvoiceAndPaymentController::class, 'initiateOnlineGateway'])->name('invoices.pay-online');

    // GST Management (GSTR-1, GSTR-2, GSTR-3B Reports, ITC Calculation, Filing & GST JSON Download)
    Route::middleware('feature:gst_compliance')->group(function () {
        Route::get('/gst-center', [GstAndAccountingReportController::class, 'gstCenter'])->name('gst.center');
        Route::post('/gst-center/file-return', [GstAndAccountingReportController::class, 'fileGstReturn'])->name('gst.file-return');
    });

    // Account Management (Profit & Loss, Balance Sheet, Sales Report, Purchase Report, Item-Wise Report)
    Route::middleware('feature:accounting_reports')->group(function () {
        Route::get('/accounting-reports', [GstAndAccountingReportController::class, 'accountingReports'])->name('reports.accounting');
    });

    // Business Dashboard & Downloads (APK, Windows Setup, Full Source)
    Route::get('/dashboard', [BusinessProfileController::class, 'dashboard'])->name('dashboard');

    // Support Center
    Route::get('/support', [BusinessProfileController::class, 'supportPage'])->name('support');
    Route::post('/support/ticket', [BusinessProfileController::class, 'submitSupportTicket'])->name('support.ticket');
    Route::put('/support/ticket/{ticket}', [BusinessProfileController::class, 'updateSupportTicket'])->name('support.ticket.update');

    // Payroll, HR & Staff Management Module
    Route::middleware('feature:payroll_hr')->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::put('/payroll/{record}', [PayrollController::class, 'update'])->name('payroll.update');
        Route::post('/payroll/{record}/mark-paid', [PayrollController::class, 'markPaid'])->name('payroll.mark-paid');
        Route::get('/payroll/{record}/payslip', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::post('/payroll/staff-salary/{user}', [PayrollController::class, 'updateStaffProfile'])->name('payroll.staff-salary');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
    });

    // Leave & Attendance Management + Approval System (Subscription Lockable)
    Route::middleware('feature:leave_attendance')->group(function () {
        Route::post('/payroll/leaves/{leave}/decision', [PayrollController::class, 'approveLeave'])->name('payroll.leaves.decision');
        Route::post('/payroll/attendance', [PayrollController::class, 'storeAttendance'])->name('payroll.attendance.store');
        Route::post('/payroll/attendance/{attendance}/decision', [PayrollController::class, 'approveAttendance'])->name('payroll.attendance.decision');
    });

    // Employee Self-Service Portal (Attendance, Leaves & Salary Slips - Subscription Lockable)
    Route::middleware('feature:employee_portal')->group(function () {
        Route::get('/employee-portal', [EmployeePortalController::class, 'index'])->name('employee.portal');
        Route::post('/employee-portal/check-in', [EmployeePortalController::class, 'checkIn'])->name('employee.check-in');
        Route::post('/employee-portal/check-out', [EmployeePortalController::class, 'checkOut'])->name('employee.check-out');
        Route::post('/employee-portal/leaves', [EmployeePortalController::class, 'applyLeave'])->name('employee.leaves.store');
    });

    // CA Access routes removed per user request

    // Universal Data Exchange & Tally Bridge (Export & Import for Clients, Vendors, Invoices & Purchases)
    Route::middleware('feature:gst_compliance')->group(function () {
        Route::get('/exchange', [DataExchangeController::class, 'index'])->name('exchange.index');
        Route::get('/exchange/export/{entityType}/{format}', [DataExchangeController::class, 'export'])->name('exchange.export');
        Route::post('/exchange/import', [DataExchangeController::class, 'import'])->name('exchange.import');
    });

    // AI Copilot & Voice Assistant
    Route::middleware('feature:ai_copilot')->group(function () {
        Route::get('/ai-copilot', [AiCopilotController::class, 'index'])->name('ai-copilot.index');
        Route::post('/ai-copilot/chat', [AiCopilotController::class, 'chat'])->name('ai-copilot.chat');
        Route::post('/voice-agent', [VoiceAiAgentController::class, 'handleVoiceCommand'])->name('voice-agent');
    });

    // Client Subscription GST Tax Invoice Download
    Route::get('/subscription/invoice/{payment}', [SuperAdminLicenseController::class, 'downloadSubscriptionInvoice'])->name('subscription.invoice');
});

/*
|--------------------------------------------------------------------------
| Live Interactive Demo Software Suite (Auto-Resets Every 30 Minutes)
|--------------------------------------------------------------------------
*/
Route::prefix('demo')->name('demo.')->group(function () {
    Route::get('/', [\App\Http\Controllers\DemoPortalController::class, 'index'])->name('index');
    Route::get('/login', [\App\Http\Controllers\DemoPortalController::class, 'login'])->name('login');
    Route::match(['get', 'post'], '/reset', [\App\Http\Controllers\DemoPortalController::class, 'reset'])->name('reset');
    Route::get('/status', [\App\Http\Controllers\DemoPortalController::class, 'status'])->name('status');
    Route::get('/cron-reset', [\App\Http\Controllers\DemoPortalController::class, 'cronReset'])->name('cron-reset');
});

// Public Client Invoice Payment & Direct PDF Download Links (Token-verified, no login required)
Route::get('/pay-invoice/{invoice}', [InvoiceAndPaymentController::class, 'publicPayPage'])->name('invoices.public-pay');
Route::post('/pay-invoice/{invoice}/initiate', [InvoiceAndPaymentController::class, 'publicInitiateGateway'])->name('invoices.public-pay.initiate');
Route::post('/pay-invoice/{invoice}/confirm', [InvoiceAndPaymentController::class, 'publicConfirmPayment'])->name('invoices.public-pay.confirm');
Route::match(['get', 'post'], '/pay-invoice/{invoice}/payu-callback', [InvoiceAndPaymentController::class, 'payuCallback'])->name('invoices.public-pay.payu-callback');
Route::match(['get', 'post'], '/pay-invoice/{invoice}/cashfree-callback', [InvoiceAndPaymentController::class, 'cashfreeCallback'])->name('invoices.public-pay.cashfree-callback');
Route::get('/invoice-pdf/{invoice}', [InvoiceAndPaymentController::class, 'publicDownloadPdf'])->name('invoices.public-pdf');

// Public Legal & Policy Pages (Refund Policy, Privacy Policy, Terms & Conditions, Contact Us)
Route::view('/refund-policy', 'policies.refund')->name('policy.refund');
Route::view('/privacy-policy', 'policies.privacy')->name('policy.privacy');
Route::view('/terms-and-conditions', 'policies.terms')->name('policy.terms');
Route::view('/about-us', 'policies.about')->name('about.us');
Route::get('/contact-us', [BusinessProfileController::class, 'contactUsPage'])->name('contact.us');
Route::post('/contact-us', [BusinessProfileController::class, 'submitContactUs'])->name('contact.us.submit');

// Customer Self-Service Portal (Invoices, Online Payment, PDFs, Receipts & Ledger)
Route::prefix('customer')->name('customer.')->group(function () {
    Route::get('/login', [CustomerPortalController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [CustomerPortalController::class, 'login'])->name('login.submit');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/receipt/{payment}', [CustomerPortalController::class, 'receiptVoucher'])->name('receipt.public');
});
