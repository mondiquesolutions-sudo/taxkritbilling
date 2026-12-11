import os
import base64
import zipfile

root = r'C:\TaxKrit-GST-ERP'

files_to_pack = [
    'app/Models/BusinessBankAccount.php',
    'app/Http/Controllers/BusinessBankAccountController.php',
    'app/Http/Controllers/BusinessProfileController.php',
    'resources/views/business/bank-accounts.blade.php',
    'resources/views/business/profile.blade.php',
    'resources/views/layouts/app.blade.php',
    'database/migrations/2026_11_21_000001_add_account_type_and_swift_to_bank_accounts.php',
    'app/Services/SubscriptionInvoiceService.php',
    'app/Services/UniversalDataExchangeService.php',
    'app/Services/GstLookupApiService.php',
    'app/Services/GupshupWhatsAppService.php',
    'app/Http/Controllers/Auth/GoogleAuthController.php',
    'app/Console/Commands/SendAiRemindersCommand.php',
    'resources/views/invoices/pdf.blade.php',
    'resources/views/exchange/index.blade.php',
    'resources/views/superadmin/businesses.blade.php',
    'resources/views/superadmin/dashboard.blade.php',
    'app/Http/Controllers/SuperAdmin/SuperAdminLicenseController.php',
    'app/Http/Controllers/MultiGstinAndCommunicationController.php',
    'routes/web.php',
    'routes/api.php'
]

encoded_files = {}
for rel in files_to_pack:
    full = os.path.join(root, rel.replace('/', os.sep))
    if os.path.exists(full):
        with open(full, 'rb') as f:
            encoded_files[rel] = base64.b64encode(f.read()).decode('ascii')
        print(f'Packed: {rel}')
    else:
        print(f'Missing: {rel}')

patch_template = f'''<?php
/**
 * TaxKrit GST ERP — 1-File Automated Live Server QuickPatch
 * Updates: Separate Bank Accounts Master (No Overwrite), Multi-Theme PDF, AI Agents, Tally Bridge
 * Usage: Visit: https://taxkritbilling.info/quick-patch.php?key=mondique2026
 */

$securityKey = $_GET['key'] ?? '';
if ($securityKey !== 'mondique2026') {{
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Access Restricted</h2><p>Please pass the security key in the URL: <code>?key=mondique2026</code></p></div>');
}}

$baseDir = __DIR__;
$logs = [];

$files = {repr(encoded_files)};

$writtenCount = 0;
foreach ($files as $relPath => $b64) {{
    $targetPath = $baseDir . '/' . $relPath;
    $targetDir = dirname($targetPath);
    if (!is_dir($targetDir)) {{
        mkdir($targetDir, 0755, true);
    }}
    $content = base64_decode($b64);
    if (file_put_contents($targetPath, $content) !== false) {{
        $writtenCount++;
        $logs[] = "[OK] Updated: " . $relPath;
    }} else {{
        $logs[] = "[FAIL] Write error: " . $relPath;
    }}
}}

// Database Migration & Schema Enhancements
$dbLogs = [];
try {{
    require_once $baseDir . '/vendor/autoload.php';
    $app = require_once $baseDir . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
    $kernel->bootstrap();

    // 1. Ensure business_bank_accounts has new columns (account_type, swift_code, opening_balance, notes)
    if (Illuminate\\Support\\Facades\\Schema::hasTable('business_bank_accounts')) {{
        Illuminate\\Support\\Facades\\Schema::table('business_bank_accounts', function ($table) {{
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn('business_bank_accounts', 'account_type')) {{
                $table->string('account_type', 50)->default('Current Account')->after('account_name');
            }}
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn('business_bank_accounts', 'swift_code')) {{
                $table->string('swift_code', 30)->nullable()->after('ifsc_code');
            }}
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn('business_bank_accounts', 'opening_balance')) {{
                $table->decimal('opening_balance', 15, 2)->default(0)->after('upi_id');
            }}
            if (!Illuminate\\Support\\Facades\\Schema::hasColumn('business_bank_accounts', 'notes')) {{
                $table->text('notes')->nullable()->after('is_active');
            }}
        }});
        $dbLogs[] = "[DB OK] business_bank_accounts schema updated with account_type and swift_code columns.";
    }}

    // 2. Guarantee existing bank details on businesses table are preserved as separate records
    $businesses = Illuminate\\Support\\Facades\\DB::table('businesses')
        ->whereNotNull('bank_account_number')
        ->where('bank_account_number', '!=', '')
        ->get();

    $seededCount = 0;
    foreach ($businesses as $b) {{
        $exists = Illuminate\\Support\\Facades\\DB::table('business_bank_accounts')
            ->where('business_id', $b->id)
            ->exists();
        if (!$exists) {{
            Illuminate\\Support\\Facades\\DB::table('business_bank_accounts')->insert([
                'business_id'     => $b->id,
                'bank_name'       => $b->bank_name ?: 'Primary Business Bank',
                'account_name'    => $b->bank_account_name ?: $b->business_name,
                'account_type'    => 'Current Account',
                'account_number'  => trim($b->bank_account_number),
                'ifsc_code'       => strtoupper(trim($b->bank_ifsc_code ?: 'N/A')),
                'branch'          => $b->bank_branch,
                'upi_id'          => $b->upi_id,
                'opening_balance' => 0,
                'is_default'      => true,
                'is_active'       => true,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
            $seededCount++;
        }}
    }}
    if ($seededCount > 0) {{
        $dbLogs[] = "[DB OK] Preserved $seededCount existing business bank account(s) into separate bank accounts table.";
    }}

    // Clear caches
    Illuminate\\Support\\Facades\\Artisan::call('view:clear');
    Illuminate\\Support\\Facades\\Artisan::call('route:clear');
    Illuminate\\Support\\Facades\\Artisan::call('config:clear');
    $dbLogs[] = "[CACHE] View, route, and config caches successfully cleared.";
}} catch (\\Throwable $e) {{
    $dbLogs[] = "[DB NOTICE] " . $e->getMessage();
}}
?>
<!DOCTYPE html>
<html>
<head>
    <title>TaxKrit QuickPatch — Live Patch Applied</title>
    <style>
        body {{ font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0f172a; color: #f8fafc; padding: 30px; }}
        .card {{ background: #1e293b; border-radius: 16px; padding: 24px; max-width: 800px; margin: 0 auto; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }}
        h1 {{ color: #10b981; margin-top: 0; font-size: 24px; }}
        .badge {{ background: #065f46; color: #a7f3d0; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }}
        pre {{ background: #0b0f19; padding: 14px; border-radius: 10px; font-size: 12px; color: #94a3b8; overflow-x: auto; max-height: 350px; }}
        .btn {{ display: inline-block; background: #4f46e5; color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; font-weight: bold; margin-top: 15px; }}
    </style>
</head>
<body>
    <div class="card">
        <h1>TaxKrit ERP Live QuickPatch Applied Successfully <span class="badge"><?= $writtenCount ?> Files</span></h1>
        <p style="color: #cbd5e1; font-size: 14px;">
            Updated: <strong>Separate Bank Accounts Master (No Overwrite)</strong>, Multi-Bank Invoice Switcher, Themes, and Data Exchange.
        </p>
        <pre><?= implode("\\n", array_merge($logs, $dbLogs)) ?></pre>
        <a href="/business/bank-accounts" class="btn">Open Bank Accounts Master</a>
        <a href="/dashboard" class="btn" style="background: #059669; margin-left: 10px;">Return to Dashboard</a>
    </div>
</body>
</html>
'''

# Write quick-patch.php to root and public
with open(os.path.join(root, 'quick-patch.php'), 'w', encoding='utf-8') as f:
    f.write(patch_template)

with open(os.path.join(root, 'public', 'quick-patch.php'), 'w', encoding='utf-8') as f:
    f.write(patch_template)

# Copy to user downloads and brain artifact directory
dl_path = r'C:\Users\Sourabh K\Downloads\quick-patch.php'
with open(dl_path, 'w', encoding='utf-8') as f:
    f.write(patch_template)

brain_path = r'C:\Users\Sourabh K\.gemini\antigravity\brain\99343e6a-f43e-4580-a7bd-755214a8d5a4\quick-patch.php'
with open(brain_path, 'w', encoding='utf-8') as f:
    f.write(patch_template)

# Also create TaxKrit-cPanel-QuickPatch.zip containing the updated files
zip_path = r'C:\Users\Sourabh K\Downloads\TaxKrit-cPanel-QuickPatch.zip'
with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as zipf:
    zipf.write(os.path.join(root, 'quick-patch.php'), 'quick-patch.php')
    for rel in files_to_pack:
        full = os.path.join(root, rel.replace('/', os.sep))
        if os.path.exists(full):
            zipf.write(full, rel)

brain_zip = r'C:\Users\Sourabh K\.gemini\antigravity\brain\99343e6a-f43e-4580-a7bd-755214a8d5a4\TaxKrit-cPanel-QuickPatch.zip'
with open(zip_path, 'rb') as sf, open(brain_zip, 'wb') as df:
    df.write(sf.read())

print('QuickPatch generated and synced successfully!')
