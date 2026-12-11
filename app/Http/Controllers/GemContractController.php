<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\Unit;
use App\Services\GstCalculationAndReportService;
use App\Services\InvoiceLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GemContractController extends Controller
{
    public function __construct(
        protected InvoiceLifecycleService $invoiceService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $this->ensureSchema();

        $contracts = DB::table('gem_contracts')
            ->where('business_id', $business->id)
            ->orderByDesc('id')
            ->get();

        $parties = Party::where('business_id', $business->id)
            ->where('party_type', 'client')
            ->orderBy('name')
            ->get();

        $products = Product::with('primaryUnit')
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        $units = Unit::where('business_id', $business->id)->orderBy('short_name')->get();

        return view('gem-contracts.index', compact('business', 'contracts', 'parties', 'products', 'units'));
    }

    /**
     * AI Extract GeM Contract PDF / Image
     * POST /gem-contracts/ai-extract
     */
    public function aiExtract(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $request->validate([
            'contract_file'      => 'required_without_all:extracted_text_b64,extracted_text|nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:25600',
            'extracted_text_b64' => 'nullable|string',
            'extracted_text'     => 'nullable|string',
            'file_name'          => 'nullable|string|max:255',
        ]);

        $file = $request->file('contract_file');
        $ext = $file ? strtolower($file->getClientOriginalExtension()) : 'pdf';
        $mime = $file ? ($file->getMimeType() ?: 'application/pdf') : 'application/pdf';
        $fileName = $file ? $file->getClientOriginalName() : (string) $request->input('file_name', 'gem-contract.pdf');

        $browserText = '';
        if ($request->filled('extracted_text_b64')) {
            $decoded = base64_decode((string) $request->input('extracted_text_b64'), true);
            if ($decoded !== false) {
                $browserText = trim($decoded);
            }
        }
        if ($browserText === '' && $request->filled('extracted_text')) {
            $browserText = trim((string) $request->input('extracted_text'));
        }

        $aiErrors = [];

        // 1. PRIORITY #1: OpenAI (gpt-4o-mini / gpt-4o) if OPENAI_API_KEY is configured and file was uploaded
        $openAiKey = $this->resolveEnvKey('OPENAI_API_KEY', 'services.openai.api_key');
        if ($openAiKey !== '' && $file) {
            $openAiErr = null;
            $openAiData = $this->callOpenAiGemParser($file->getRealPath(), $mime, $ext, $openAiKey, $openAiErr);
            if ($openAiData && (!empty($openAiData['contract_number']) || !empty($openAiData['buyer_organization']) || !empty($openAiData['product_name']))) {
                return response()->json([
                    'success' => true,
                    'source'  => 'openai',
                    'message' => 'GeM Contract extracted by OpenAI! Review fields and click Save & Map.',
                    'data'    => $openAiData,
                ]);
            }
            if ($openAiErr) {
                $aiErrors[] = 'OpenAI: ' . $openAiErr;
            }
        }

        // 2. PRIORITY #2: Gemini Vision/Document AI if GEMINI_API_KEY is configured and file was uploaded
        $geminiKey = $this->resolveGeminiApiKey();
        $aiError = null;
        if ($geminiKey !== '' && $file) {
            $aiData = $this->callGeminiGemParser($file->getRealPath(), $mime, $geminiKey, $aiError);
            if ($aiData && (!empty($aiData['contract_number']) || !empty($aiData['buyer_organization']) || !empty($aiData['product_name']))) {
                return response()->json([
                    'success' => true,
                    'source'  => 'gemini_ai',
                    'message' => 'GeM Contract extracted by Gemini AI! Review fields and click Save & Map.',
                    'data'    => $aiData,
                ]);
            }
            if ($aiError) {
                $aiErrors[] = 'Gemini: ' . $aiError;
            }
        }

        // 3. Local PDF.js extracted text -> LocalPdfTextExtractorService -> GeM Heuristic Parser
        $rawText = $browserText;
        if (strlen($rawText) < 30 && $file && $ext === 'pdf') {
            $rawText = $this->extractPlainTextFromPdf($file->getRealPath());
        }

        $parsed = $this->parseGemContractHeuristic($rawText, $fileName);
        $combinedErr = implode(' | ', $aiErrors);

        return response()->json([
            'success' => true,
            'source'  => 'gem_pdf_extractor',
            'message' => strlen(trim($rawText)) > 20
                ? 'GeM Contract PDF extracted locally! Please verify the auto-filled fields before saving.'
                : ($combinedErr !== ''
                    ? "AI notice ({$combinedErr}) and local PDF text could not be read. Please fill fields manually."
                    : 'Could not extract readable text from this scanned PDF/image. Please fill or edit the fields below.'),
            'data'    => $parsed,
        ]);
    }

    /**
     * Save GeM Contract & Map Buyer -> Client (Party) and Product/Unit/GST -> Inventory (Product)
     * POST /gem-contracts
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $this->ensureSchema();

        $validated = $request->validate([
            'contract_number'    => 'required|string|max:100',
            'contract_date'      => 'required|date',
            'buyer_organization' => 'required|string|max:255',
            'buyer_address'      => 'nullable|string|max:1000',
            'buyer_gstin'        => 'nullable|string|max:20',
            'amount'             => 'required|numeric|min:0',
            'product_name'       => 'required|string|max:255',
            'hsn_sac_code'       => 'nullable|string|max:20',
            'quantity'           => 'required|numeric|min:0.001',
            'unit'               => 'required|string|max:30',
            'unit_price'         => 'required|numeric|min:0',
            'gst_rate'           => 'required|numeric|min:0|max:40',
            'gst_included'       => 'nullable|boolean',
            'party_id'           => 'nullable|exists:parties,id',
            'product_id'         => 'nullable|exists:products,id',
            'notes'              => 'nullable|string|max:1000',
        ]);

        // 1. Map Buyer Organization & Address to Client (Party)
        $party = null;
        if (!empty($validated['party_id'])) {
            $party = Party::where('id', $validated['party_id'])
                ->where('business_id', $business->id)
                ->first();
        }

        if (!$party) {
            $orgName = trim($validated['buyer_organization']);
            $gstin = strtoupper(trim($validated['buyer_gstin'] ?? ''));

            $party = Party::where('business_id', $business->id)
                ->where('party_type', 'client')
                ->where('name', $orgName)
                ->first();

            if (!$party) {
                $count = Party::where('business_id', $business->id)->count() + 1;
                $stateCode = !empty($gstin) && strlen($gstin) >= 2 ? substr($gstin, 0, 2) : ($business->state_code ?? '27');
                $stateName = GstCalculationAndReportService::GST_STATES[$stateCode] ?? ($business->state_name ?? 'Maharashtra');

                $party = Party::create([
                    'business_id'           => $business->id,
                    'party_code'            => 'GEM-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT),
                    'party_type'            => 'client',
                    'name'                  => $orgName,
                    'company_name'          => $orgName,
                    'gst_registration_type' => !empty($gstin) ? 'registered_regular' : 'unregistered',
                    'gstin'                 => !empty($gstin) ? $gstin : null,
                    'billing_address'       => $validated['buyer_address'] ?? '',
                    'shipping_address'      => $validated['buyer_address'] ?? '',
                    'billing_state_code'    => $stateCode,
                    'billing_state_name'    => $stateName,
                    'shipping_state_code'   => $stateCode,
                    'shipping_state_name'   => $stateName,
                    'is_active'             => true,
                ]);
            } elseif (!empty($validated['buyer_address']) && empty($party->billing_address)) {
                $party->update([
                    'billing_address'  => $validated['buyer_address'],
                    'shipping_address' => $validated['buyer_address'],
                ]);
            }
        }

        // 2. Map Unit & Product with Unit Amount + GST to Inventory (Unit + Product)
        $unitShort = strtoupper(trim($validated['unit']));
        $unitObj = Unit::firstOrCreate(
            ['business_id' => $business->id, 'short_name' => $unitShort],
            ['name' => $unitShort, 'uqc_code' => substr($unitShort, 0, 3), 'allow_decimal' => false]
        );

        $gstRate = (float) $validated['gst_rate'];
        $rawUnitPrice = (float) $validated['unit_price'];
        $gstIncluded = $request->boolean('gst_included', true);
        // Store tax-exclusive base unit price on inventory so GST calculation yields the exact GeM total
        $baseUnitPrice = ($gstIncluded && $gstRate > 0)
            ? round($rawUnitPrice / (1 + ($gstRate / 100)), 2)
            : round($rawUnitPrice, 2);

        $product = null;
        if (!empty($validated['product_id'])) {
            $product = Product::where('id', $validated['product_id'])
                ->where('business_id', $business->id)
                ->first();
        }

        if (!$product) {
            $prodName = trim($validated['product_name']);
            $product = Product::where('business_id', $business->id)
                ->where('name', $prodName)
                ->first();

            if (!$product) {
                $defaultGroup = ProductGroup::firstOrCreate(
                    ['business_id' => $business->id, 'name' => 'GeM Contract Items'],
                    ['default_gst_rate' => $gstRate, 'default_hsn_code' => $validated['hsn_sac_code'] ?: '9999']
                );
                $prodCount = Product::where('business_id', $business->id)->count() + 1;

                $product = Product::create([
                    'business_id'     => $business->id,
                    'product_group_id'=> $defaultGroup->id,
                    'primary_unit_id' => $unitObj->id,
                    'item_type'       => 'product',
                    'sku'             => 'GEM-SKU-' . str_pad((string) $prodCount, 4, '0', STR_PAD_LEFT),
                    'name'            => $prodName,
                    'hsn_sac_code'    => $validated['hsn_sac_code'] ?: '9999',
                    'gst_rate'        => $gstRate,
                    'sales_price'     => $baseUnitPrice,
                    'purchase_price'  => round($baseUnitPrice * 0.8, 2),
                    'current_stock'   => 0,
                    'is_active'       => true,
                ]);
            }
        }

        // 3. Save GeM Contract
        DB::table('gem_contracts')->insert([
            'business_id'        => $business->id,
            'party_id'           => $party->id,
            'product_id'         => $product->id,
            'contract_number'    => trim($validated['contract_number']),
            'contract_date'      => $validated['contract_date'],
            'buyer_organization' => trim($validated['buyer_organization']),
            'buyer_address'      => $validated['buyer_address'] ?? '',
            'buyer_gstin'        => strtoupper(trim($validated['buyer_gstin'] ?? '')),
            'product_name'       => trim($validated['product_name']),
            'hsn_sac_code'       => $validated['hsn_sac_code'] ?: ($product->hsn_sac_code ?? '9999'),
            'quantity'           => (float) $validated['quantity'],
            'unit'               => $unitObj->short_name,
            'unit_price'         => $rawUnitPrice,
            'gst_rate'           => $gstRate,
            'gst_included'       => $gstIncluded ? 1 : 0,
            'total_amount'       => (float) $validated['amount'],
            'status'             => 'mapped',
            'notes'              => $validated['notes'] ?? null,
            'created_by'         => $user->id,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return back()->with('success', "GeM Contract #{$validated['contract_number']} saved & mapped to Client ({$party->name}) and Inventory ({$product->name})!");
    }

    /**
     * 1-Click Convert GeM Contract to Proforma Invoice or Sales Invoice
     * POST /gem-contracts/{id}/convert
     */
    public function convertToInvoice(Request $request, int $id)
    {
        $user = $request->user();
        $business = $user->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $contract = DB::table('gem_contracts')
            ->where('id', $id)
            ->where('business_id', $business->id)
            ->first();
        abort_if(!$contract, 404, 'GeM Contract not found.');

        $targetType = $request->input('target_type') === 'proforma_invoice' ? 'proforma_invoice' : 'sales_invoice';

        $party = Party::where('business_id', $business->id)->findOrFail($contract->party_id);
        $product = Product::where('business_id', $business->id)->findOrFail($contract->product_id);
        $unit = Unit::where('business_id', $business->id)->where('short_name', $contract->unit)->first()
            ?? Unit::find($product->primary_unit_id);

        $gstRate = (float) $contract->gst_rate;
        $rawPrice = (float) $contract->unit_price;
        $basePrice = ($contract->gst_included && $gstRate > 0)
            ? round($rawPrice / (1 + ($gstRate / 100)), 2)
            : round($rawPrice, 2);

        $invoice = $this->invoiceService->createDocument($business, [
            'document_type'              => $targetType,
            'party_id'                   => $party->id,
            'reference_number'           => $contract->contract_number,
            'po_number'                  => $contract->contract_number,
            'po_date'                    => $contract->contract_date,
            'document_date'              => now()->toDateString(),
            'place_of_supply_state_code' => $party->billing_state_code ?: ($business->state_code ?? '27'),
            'billing_address'            => $contract->buyer_address ?: $party->billing_address,
            'shipping_address'           => $contract->buyer_address ?: $party->shipping_address,
            'notes'                      => "Generated from GeM Contract #{$contract->contract_number} (Dated: {$contract->contract_date})",
            'created_by'                 => $user->id,
            'items'                      => [[
                'product_id'       => $product->id,
                'unit_id'          => $unit->id,
                'quantity'         => (float) $contract->quantity,
                'unit_price'       => $basePrice,
                'discount_percent' => 0,
                'gst_rate'         => $gstRate,
                'cess_rate'        => 0,
                'description'      => $contract->product_name,
            ]],
        ]);

        DB::table('gem_contracts')->where('id', $contract->id)->update([
            'invoice_id' => $invoice->id,
            'status'     => $targetType === 'proforma_invoice' ? 'converted_proforma' : 'converted_sales',
            'updated_at' => now(),
        ]);

        return redirect()->route('invoices.show', $invoice->id)
            ->with('success', "GeM Contract #{$contract->contract_number} converted to {$invoice->document_type_label} #{$invoice->document_number}!");
    }

    public function destroy(Request $request, int $id)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403);

        DB::table('gem_contracts')->where('id', $id)->where('business_id', $business->id)->delete();
        return back()->with('success', 'GeM Contract deleted.');
    }

    protected function ensureSchema(): void
    {
        if (!Schema::hasTable('gem_contracts')) {
            Schema::create('gem_contracts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id')->index();
                $table->unsignedBigInteger('party_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->unsignedBigInteger('invoice_id')->nullable()->index();
                $table->string('contract_number', 100);
                $table->date('contract_date')->nullable();
                $table->string('buyer_organization', 255);
                $table->text('buyer_address')->nullable();
                $table->string('buyer_gstin', 20)->nullable();
                $table->string('product_name', 255);
                $table->string('hsn_sac_code', 20)->nullable();
                $table->decimal('quantity', 12, 3)->default(1);
                $table->string('unit', 30)->default('PCS');
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('gst_rate', 5, 2)->default(18);
                $table->boolean('gst_included')->default(true);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status', 40)->default('mapped');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function resolveEnvKey(string $envName, ?string $configKey = null): string
    {
        $key = trim((string) (($configKey ? config($configKey) : null) ?: env($envName) ?: getenv($envName) ?: ''));
        if ($key !== '') {
            return $key;
        }
        $envPath = base_path('.env');
        if (is_file($envPath) && is_readable($envPath)) {
            $contents = file_get_contents($envPath) ?: '';
            if (preg_match('/^' . preg_quote($envName, '/') . '\s*=\s*["\']?([^"\'\r\n#]+)["\']?/m', $contents, $m)) {
                return trim($m[1]);
            }
        }
        return '';
    }

    protected function resolveGeminiApiKey(): string
    {
        return $this->resolveEnvKey('GEMINI_API_KEY', 'services.gemini.api_key');
    }

    protected function callOpenAiGemParser(string $filePath, string $mimeType, string $ext, string $apiKey, ?string &$lastError = null): ?array
    {
        $prompt = <<<'PROMPT'
Extract details from this Government e-Marketplace (GeM) Contract document and return ONLY valid JSON (no markdown) with exact keys:
{
  "contract_number": "e.g. GEMC-5116877...",
  "contract_date": "YYYY-MM-DD",
  "buyer_organization": "Organisation / Ministry / Department Name (not Seller)",
  "buyer_address": "Full Buyer / Consignee Office Address (not Seller Address)",
  "buyer_gstin": "15-char Buyer GSTIN if present else empty string",
  "product_name": "Item / Product / Service Name",
  "hsn_sac_code": "HSN/SAC if present else 9999",
  "quantity": 1,
  "unit": "PCS or PIECES or NOS or SET or KG etc.",
  "unit_price": 0.00,
  "gst_rate": 18,
  "amount": 0.00
}
All numeric values must be plain floats without commas.
PROMPT;

        try {
            // A. If Image -> OpenAI Chat Completions Vision
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $base64 = base64_encode(file_get_contents($filePath));
                $res = Http::timeout(60)
                    ->withToken($apiKey)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model'           => 'gpt-4o-mini',
                        'temperature'     => 0.1,
                        'response_format' => ['type' => 'json_object'],
                        'messages'        => [[
                            'role'    => 'user',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                ['type' => 'image_url', 'image_url' => ['url' => "data:{$mimeType};base64,{$base64}"]],
                            ],
                        ]],
                    ]);

                if ($res->successful()) {
                    $decoded = json_decode((string) data_get($res->json(), 'choices.0.message.content', ''), true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                } else {
                    $lastError = 'HTTP ' . $res->status() . ': ' . substr((string) data_get($res->json(), 'error.message', $res->body()), 0, 120);
                }
                return null;
            }

            // B. If PDF -> First try OpenAI Responses API with native PDF input_file (handles both text and scanned PDFs!)
            $base64 = base64_encode(file_get_contents($filePath));
            $respApi = Http::timeout(60)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => 'gpt-4o-mini',
                    'input' => [[
                        'role'    => 'user',
                        'content' => [
                            [
                                'type'      => 'input_file',
                                'filename'  => basename($filePath) . '.pdf',
                                'file_data' => "data:application/pdf;base64,{$base64}",
                            ],
                            ['type' => 'input_text', 'text' => $prompt],
                        ],
                    ]],
                ]);

            if ($respApi->successful()) {
                $outText = (string) (data_get($respApi->json(), 'output_text') ?: data_get($respApi->json(), 'output.0.content.0.text', ''));
                $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', $outText));
                if (preg_match('/\{.*\}/s', $clean, $jm)) {
                    $clean = $jm[0];
                }
                $decoded = json_decode($clean, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            } else {
                $lastError = 'HTTP ' . $respApi->status() . ': ' . substr((string) data_get($respApi->json(), 'error.message', $respApi->body()), 0, 120);
            }

            // C. Fallback: Extract PDF text and send to OpenAI Chat Completions
            $pdfText = $this->extractPlainTextFromPdf($filePath);
            if (strlen(trim($pdfText)) >= 40) {
                $chatRes = Http::timeout(45)
                    ->withToken($apiKey)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model'           => 'gpt-4o-mini',
                        'temperature'     => 0.1,
                        'response_format' => ['type' => 'json_object'],
                        'messages'        => [
                            ['role' => 'system', 'content' => 'You are an expert Indian GeM Contract parser.'],
                            ['role' => 'user', 'content' => $prompt . "\n\nDOCUMENT TEXT:\n" . substr($pdfText, 0, 15000)],
                        ],
                    ]);

                if ($chatRes->successful()) {
                    $decoded = json_decode((string) data_get($chatRes->json(), 'choices.0.message.content', ''), true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                } else {
                    $lastError = 'HTTP ' . $chatRes->status() . ': ' . substr((string) data_get($chatRes->json(), 'error.message', $chatRes->body()), 0, 120);
                }
            }
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
            Log::warning('OpenAI GeM Contract parser notice: ' . $e->getMessage());
        }

        return null;
    }

    protected function callGeminiGemParser(string $filePath, string $mimeType, string $apiKey, ?string &$lastError = null): ?array
    {
        try {
            $base64 = base64_encode(file_get_contents($filePath));
            $prompt = <<<'PROMPT'
Extract details from this Government e-Marketplace (GeM) Contract PDF/Image and return ONLY valid JSON (no markdown) with exact keys:
{
  "contract_number": "e.g. GEMC-5116877...",
  "contract_date": "YYYY-MM-DD",
  "buyer_organization": "Organisation / Ministry / Department Name",
  "buyer_address": "Full Buyer Office / Consignee Address",
  "buyer_gstin": "15-char GSTIN if present else empty string",
  "product_name": "Item / Product / Service Name",
  "hsn_sac_code": "HSN/SAC if present else 9999",
  "quantity": 1,
  "unit": "PCS or NOS or SET or KG etc.",
  "unit_price": 0.00,
  "gst_rate": 18,
  "amount": 0.00
}
All numeric values must be plain floats without commas.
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

            $errors = [];
            foreach ($endpoints as $epPattern) {
                foreach ($models as $model) {
                    $url = sprintf($epPattern, $model, urlencode(trim($apiKey)));
                    $response = Http::timeout(60)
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
                    } else {
                        $errMsg = $model . ' (' . $response->status() . '): ' . substr((string) data_get($response->json(), 'error.message', $response->body()), 0, 100);
                        $errors[] = $errMsg;
                        Log::warning('Gemini GeM Contract API failed: ' . $errMsg);
                    }
                }
            }
            if (!empty($errors)) {
                $lastError = implode(' | ', array_slice($errors, 0, 2));
            }
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
            Log::warning('Gemini GeM Contract AI notice: ' . $e->getMessage());
        }
        return null;
    }

    protected function extractPlainTextFromPdf(string $filePath): string
    {
        return app(\App\Services\LocalPdfTextExtractorService::class)->extractText($filePath);
    }

    protected function parseGemContractHeuristic(string $text, string $filename): array
    {
        $cleanText = preg_replace('/[ \t]+/', ' ', $text);

        $contractNo = '';
        if (preg_match('/(GEMC[-\s]?\d{8,20})/i', $cleanText, $m)) {
            $contractNo = strtoupper(str_replace(' ', '', $m[1]));
        } elseif (preg_match('/(GEMC[-_]?\d{8,20})/i', $filename, $m)) {
            $contractNo = strtoupper(str_replace('_', '-', $m[1]));
        } elseif (preg_match('/Contract\s*No\.?\s*[:\-]?\s*([A-Z0-9\-\/]{5,35})/i', $cleanText, $m)) {
            $contractNo = trim($m[1]);
        } else {
            $contractNo = 'GEMC-' . date('Ymd') . '-' . rand(100, 999);
        }

        $contractDate = date('Y-m-d');
        if (preg_match('/(?:Contract\s*Date|Generated\s*Date)\s*[:\-]?\s*(\d{1,2}[-\/][A-Za-z0-9]{2,9}[-\/]\d{2,4})/i', $cleanText, $m)) {
            try {
                $contractDate = \Carbon\Carbon::parse($m[1])->format('Y-m-d');
            } catch (\Throwable $e) {}
        } elseif (preg_match('/-(\d{2})(\d{2})(20\d{2})(?:-|\.)/', $filename, $fm)) {
            $contractDate = "{$fm[3]}-{$fm[2]}-{$fm[1]}";
        }

        $buyerOrg = 'Government Buyer Organization';
        if (preg_match('/Organisation\s*Name\s*[:\-]\s*([^\n\r]{3,140})/i', $cleanText, $m)) {
            $cand = trim($m[1]);
            if (stripos($cand, 'PSU') === false && stripos($cand, 'notarized') === false) {
                $buyerOrg = $cand;
            }
        } elseif (preg_match('/Department\s*[:\-]\s*([^\n\r]{3,140})/i', $cleanText, $m)) {
            $buyerOrg = trim($m[1]);
        }

        // Scope Buyer Details section so we don't accidentally pick Seller Address, Seller GSTIN, or ATC Clauses
        $buyerSection = '';
        if (preg_match('/Buyer\s*Details(.*?)(?:Financial\s*Approval|Paying\s*Authority|Seller\s*Details)/is', $cleanText, $sec)) {
            $buyerSection = $sec[1];
        }

        $buyerAddr = '';
        if ($buyerSection !== '' && preg_match('/Address\s*[:\-]?\s*(.+?)(?=\n\s*(?:Financial|Paying|Seller|Role|IFD)|$)/is', $buyerSection, $m)) {
            $buyerAddr = trim(preg_replace('/\s+/', ' ', $m[1]));
        } elseif (preg_match('/(?:Consignee\s*Address|Buyer\s*Address)\s*[:\-]\s*([^\n\r]{8,220})/i', $cleanText, $m)) {
            $buyerAddr = trim($m[1]);
        }

        $buyerGstin = '';
        if (preg_match('/GSTIN\s*[:\-]?\s*(\d{2}[A-Z]{5}\d{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1})/i', $buyerSection, $m)) {
            $buyerGstin = strtoupper($m[1]);
        }

        $productName = pathinfo($filename, PATHINFO_FILENAME);
        if (preg_match('/Product\s*Name\s*[:\-]?\s*([^\n\r]{3,160})/i', $cleanText, $m)) {
            $productName = trim($m[1]);
        } elseif (preg_match('/Item\s*Description\s*[:\-]?\s*([^\n\r]{3,160})/i', $cleanText, $m)) {
            $productName = trim($m[1]);
        }

        $qty = 1.0;
        $unit = 'PCS';
        $unitPrice = 0.0;
        $amount = 0.0;

        // Match GeM Product Table Row: "12,000 pieces 492.35 NA 5,908,200"
        if (preg_match('/([\d,]+(?:\.\d+)?)\s+(pieces|piece|pcs|nos|no|set|sets|kg|kgs|box|boxes|units|unit|pair|pairs|mtr|meter|ltr|litre|pack|packs)\s+([\d,]+(?:\.\d+)?)\s+(?:NA|[\d,\.%]+)\s+([\d,]+(?:\.\d+)?)/i', $cleanText, $row)) {
            $qty = (float) str_replace(',', '', $row[1]);
            $unit = strtoupper(trim($row[2]));
            $unitPrice = (float) str_replace(',', '', $row[3]);
            $amount = (float) str_replace(',', '', $row[4]);
        } else {
            if (preg_match('/(?:Ordered\s*Quantity|Total\s*Quantity|Quantity)\s*[:\-]?\s*([\d,]+(?:\.\d+)?)/i', $cleanText, $m)) {
                $qty = (float) str_replace(',', '', $m[1]);
            }
            if (preg_match('/(?:Unit\s*of\s*Measure|UOM|Unit)\s*[:\-]?\s*([A-Za-z]{2,12})/i', $cleanText, $m)) {
                $unit = strtoupper(trim($m[1]));
            }
            if (preg_match('/(?:Total\s*Order\s*Value|Total\s*Contract\s*Value|Total\s*Value|Grand\s*Total)\s*(?:\([^\)]*\))?\s*[:\-]?\s*(?:INR|Rs\.?|₹)?\s*([\d,]+(?:\.\d+)?)/i', $cleanText, $m)) {
                $amount = (float) str_replace(',', '', $m[1]);
            }
            if (preg_match('/(?:Unit\s*Price|Rate\s*per\s*unit)\s*(?:\([^\)]*\))?\s*[:\-]?\s*(?:INR|Rs\.?|₹)?\s*([\d,]+(?:\.\d+)?)/i', $cleanText, $m)) {
                $unitPrice = (float) str_replace(',', '', $m[1]);
            } elseif ($amount > 0 && $qty > 0) {
                $unitPrice = round($amount / $qty, 2);
            }
        }

        if ($amount <= 0 && $unitPrice > 0 && $qty > 0) {
            $amount = round($unitPrice * $qty, 2);
        }

        $gstRate = 18;
        if (preg_match('/GST\s*[:\-@]?\s*(\d{1,2})\s*%/i', $cleanText, $m)) {
            $gstRate = (float) $m[1];
        }

        return [
            'contract_number'    => $contractNo,
            'contract_date'      => $contractDate,
            'buyer_organization' => $buyerOrg,
            'buyer_address'      => $buyerAddr,
            'buyer_gstin'        => $buyerGstin,
            'product_name'       => $productName,
            'hsn_sac_code'       => '9999',
            'quantity'           => $qty,
            'unit'               => $unit,
            'unit_price'         => $unitPrice,
            'gst_rate'           => $gstRate,
            'amount'             => $amount,
        ];
    }
}
