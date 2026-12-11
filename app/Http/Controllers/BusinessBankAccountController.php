<?php

namespace App\Http\Controllers;

use App\Models\BusinessBankAccount;
use App\Models\Invoice;
use Illuminate\Http\Request;

class BusinessBankAccountController extends Controller
{
    /**
     * Popular Indian Banks list for quick selection
     */
    public const POPULAR_BANKS = [
        'State Bank of India (SBI)',
        'HDFC Bank Ltd',
        'ICICI Bank Ltd',
        'Axis Bank Ltd',
        'Bank of Baroda (BOB)',
        'Punjab National Bank (PNB)',
        'Canara Bank',
        'Kotak Mahindra Bank',
        'Union Bank of India',
        'IndusInd Bank',
        'IDBI Bank',
        'Yes Bank',
        'Federal Bank',
        'Bank of India (BOI)',
        'Indian Bank',
        'Central Bank of India',
        'RBL Bank',
        'AU Small Finance Bank',
        'Bandhan Bank',
    ];

    /**
     * List all separate bank accounts for the authenticated business.
     */
    public function index(Request $request)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        // Auto-seed legacy bank details into separate bank accounts table if none exists
        $this->ensureLegacyBankPreserved($business);

        $accounts = BusinessBankAccount::where('business_id', $business->id)
            ->withCount('invoices')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => 'success',
                'bank_accounts' => $accounts,
            ]);
        }

        $popularBanks = self::POPULAR_BANKS;

        return view('business.bank-accounts', compact('business', 'accounts', 'popularBanks'));
    }

    /**
     * Store a NEW SEPARATE bank account for the business (NEVER overwrites existing accounts).
     */
    public function store(Request $request)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        // Ensure any pre-existing legacy bank account is preserved as a separate record first
        $this->ensureLegacyBankPreserved($business);

        $validated = $request->validate([
            'bank_name'       => 'required|string|max:150',
            'account_name'    => 'required|string|max:150',
            'account_type'    => 'nullable|string|max:50',
            'account_number'  => 'required|string|max:50',
            'ifsc_code'       => 'required|string|max:20',
            'swift_code'      => 'nullable|string|max:30',
            'branch'          => 'nullable|string|max:150',
            'upi_id'          => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'notes'           => 'nullable|string|max:500',
            'is_default'      => 'nullable|boolean',
        ]);

        $validated['business_id'] = $business->id;
        $validated['account_number'] = trim($validated['account_number']);
        $validated['ifsc_code'] = strtoupper(trim($validated['ifsc_code']));
        if (!empty($validated['swift_code'])) {
            $validated['swift_code'] = strtoupper(trim($validated['swift_code']));
        }
        $validated['account_type'] = $validated['account_type'] ?: 'Current Account';

        // Check if an account with this exact account number already exists for this business
        $existing = BusinessBankAccount::where('business_id', $business->id)
            ->where('account_number', $validated['account_number'])
            ->first();

        if ($existing) {
            $msg = "A bank account with number '{$validated['account_number']}' already exists ({$existing->bank_name}). Existing bank accounts are never overwritten.";
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->withErrors(['account_number' => $msg])->withInput();
        }

        $hasExisting = BusinessBankAccount::where('business_id', $business->id)->exists();
        $wantsDefault = $request->boolean('is_default');

        // If user didn't explicitly request default, and accounts already exist, keep as separate non-default
        $isDefault = $wantsDefault || !$hasExisting;
        $validated['is_default'] = $isDefault;
        $validated['is_active'] = true;

        if ($isDefault) {
            // Unmark default on previous accounts without modifying their numbers or details
            BusinessBankAccount::where('business_id', $business->id)->update(['is_default' => false]);
        }

        // CREATE A SEPARATE INDEPENDENT RECORD
        $bankAccount = BusinessBankAccount::create($validated);

        // If set as default, also update business fallback fields for backward compatibility
        if ($isDefault) {
            $business->update([
                'bank_name'           => $bankAccount->bank_name,
                'bank_account_name'   => $bankAccount->account_name,
                'bank_account_number' => $bankAccount->account_number,
                'bank_ifsc_code'      => $bankAccount->ifsc_code,
                'bank_branch'         => $bankAccount->branch,
                'upi_id'              => $bankAccount->upi_id ?: $business->upi_id,
            ]);
        }

        $shortAc = strlen($bankAccount->account_number) > 4 ? substr($bankAccount->account_number, -4) : $bankAccount->account_number;
        $successMsg = "Separate bank account '{$bankAccount->bank_name}' (..{$shortAc}) added successfully. Your other bank accounts remain intact.";

        if ($request->expectsJson()) {
            return response()->json([
                'status'       => 'success',
                'message'      => $successMsg,
                'bank_account' => $bankAccount,
            ]);
        }

        return redirect()->route('business.bank-accounts.index')->with('success', $successMsg);
    }

    /**
     * Update a specific separate bank account (only modifies this record, never touches others).
     */
    public function update(Request $request, BusinessBankAccount $bankAccount)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        abort_if($bankAccount->business_id !== $business->id, 403);

        $validated = $request->validate([
            'bank_name'       => 'required|string|max:150',
            'account_name'    => 'required|string|max:150',
            'account_type'    => 'nullable|string|max:50',
            'account_number'  => 'required|string|max:50',
            'ifsc_code'       => 'required|string|max:20',
            'swift_code'      => 'nullable|string|max:30',
            'branch'          => 'nullable|string|max:150',
            'upi_id'          => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric|min:0',
            'notes'           => 'nullable|string|max:500',
            'is_default'      => 'nullable|boolean',
            'is_active'       => 'nullable|boolean',
        ]);

        $validated['account_number'] = trim($validated['account_number']);
        $validated['ifsc_code'] = strtoupper(trim($validated['ifsc_code']));
        if (!empty($validated['swift_code'])) {
            $validated['swift_code'] = strtoupper(trim($validated['swift_code']));
        }
        $validated['account_type'] = $validated['account_type'] ?: $bankAccount->account_type ?: 'Current Account';

        // Check if new account number clashes with another account belonging to this business
        $conflict = BusinessBankAccount::where('business_id', $business->id)
            ->where('account_number', $validated['account_number'])
            ->where('id', '!=', $bankAccount->id)
            ->first();

        if ($conflict) {
            $msg = "Account number '{$validated['account_number']}' is already used by '{$conflict->bank_name}'.";
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->withErrors(['account_number' => $msg])->withInput();
        }

        if ($request->has('is_default') && $request->boolean('is_default')) {
            BusinessBankAccount::where('business_id', $business->id)->where('id', '!=', $bankAccount->id)->update(['is_default' => false]);
            $validated['is_default'] = true;

            $business->update([
                'bank_name'           => $validated['bank_name'],
                'bank_account_name'   => $validated['account_name'],
                'bank_account_number' => $validated['account_number'],
                'bank_ifsc_code'      => $validated['ifsc_code'],
                'bank_branch'         => $validated['branch'] ?? null,
                'upi_id'              => ($validated['upi_id'] ?? null) ?: $business->upi_id,
            ]);
        }

        $bankAccount->update($validated);

        $successMsg = "Bank account '{$bankAccount->bank_name}' updated successfully.";

        if ($request->expectsJson()) {
            return response()->json([
                'status'       => 'success',
                'message'      => $successMsg,
                'bank_account' => $bankAccount->fresh(),
            ]);
        }

        return redirect()->route('business.bank-accounts.index')->with('success', $successMsg);
    }

    /**
     * Set a specific bank account as default on new invoices (keeps all other accounts intact).
     */
    public function setDefault(Request $request, BusinessBankAccount $bankAccount)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        abort_if($bankAccount->business_id !== $business->id, 403);

        BusinessBankAccount::where('business_id', $business->id)->update(['is_default' => false]);
        $bankAccount->update(['is_default' => true]);

        $business->update([
            'bank_name'           => $bankAccount->bank_name,
            'bank_account_name'   => $bankAccount->account_name,
            'bank_account_number' => $bankAccount->account_number,
            'bank_ifsc_code'      => $bankAccount->ifsc_code,
            'bank_branch'         => $bankAccount->branch,
            'upi_id'              => $bankAccount->upi_id ?: $business->upi_id,
        ]);

        $msg = "'{$bankAccount->bank_name}' is now your primary default bank account. Other accounts remain saved.";

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Delete a bank account.
     */
    public function destroy(Request $request, BusinessBankAccount $bankAccount)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        abort_if($bankAccount->business_id !== $business->id, 403);

        $name = $bankAccount->bank_name;
        $wasDefault = $bankAccount->is_default;
        $bankAccount->delete();

        // If the deleted account was default, pick another if available
        if ($wasDefault) {
            $next = BusinessBankAccount::where('business_id', $business->id)->first();
            if ($next) {
                $next->update(['is_default' => true]);
                $business->update([
                    'bank_name'           => $next->bank_name,
                    'bank_account_name'   => $next->account_name,
                    'bank_account_number' => $next->account_number,
                    'bank_ifsc_code'      => $next->ifsc_code,
                    'bank_branch'         => $next->branch,
                    'upi_id'              => $next->upi_id ?: $business->upi_id,
                ]);
            }
        }

        $msg = "Bank account '{$name}' deleted.";

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Switch Bank Account on an Invoice.
     * POST /invoices/{invoice}/switch-bank
     */
    public function switchInvoiceBank(Request $request, Invoice $invoice)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        abort_if($invoice->business_id !== $business->id, 403);

        $validated = $request->validate([
            'bank_account_id' => 'nullable|exists:business_bank_accounts,id',
        ]);

        if (!empty($validated['bank_account_id'])) {
            $bank = BusinessBankAccount::where('id', $validated['bank_account_id'])
                ->where('business_id', $business->id)
                ->firstOrFail();
            $invoice->update(['bank_account_id' => $bank->id]);
            $bankName = $bank->bank_name;
        } else {
            $invoice->update(['bank_account_id' => null]);
            $bankName = 'Default Business Bank';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status'          => 'success',
                'message'         => "Invoice {$invoice->document_number} bank account updated to {$bankName}.",
                'invoice'         => $invoice->fresh()->load('bankAccount'),
                'bank_account_id' => $invoice->bank_account_id,
            ]);
        }

        return back()->with('success', "Invoice bank account switched to {$bankName}.");
    }

    /**
     * Helper: Guarantee that an existing legacy bank account on the business table
     * is seeded into the separate business_bank_accounts table so it is NEVER lost or overwritten.
     */
    protected function ensureLegacyBankPreserved($business): void
    {
        if (empty($business->bank_account_number)) {
            return;
        }

        $count = BusinessBankAccount::where('business_id', $business->id)->count();
        if ($count === 0) {
            BusinessBankAccount::create([
                'business_id'     => $business->id,
                'bank_name'       => $business->bank_name ?: 'Primary Business Bank',
                'account_name'    => $business->bank_account_name ?: $business->business_name,
                'account_type'    => 'Current Account',
                'account_number'  => trim($business->bank_account_number),
                'ifsc_code'       => strtoupper(trim($business->bank_ifsc_code ?: 'N/A')),
                'branch'          => $business->bank_branch,
                'upi_id'          => $business->upi_id,
                'opening_balance' => 0,
                'is_default'      => true,
                'is_active'       => true,
            ]);
        }
    }

    /**
     * AI Bank Reconciliation Dashboard
     * GET /business/bank-reconciliation
     */
    public function reconciliationIndex(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $this->ensureLegacyBankPreserved($business);
        $this->ensureReconciliationSchema();

        $accounts = BusinessBankAccount::where('business_id', $business->id)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $history = \Illuminate\Support\Facades\DB::table('bank_reconciliations')
            ->where('business_id', $business->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('business.bank-reconciliation', compact('business', 'accounts', 'history'));
    }

    /**
     * AI Scan Uploaded Bank Statement (PDF, CSV, TXT, JPG, PNG)
     * POST /business/bank-reconciliation/ai-scan
     */
    public function aiScanStatement(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $request->validate([
            'statement_file'  => 'required|file|mimes:pdf,csv,txt,jpg,jpeg,png,webp|max:10240',
            'bank_account_id' => 'nullable|exists:business_bank_accounts,id',
        ]);

        $file = $request->file('statement_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: 'application/pdf';

        // 1. Try Gemini Vision/Document API if GEMINI_API_KEY is configured (reads .env directly even if config is cached)
        $geminiKey = trim((string) (config('services.gemini.api_key') ?: env('GEMINI_API_KEY') ?: getenv('GEMINI_API_KEY') ?: ''));
        if ($geminiKey === '' && is_file(base_path('.env'))) {
            $envContent = @file_get_contents(base_path('.env')) ?: '';
            if (preg_match('/^GEMINI_API_KEY\s*=\s*["\']?([^"\'\r\n#]+)["\']?/m', $envContent, $m)) {
                $geminiKey = trim($m[1]);
            }
        }
        if ($geminiKey && in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'csv', 'txt'], true)) {
            $aiParsed = $this->callGeminiBankStatementParser($file->getRealPath(), $mime, $geminiKey);
            if ($aiParsed && isset($aiParsed['closing_balance'])) {
                return response()->json([
                    'success' => true,
                    'source'  => 'gemini_ai',
                    'message' => 'Bank statement parsed by Gemini AI successfully.',
                    'data'    => $aiParsed,
                ]);
            }
        }

        // 2. Fallback: Extract text (CSV/TXT/PDF) and parse with heuristic engine
        $rawText = '';
        if (in_array($ext, ['csv', 'txt'], true)) {
            $rawText = file_get_contents($file->getRealPath()) ?: '';
        } elseif ($ext === 'pdf') {
            $rawText = $this->extractPlainTextFromPdf($file->getRealPath());
        }

        $parsed = $this->parseStatementTextHeuristic($rawText, $file->getClientOriginalName());

        return response()->json([
            'success' => true,
            'source'  => 'heuristic_parser',
            'message' => $geminiKey
                ? 'Statement parsed using local statement analyzer. Please verify extracted closing balance before updating.'
                : 'Statement parsed using local statement analyzer (add GEMINI_API_KEY in .env for Vision AI). Please verify balances before updating.',
            'data'    => $parsed,
        ]);
    }

    /**
     * Apply Reconciled Closing Balance to Bank Account
     * POST /business/bank-reconciliation/update-balance
     */
    public function applyReconciliation(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $this->ensureReconciliationSchema();

        $validated = $request->validate([
            'bank_account_id'           => 'required|exists:business_bank_accounts,id',
            'statement_closing_balance' => 'required|numeric',
            'statement_opening_balance' => 'nullable|numeric',
            'total_credits'             => 'nullable|numeric',
            'total_debits'              => 'nullable|numeric',
            'transaction_count'         => 'nullable|integer|min:0',
            'statement_period'          => 'nullable|string|max:120',
            'notes'                     => 'nullable|string|max:500',
        ]);

        $account = BusinessBankAccount::where('id', $validated['bank_account_id'])
            ->where('business_id', $business->id)
            ->firstOrFail();

        $previousBalance = (float) $account->opening_balance;
        $newBalance = round((float) $validated['statement_closing_balance'], 2);
        $difference = round($newBalance - $previousBalance, 2);

        $account->update([
            'opening_balance' => $newBalance,
            'notes'           => trim(($account->notes ? $account->notes . "\n" : '') . sprintf('[Reconciled %s: ₹%s]', now()->format('d-M-Y H:i'), number_format($newBalance, 2))),
        ]);

        \Illuminate\Support\Facades\DB::table('bank_reconciliations')->insert([
            'business_id'               => $business->id,
            'bank_account_id'           => $account->id,
            'statement_period'          => $validated['statement_period'] ?? now()->format('M Y'),
            'previous_balance'          => $previousBalance,
            'statement_closing_balance' => $newBalance,
            'difference'                => $difference,
            'total_credits'             => (float) ($validated['total_credits'] ?? 0),
            'total_debits'              => (float) ($validated['total_debits'] ?? 0),
            'transaction_count'         => (int) ($validated['transaction_count'] ?? 0),
            'notes'                     => $validated['notes'] ?? 'AI Statement Reconciliation',
            'reconciled_by'             => $user->id,
            'reconciled_at'             => now(),
            'created_at'                => now(),
            'updated_at'                => now(),
        ]);

        return back()->with('success', "Bank balance for {$account->bank_name} updated from ₹" . number_format($previousBalance, 2) . " to ₹" . number_format($newBalance, 2) . "!");
    }

    protected function ensureReconciliationSchema(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('bank_reconciliations')) {
            \Illuminate\Support\Facades\Schema::create('bank_reconciliations', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('bank_account_id')->index();
                $table->string('statement_period', 120)->nullable();
                $table->decimal('previous_balance', 15, 2)->default(0);
                $table->decimal('statement_closing_balance', 15, 2)->default(0);
                $table->decimal('difference', 15, 2)->default(0);
                $table->decimal('total_credits', 15, 2)->default(0);
                $table->decimal('total_debits', 15, 2)->default(0);
                $table->integer('transaction_count')->default(0);
                $table->string('notes', 500)->nullable();
                $table->unsignedBigInteger('reconciled_by')->nullable();
                $table->timestamp('reconciled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function callGeminiBankStatementParser(string $filePath, string $mimeType, string $apiKey): ?array
    {
        try {
            $base64 = base64_encode(file_get_contents($filePath));
            $prompt = <<<'PROMPT'
Read this bank statement and return ONLY valid JSON (no markdown) with exact keys:
{
  "bank_name": "string or empty",
  "account_number_last4": "string or empty",
  "statement_period": "e.g. 01-Nov-2026 to 24-Nov-2026",
  "opening_balance": 0.00,
  "closing_balance": 0.00,
  "total_credits": 0.00,
  "total_debits": 0.00,
  "transactions": [
    { "date": "YYYY-MM-DD", "description": "string", "type": "credit or debit", "amount": 0.00, "balance": 0.00 }
  ]
}
Include up to 30 most recent transactions. All numeric values must be plain floats without commas.
PROMPT;
            $models = ['gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.0-flash'];
            $endpoints = str_starts_with(trim($apiKey), 'AQ.')
                ? [
                    'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
                    'https://aiplatform.googleapis.com/v1/publishers/google/models/%s:generateContent?key=%s',
                ]
                : [
                    'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
                ];

            foreach ($endpoints as $epPattern) {
                foreach ($models as $model) {
                    $url = sprintf($epPattern, $model, urlencode(trim($apiKey)));
                    $response = \Illuminate\Support\Facades\Http::timeout(60)
                        ->withHeaders(['x-goog-api-key' => trim($apiKey)])
                        ->post($url, [
                        'contents' => [[
                            'role'  => 'user',
                            'parts' => [
                                ['text' => $prompt],
                                ['inlineData' => ['mimeType' => $mimeType, 'data' => $base64]],
                            ],
                        ]],
                        'generationConfig' => ['temperature' => 0.1],
                    ]);

                    if ($response->successful()) {
                        $text = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                        $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', $text));
                        if (preg_match('/\{.*\}/s', $clean, $jm)) {
                            $clean = $jm[0];
                        }
                        $decoded = json_decode($clean, true);
                        if (is_array($decoded)) {
                            return $decoded;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gemini Bank Statement AI notice: ' . $e->getMessage());
        }
        return null;
    }

    protected function extractPlainTextFromPdf(string $filePath): string
    {
        return app(\App\Services\LocalPdfTextExtractorService::class)->extractText($filePath);
    }

    protected function parseStatementTextHeuristic(string $text, string $filename): array
    {
        $opening = 0.0;
        $closing = 0.0;
        $credits = 0.0;
        $debits = 0.0;
        $transactions = [];

        if (preg_match('/opening\s*balance[^\d\-]*([\d,]+\.\d{2})/i', $text, $m)) {
            $opening = (float) str_replace(',', '', $m[1]);
        }
        if (preg_match('/closing\s*balance[^\d\-]*([\d,]+\.\d{2})/i', $text, $m)) {
            $closing = (float) str_replace(',', '', $m[1]);
        }

        // Parse CSV rows if comma-separated
        $lines = preg_split('/\r\n|\r|\n/', trim($text));
        foreach ($lines as $line) {
            if (substr_count($line, ',') >= 3) {
                $cols = str_getcsv($line);
                $nums = [];
                foreach ($cols as $c) {
                    $clean = str_replace([',', '₹', 'INR', ' '], '', trim($c));
                    if (is_numeric($clean)) {
                        $nums[] = (float) $clean;
                    }
                }
                if (count($nums) >= 1 && preg_match('/\d{2}[-\/]\d{2}[-\/]\d{2,4}/', $line, $dm)) {
                    $amt = $nums[0] ?? 0;
                    $bal = end($nums);
                    $isCr = stripos($line, 'cr') !== false || stripos($line, 'credit') !== false || stripos($line, 'deposit') !== false;
                    if ($isCr) { $credits += $amt; } else { $debits += $amt; }
                    $closing = $bal;
                    if (count($transactions) < 30) {
                        $transactions[] = [
                            'date'        => $dm[0],
                            'description' => substr(trim($cols[1] ?? $cols[0] ?? 'Transaction'), 0, 80),
                            'type'        => $isCr ? 'credit' : 'debit',
                            'amount'      => $amt,
                            'balance'     => $bal,
                        ];
                    }
                }
            }
        }

        if ($closing == 0.0 && preg_match_all('/([\d,]+\.\d{2})/', $text, $allNums) && !empty($allNums[1])) {
            $last = end($allNums[1]);
            $closing = (float) str_replace(',', '', $last);
        }

        return [
            'bank_name'            => pathinfo($filename, PATHINFO_FILENAME),
            'account_number_last4' => '',
            'statement_period'     => now()->format('M Y'),
            'opening_balance'      => round($opening, 2),
            'closing_balance'      => round($closing, 2),
            'total_credits'        => round($credits, 2),
            'total_debits'         => round($debits, 2),
            'transactions'         => $transactions,
        ];
    }
}
