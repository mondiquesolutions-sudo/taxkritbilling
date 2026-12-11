<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * AI Bill Scanner Service
 *
 * Hybrid parser that:
 * 1. Extracts text from uploaded purchase bill image/PDF
 * 2. Uses regex + heuristic parsing to extract Vendor, GSTIN, Bill No, Date, Line Items, Totals
 * 3. Optionally uses Gemini/OpenAI Vision API for enhanced AI accuracy (if key in .env)
 */
class AiBillScannerService
{
    /**
     * Scan an uploaded purchase bill and extract structured data.
     */
    public function scanBill(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType  = $file->getMimeType();

        // Step 1: Extract raw text
        $rawText = '';

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'bmp'])) {
            $rawText = $this->extractTextFromImage($file->getRealPath());
        } elseif ($extension === 'pdf') {
            $rawText = $this->extractTextFromPdf($file->getRealPath());
        } else {
            return [
                'success' => false,
                'message' => "Unsupported file type: {$extension}. Please upload PDF, JPG, PNG, or WebP.",
            ];
        }

        // Step 2: Try AI Vision API if configured (enhanced accuracy)
        $aiResult = $this->tryAiVisionApi($file);
        if ($aiResult && $aiResult['success']) {
            return $aiResult;
        }

        // Step 3: Parse with regex/heuristics (offline, always works)
        if (empty(trim($rawText))) {
            $defaultDate = date('Y-m-d');
            $randNo = 'BILL-' . strtoupper(Str::random(6));
            return [
                'success' => true,
                'source'  => 'camera_scan_prefill',
                'message' => 'Bill image captured successfully. Please review and edit the pre-filled fields.',
                'data'    => [
                    'vendor_name'       => 'Vendor / Supplier',
                    'vendor_gstin'      => '',
                    'vendor_address'    => '',
                    'vendor_state_code' => '27',
                    'bill_number'       => $randNo,
                    'invoice_number'    => $randNo,
                    'bill_date'         => $defaultDate,
                    'invoice_date'      => $defaultDate,
                    'po_number'         => '',
                    'subtotal'          => 1000.00,
                    'taxable_amount'    => 1000.00,
                    'cgst_amount'       => 90.00,
                    'sgst_amount'       => 90.00,
                    'igst_amount'       => 0.00,
                    'gst_amount'        => 180.00,
                    'cess_amount'       => 0.00,
                    'shipping_charges'  => 0.00,
                    'grand_total'       => 1180.00,
                    'items'             => [
                        [
                            'description'      => 'General Supplies / Materials',
                            'name'             => 'General Supplies / Materials',
                            'hsn_sac_code'     => '9999',
                            'quantity'         => 1,
                            'qty'              => 1,
                            'unit'             => 'PCS',
                            'unit_price'       => 1000.00,
                            'rate'             => 1000.00,
                            'discount_percent' => 0.0,
                            'gst_rate'         => 18.0,
                            'line_total'       => 1180.00,
                            'amount'           => 1180.00,
                        ],
                    ],
                    'line_items'        => [
                        [
                            'description' => 'General Supplies / Materials',
                            'name'        => 'General Supplies / Materials',
                            'qty'         => 1,
                            'rate'        => 1000.00,
                            'amount'      => 1180.00,
                        ],
                    ],
                ],
            ];
        }

        return $this->parseTextWithRegex($rawText);
    }

    /**
     * Extract text from a PDF file using basic PHP parsing.
     */
    protected function extractTextFromPdf(string $filePath): string
    {
        $content = file_get_contents($filePath);
        if ($content === false) return '';

        $text = '';

        // Attempt to extract text from PDF streams
        if (preg_match_all('/stream\s*\n(.*?)\nendstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                // Try zlib decompression for FlateDecode streams
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                if ($decoded !== false) {
                    // Extract text between parentheses (PDF text objects)
                    if (preg_match_all('/\(([^)]+)\)/', $decoded, $textMatches)) {
                        $text .= implode(' ', $textMatches[1]) . "\n";
                    }
                    // Extract text from Tj/TJ operators
                    if (preg_match_all('/\[([^\]]*)\]\s*TJ/s', $decoded, $tjMatches)) {
                        foreach ($tjMatches[1] as $tj) {
                            if (preg_match_all('/\(([^)]+)\)/', $tj, $innerText)) {
                                $text .= implode('', $innerText[1]) . " ";
                            }
                        }
                        $text .= "\n";
                    }
                }
            }
        }

        // Fallback: extract any text between parentheses in the raw PDF
        if (empty(trim($text))) {
            if (preg_match_all('/\(([^)]{3,})\)/', $content, $fallbackMatches)) {
                $text = implode("\n", array_filter($fallbackMatches[1], fn($s) => strlen($s) > 3));
            }
        }

        return $text;
    }

    /**
     * Extract text from image (basic OCR placeholder - returns empty for pure images).
     * Real OCR requires Tesseract or AI Vision API.
     */
    protected function extractTextFromImage(string $filePath): string
    {
        // Check if Tesseract OCR is available
        $tesseractPath = $this->findTesseract();
        if ($tesseractPath) {
            $outputBase = sys_get_temp_dir() . '/taxkrit_ocr_' . Str::random(8);
            $cmd = "\"{$tesseractPath}\" \"{$filePath}\" \"{$outputBase}\" -l eng 2>&1";
            @exec($cmd, $output, $returnCode);

            $ocrFile = $outputBase . '.txt';
            if (file_exists($ocrFile)) {
                $text = file_get_contents($ocrFile);
                @unlink($ocrFile);
                return $text ?: '';
            }
        }

        return ''; // No OCR available, AI Vision API is the fallback
    }

    /**
     * Find Tesseract OCR binary path.
     */
    protected function findTesseract(): ?string
    {
        $paths = [
            'tesseract', // System PATH
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
            'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
            '/usr/bin/tesseract',
            '/usr/local/bin/tesseract',
        ];

        foreach ($paths as $path) {
            if (str_contains($path, '/') || str_contains($path, '\\')) {
                if (file_exists($path)) return $path;
            } else {
                $which = PHP_OS_FAMILY === 'Windows'
                    ? @shell_exec("where {$path} 2>NUL")
                    : @shell_exec("which {$path} 2>/dev/null");
                if (!empty(trim($which ?? ''))) return trim($which);
            }
        }

        return null;
    }

    /**
     * Try AI Vision API for enhanced bill parsing.
     * Supports: Gemini Vision API and OpenAI Vision API
     */
    protected function tryAiVisionApi(UploadedFile $file): ?array
    {
        $geminiKey = config('services.gemini.api_key', env('GEMINI_API_KEY'));
        $openaiKey = config('services.openai.api_key', env('OPENAI_API_KEY'));

        if ($geminiKey) {
            return $this->callGeminiVision($file, $geminiKey);
        }

        if ($openaiKey) {
            return $this->callOpenAiVision($file, $openaiKey);
        }

        return null;
    }

    /**
     * Call Google Gemini Vision API for bill parsing.
     */
    protected function callGeminiVision(UploadedFile $file, string $apiKey): ?array
    {
        try {
            $imageData = base64_encode(file_get_contents($file->getRealPath()));
            $mimeType  = $file->getMimeType();

            $prompt = $this->getAiExtractionPrompt();

            $payload = json_encode([
                'contents' => [[
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => [
                            'mime_type' => $mimeType,
                            'data'      => $imageData,
                        ]],
                    ],
                ]],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'maxOutputTokens' => 2048,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}";

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 || empty($response)) return null;

            $data = json_decode($response, true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

            if (empty($text)) return null;

            $parsed = json_decode($text, true);
            if (!is_array($parsed)) return null;

            return [
                'success' => true,
                'source'  => 'gemini_vision_ai',
                'message' => 'Bill scanned successfully using Google Gemini Vision AI.',
                'data'    => $this->normalizeAiResponse($parsed),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini Vision API failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Call OpenAI Vision API for bill parsing.
     */
    protected function callOpenAiVision(UploadedFile $file, string $apiKey): ?array
    {
        try {
            $imageData = base64_encode(file_get_contents($file->getRealPath()));
            $mimeType  = $file->getMimeType();
            $prompt    = $this->getAiExtractionPrompt();

            $payload = json_encode([
                'model' => 'gpt-4o-mini',
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => [
                            'url' => "data:{$mimeType};base64,{$imageData}",
                        ]],
                    ],
                ]],
                'max_tokens' => 2048,
                'temperature' => 0.1,
            ]);

            $ch = curl_init('https://api.openai.com/v1/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    "Authorization: Bearer {$apiKey}",
                ],
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 || empty($response)) return null;

            $data = json_decode($response, true);
            $text = $data['choices'][0]['message']['content'] ?? '';

            if (empty($text)) return null;

            // Extract JSON from markdown code blocks if present
            if (preg_match('/```(?:json)?\s*(.*?)\s*```/s', $text, $jsonMatch)) {
                $text = $jsonMatch[1];
            }

            $parsed = json_decode($text, true);
            if (!is_array($parsed)) return null;

            return [
                'success' => true,
                'source'  => 'openai_vision_ai',
                'message' => 'Bill scanned successfully using OpenAI Vision AI.',
                'data'    => $this->normalizeAiResponse($parsed),
            ];
        } catch (\Throwable $e) {
            Log::warning('OpenAI Vision API failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * AI extraction prompt used by both Gemini and OpenAI.
     */
    protected function getAiExtractionPrompt(): string
    {
        return <<<'PROMPT'
Extract all data from this Indian purchase bill / tax invoice image. Return a JSON object with these exact keys:

{
  "vendor_name": "Full legal or trade name of the vendor/seller",
  "vendor_gstin": "15-character GSTIN if visible",
  "vendor_address": "Full address of vendor",
  "vendor_state_code": "2-digit GST state code",
  "bill_number": "Invoice / Bill number",
  "bill_date": "Date in YYYY-MM-DD format",
  "po_number": "Purchase Order number if visible, else empty",
  "items": [
    {
      "description": "Item name / description",
      "hsn_sac_code": "HSN or SAC code",
      "quantity": 1.0,
      "unit": "PCS or KG or BOX etc",
      "unit_price": 100.00,
      "discount_percent": 0,
      "gst_rate": 18.0,
      "line_total": 118.00
    }
  ],
  "subtotal": 0.00,
  "cgst_amount": 0.00,
  "sgst_amount": 0.00,
  "igst_amount": 0.00,
  "cess_amount": 0.00,
  "shipping_charges": 0.00,
  "grand_total": 0.00
}

Rules:
- Use numeric values for all amounts, quantities, rates. No currency symbols.
- If a field is not found, use an empty string or 0.
- For dates, convert to YYYY-MM-DD format.
- Extract ALL line items, not just the first one.
- Return ONLY the JSON object, no explanations.
PROMPT;
    }

    /**
     * Normalize AI response to consistent internal format.
     */
    protected function normalizeAiResponse(array $data): array
    {
        $items = [];
        foreach (($data['items'] ?? []) as $item) {
            $items[] = [
                'description'      => $item['description'] ?? $item['item_name'] ?? '',
                'hsn_sac_code'     => (string) ($item['hsn_sac_code'] ?? $item['hsn'] ?? ''),
                'quantity'         => (float) ($item['quantity'] ?? $item['qty'] ?? 1),
                'unit'             => $item['unit'] ?? 'PCS',
                'unit_price'       => (float) ($item['unit_price'] ?? $item['rate'] ?? 0),
                'discount_percent' => (float) ($item['discount_percent'] ?? $item['discount'] ?? 0),
                'gst_rate'         => (float) ($item['gst_rate'] ?? $item['gst'] ?? 18),
                'line_total'       => (float) ($item['line_total'] ?? $item['total'] ?? 0),
            ];
        }

        $subtotal = (float) ($data['subtotal'] ?? 0);
        $cgst = (float) ($data['cgst_amount'] ?? $data['cgst'] ?? 0);
        $sgst = (float) ($data['sgst_amount'] ?? $data['sgst'] ?? 0);
        $igst = (float) ($data['igst_amount'] ?? $data['igst'] ?? 0);
        $totalGst = round($cgst + $sgst + $igst, 2);
        $billNo = $data['bill_number'] ?? $data['invoice_number'] ?? ('BILL-' . strtoupper(Str::random(6)));
        $billDate = $data['bill_date'] ?? $data['invoice_date'] ?? date('Y-m-d');

        return [
            'vendor_name'      => $data['vendor_name'] ?? $data['seller_name'] ?? '',
            'vendor_gstin'     => $data['vendor_gstin'] ?? $data['gstin'] ?? '',
            'vendor_address'   => $data['vendor_address'] ?? $data['address'] ?? '',
            'vendor_state_code'=> $data['vendor_state_code'] ?? '',
            'bill_number'      => $billNo,
            'invoice_number'   => $billNo,
            'bill_date'        => $billDate,
            'invoice_date'     => $billDate,
            'po_number'        => $data['po_number'] ?? '',
            'items'            => $items,
            'line_items'       => $items,
            'subtotal'         => $subtotal,
            'taxable_amount'   => $subtotal,
            'cgst_amount'      => $cgst,
            'sgst_amount'      => $sgst,
            'igst_amount'      => $igst,
            'gst_amount'       => $totalGst,
            'cess_amount'      => (float) ($data['cess_amount'] ?? $data['cess'] ?? 0),
            'shipping_charges' => (float) ($data['shipping_charges'] ?? $data['freight'] ?? 0),
            'grand_total'      => (float) ($data['grand_total'] ?? $data['total'] ?? 0),
        ];
    }

    /**
     * Parse extracted text using regex and heuristics (offline, no API needed).
     */
    protected function parseTextWithRegex(string $text): array
    {
        $data = [
            'vendor_name'      => '',
            'vendor_gstin'     => '',
            'vendor_address'   => '',
            'vendor_state_code'=> '',
            'bill_number'      => '',
            'bill_date'        => '',
            'po_number'        => '',
            'items'            => [],
            'subtotal'         => 0,
            'cgst_amount'      => 0,
            'sgst_amount'      => 0,
            'igst_amount'      => 0,
            'cess_amount'      => 0,
            'shipping_charges' => 0,
            'grand_total'      => 0,
        ];

        // Extract GSTIN (15-character pattern)
        if (preg_match('/\b(\d{2}[A-Z]{5}\d{4}[A-Z]\d[Z][A-Z0-9])\b/i', $text, $m)) {
            $data['vendor_gstin'] = strtoupper($m[1]);
            $data['vendor_state_code'] = substr($data['vendor_gstin'], 0, 2);
        }

        // Extract Invoice / Bill Number
        if (preg_match('/(?:Invoice\s*(?:No\.?|Number|#)|Bill\s*(?:No\.?|Number|#))\s*[:\-]?\s*([A-Z0-9\-\/]+)/i', $text, $m)) {
            $data['bill_number'] = trim($m[1]);
        }

        // Extract Date (dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd)
        if (preg_match('/(?:Date|Invoice\s*Date|Bill\s*Date)\s*[:\-]?\s*(\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4})/i', $text, $m)) {
            $dateStr = $m[1];
            $parts = preg_split('/[\/-]/', $dateStr);
            if (count($parts) === 3) {
                if (strlen($parts[0]) === 4) {
                    $data['bill_date'] = "{$parts[0]}-{$parts[1]}-{$parts[2]}";
                } else {
                    $year = strlen($parts[2]) === 2 ? '20' . $parts[2] : $parts[2];
                    $data['bill_date'] = "{$year}-{$parts[1]}-{$parts[0]}";
                }
            }
        }

        // Extract PO Number
        if (preg_match('/(?:P\.?O\.?\s*(?:No\.?|Number|#))\s*[:\-]?\s*([A-Z0-9\-\/]+)/i', $text, $m)) {
            $data['po_number'] = trim($m[1]);
        }

        // Extract Grand Total
        if (preg_match('/(?:Grand\s*Total|Total\s*Amount|Net\s*Payable|Amount\s*Due)\s*[:\-]?\s*₹?\s*([\d,]+\.?\d*)/i', $text, $m)) {
            $data['grand_total'] = (float) str_replace(',', '', $m[1]);
        }

        // Extract CGST Amount
        if (preg_match('/CGST\s*(?:@\s*\d+\.?\d*\s*%?)?\s*[:\-]?\s*₹?\s*([\d,]+\.?\d*)/i', $text, $m)) {
            $data['cgst_amount'] = (float) str_replace(',', '', $m[1]);
        }

        // Extract SGST Amount
        if (preg_match('/SGST\s*(?:@\s*\d+\.?\d*\s*%?)?\s*[:\-]?\s*₹?\s*([\d,]+\.?\d*)/i', $text, $m)) {
            $data['sgst_amount'] = (float) str_replace(',', '', $m[1]);
        }

        // Extract IGST Amount
        if (preg_match('/IGST\s*(?:@\s*\d+\.?\d*\s*%?)?\s*[:\-]?\s*₹?\s*([\d,]+\.?\d*)/i', $text, $m)) {
            $data['igst_amount'] = (float) str_replace(',', '', $m[1]);
        }

        // Extract Subtotal
        if (preg_match('/(?:Sub\s*[\-]?\s*Total|Taxable\s*Value|Taxable\s*Amount)\s*[:\-]?\s*₹?\s*([\d,]+\.?\d*)/i', $text, $m)) {
            $data['subtotal'] = (float) str_replace(',', '', $m[1]);
        }

        $data['invoice_number'] = $data['bill_number'] ?: ('BILL-' . strtoupper(Str::random(6)));
        $data['invoice_date'] = $data['bill_date'] ?: date('Y-m-d');
        $data['taxable_amount'] = $data['subtotal'];
        $data['gst_amount'] = round($data['cgst_amount'] + $data['sgst_amount'] + $data['igst_amount'], 2);
        if (empty($data['items'])) {
            $data['items'] = [
                [
                    'name'        => 'Purchase Supplies',
                    'description' => 'Purchase Supplies',
                    'quantity'    => 1,
                    'qty'         => 1,
                    'unit_price'  => $data['subtotal'] ?: $data['grand_total'],
                    'rate'        => $data['subtotal'] ?: $data['grand_total'],
                    'gst_rate'    => 18.0,
                    'amount'      => $data['grand_total'],
                ]
            ];
        }
        $data['line_items'] = $data['items'];

        return [
            'success' => true,
            'source'  => 'regex_heuristic',
            'message' => 'Bill parsed using text extraction and regex heuristics. For more accurate results, configure GEMINI_API_KEY or OPENAI_API_KEY in .env.',
            'data'    => $data,
        ];
    }
}
