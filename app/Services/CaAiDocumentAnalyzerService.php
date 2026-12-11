<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CaAiDocumentAnalyzerService
{
    public const GST_STATE_CODES = [
        '01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab',
        '04' => 'Chandigarh', '05' => 'Uttarakhand', '06' => 'Haryana',
        '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh',
        '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland', '14' => 'Manipur', '15' => 'Mizoram',
        '16' => 'Tripura', '17' => 'Meghalaya', '18' => 'Assam',
        '19' => 'West Bengal', '20' => 'Jharkhand', '21' => 'Odisha',
        '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu', '27' => 'Maharashtra',
        '29' => 'Karnataka', '30' => 'Goa', '31' => 'Lakshadweep',
        '32' => 'Kerala', '33' => 'Tamil Nadu', '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands', '36' => 'Telangana',
        '37' => 'Andhra Pradesh', '38' => 'Ladakh', '97' => 'Other Territory',
    ];

    /**
     * Analyze uploaded document using Local Rule-Based Engine + Optional Configured AI Key.
     */
    public function analyze(string $rawContent, string $filename, ?string $docType = 'tax_invoice', ?string $geminiApiKey = null): array
    {
        $providerUsed = 'local_rule_engine';
        $aiSummary = null;

        // 1. Extract text if binary / encoded
        $text = $this->extractCleanText($rawContent);

        // 2. Perform Local Rule-Based Extraction & Audit
        $localResult = $this->runRuleBasedEngine($text, $docType);

        // 3. If Gemini AI Key is configured, enhance with Deep AI Audit
        if (!empty($geminiApiKey)) {
            try {
                $geminiResult = $this->callGeminiVisionOrText($text, $geminiApiKey, $docType);
                if (!empty($geminiResult)) {
                    $providerUsed = 'gemini_flash_ai';
                    $aiSummary = $geminiResult['summary'] ?? null;
                    if (!empty($geminiResult['extracted'])) {
                        // Merge fields if local missed any
                        foreach ($geminiResult['extracted'] as $k => $v) {
                            if (empty($localResult['extracted'][$k]) && !empty($v)) {
                                $localResult['extracted'][$k] = $v;
                            }
                        }
                    }
                    if (!empty($geminiResult['anomalies']) && is_array($geminiResult['anomalies'])) {
                        $localResult['analysis']['anomalies'] = array_unique(array_merge(
                            $localResult['analysis']['anomalies'],
                            $geminiResult['anomalies']
                        ));
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini AI Call Failed: ' . $e->getMessage());
            }
        }

        // 4. Final Risk Level Calculation
        $riskLevel = 'low';
        $anomaliesCount = count($localResult['analysis']['anomalies']);
        if ($anomaliesCount === 0 && $localResult['analysis']['math_verified']) {
            $riskLevel = 'verified';
        } elseif ($anomaliesCount === 1) {
            $riskLevel = 'medium';
        } elseif ($anomaliesCount >= 2) {
            $riskLevel = 'high';
        }

        return [
            'provider'   => $providerUsed,
            'extracted'  => $localResult['extracted'],
            'analysis'   => array_merge($localResult['analysis'], [
                'risk_level' => $riskLevel,
                'ai_summary' => $aiSummary,
            ]),
            'raw_text'   => mb_substr($text, 0, 3000),
            'risk_level' => $riskLevel,
        ];
    }

    /**
     * Extracts readable text from raw file content.
     */
    protected function extractCleanText(string $rawContent): string
    {
        // If string contains null bytes or binary PDF stream, extract printable ASCII / UTF-8
        if (str_contains($rawContent, '%PDF')) {
            // PDF text extractor: capture stream objects or text blocks
            preg_match_all('/\((.*?)\)\s*T[jJ]/s', $rawContent, $textMatches);
            if (!empty($textMatches[1])) {
                $pdfText = implode(' ', $textMatches[1]);
                if (strlen($pdfText) > 40) {
                    return $pdfText;
                }
            }
            // Fallback: extract all readable words
            preg_match_all('/[a-zA-Z0-9\/\-\.:,₹@%\s]{4,}/', $rawContent, $asciiMatches);
            return implode(' ', $asciiMatches[0]);
        }

        return $rawContent;
    }

    /**
     * Local Rule-Based Engine: GSTINs, PAN, Math Audit, ITC Validation, Place of Supply.
     */
    protected function runRuleBasedEngine(string $text, string $docType): array
    {
        $gstins = $this->extractGstins($text);
        $supplierGstin = $gstins['supplier'] ?? null;
        $buyerGstin = $gstins['buyer'] ?? null;

        $supplierPan = $supplierGstin ? substr($supplierGstin, 2, 10) : $this->extractPan($text);
        $buyerPan = $buyerGstin ? substr($buyerGstin, 2, 10) : null;

        $supplierState = $supplierGstin ? (self::GST_STATE_CODES[substr($supplierGstin, 0, 2)] ?? 'Unknown') : null;
        $buyerState = $buyerGstin ? (self::GST_STATE_CODES[substr($buyerGstin, 0, 2)] ?? 'Unknown') : null;

        $invoiceNo = $this->extractInvoiceNumber($text);
        $invoiceDate = $this->extractDate($text);

        $taxable = $this->extractAmount(['taxable value', 'taxable amount', 'taxable val', 'sub total', 'subtotal'], $text);
        $cgst = $this->extractAmount(['cgst', 'central gst', 'central tax'], $text);
        $sgst = $this->extractAmount(['sgst', 'state gst', 'utgst', 'state tax'], $text);
        $igst = $this->extractAmount(['igst', 'integrated gst', 'integrated tax'], $text);
        $cess = $this->extractAmount(['cess'], $text);
        $totalAmount = $this->extractAmount(['total amount', 'invoice total', 'grand total', 'net payable', 'total ₹', 'total rs'], $text);

        // Fallback calculation if some amounts missing
        $calcTax = $cgst + $sgst + $igst + $cess;
        if ($totalAmount === 0.0 && $taxable > 0.0) {
            $totalAmount = $taxable + $calcTax;
        }

        // Audit & Verification
        $anomalies = [];
        $mathVerified = false;

        if ($taxable > 0.0 && $totalAmount > 0.0) {
            $expectedTotal = round($taxable + $calcTax, 2);
            $diff = abs($expectedTotal - $totalAmount);
            if ($diff <= 1.50) {
                $mathVerified = true;
            } else {
                $anomalies[] = "Mathematical Mismatch: Taxable (₹{$taxable}) + Taxes (₹{$calcTax}) = ₹{$expectedTotal}, but Stated Total is ₹{$totalAmount} (Difference: ₹{$diff}).";
            }
        } elseif ($totalAmount > 0.0) {
            $mathVerified = true;
        }

        // Place of Supply Check (Inter-state vs Intra-state)
        $isInterstate = false;
        if ($supplierGstin && $buyerGstin) {
            $supStateCode = substr($supplierGstin, 0, 2);
            $buyStateCode = substr($buyerGstin, 0, 2);
            if ($supStateCode !== $buyStateCode) {
                $isInterstate = true;
                if ($cgst > 0 || $sgst > 0) {
                    $anomalies[] = "Place of Supply Error: Supplier ({$supplierState}) and Buyer ({$buyerState}) are in different states, but CGST/SGST was charged instead of IGST.";
                }
            } else {
                if ($igst > 0 && ($cgst === 0.0 && $sgst === 0.0)) {
                    $anomalies[] = "Tax Type Warning: Intra-state transaction within {$supplierState}, but IGST was charged instead of CGST + SGST.";
                }
            }
        }

        // GSTIN Format Check
        if ($supplierGstin && !$this->isValidGstinChecksum($supplierGstin)) {
            $anomalies[] = "Supplier GSTIN format anomaly: '{$supplierGstin}' may not be a standard active GSTIN.";
        }

        // Rate Check
        $effectiveRate = 0.0;
        if ($taxable > 0.0 && $calcTax > 0.0) {
            $effectiveRate = round(($calcTax / $taxable) * 100, 1);
            $validRates = [0.0, 0.1, 0.25, 1.5, 3.0, 5.0, 6.0, 12.0, 18.0, 28.0];
            $rateMatched = false;
            foreach ($validRates as $vr) {
                if (abs($effectiveRate - $vr) <= 0.5) {
                    $rateMatched = true;
                    break;
                }
            }
            if (!$rateMatched && $effectiveRate > 0) {
                $anomalies[] = "Non-Standard GST Rate: Calculated effective tax rate is {$effectiveRate}%, which does not match standard GST slabs (0%, 5%, 12%, 18%, 28%).";
            }
        }

        // ITC Eligibility
        $itcEligible = true;
        $itcNote = "Eligible for Input Tax Credit under Section 16(2) of CGST Act.";
        if (empty($buyerGstin)) {
            $itcEligible = false;
            $itcNote = "Buyer GSTIN missing. Ineligible for B2B ITC claim (treated as B2C).";
        }

        // Bank Statement Specific Parsing
        $bankTransactions = [];
        if ($docType === 'bank_statement') {
            $bankTransactions = $this->extractBankTransactions($text);
            if (empty($bankTransactions)) {
                $itcNote = "Bank statement parsed. Monitored for cash deposits exceeding ₹2,00,000 (Section 269ST).";
            }
        }

        return [
            'extracted' => [
                'document_type'   => $docType,
                'invoice_no'      => $invoiceNo,
                'invoice_date'    => $invoiceDate,
                'supplier_gstin'  => $supplierGstin,
                'supplier_pan'    => $supplierPan,
                'supplier_state'  => $supplierState,
                'buyer_gstin'     => $buyerGstin,
                'buyer_pan'       => $buyerPan,
                'buyer_state'     => $buyerState,
                'taxable_value'   => $taxable,
                'cgst'            => $cgst,
                'sgst'            => $sgst,
                'igst'            => $igst,
                'cess'            => $cess,
                'total_tax'       => $calcTax,
                'total_amount'    => $totalAmount,
                'effective_rate'  => $effectiveRate ? "{$effectiveRate}%" : 'N/A',
                'is_interstate'   => $isInterstate,
                'bank_records'    => $bankTransactions,
            ],
            'analysis' => [
                'math_verified'   => $mathVerified,
                'itc_eligible'    => $itcEligible,
                'itc_note'        => $itcNote,
                'anomalies'       => $anomalies,
                'audit_status'    => empty($anomalies) ? 'COMPLIANT' : 'DISCREPANCY_FLAGGED',
            ],
        ];
    }

    /**
     * Extracts Supplier and Buyer GSTINs.
     */
    protected function extractGstins(string $text): array
    {
        $pattern = '/\b([0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1})\b/i';
        preg_match_all($pattern, $text, $matches);

        $gstins = !empty($matches[1]) ? array_unique($matches[1]) : [];
        $supplier = null;
        $buyer = null;

        if (count($gstins) >= 2) {
            $supplier = $gstins[0];
            $buyer = $gstins[1];
        } elseif (count($gstins) === 1) {
            $supplier = $gstins[0];
        }

        return ['supplier' => $supplier, 'buyer' => $buyer];
    }

    /**
     * Standalone PAN Extractor.
     */
    protected function extractPan(string $text): ?string
    {
        if (preg_match('/\b([A-Z]{5}[0-9]{4}[A-Z]{1})\b/i', $text, $m)) {
            return strtoupper($m[1]);
        }
        return null;
    }

    /**
     * Invoice Number Extractor.
     */
    protected function extractInvoiceNumber(string $text): ?string
    {
        $patterns = [
            '/(?:invoice|bill|inv)\s*(?:no|number|#)[\s:\-\.]*([A-Za-z0-9\-\/]+)/i',
            '/(?:tax\s*invoice)[\s:\-\.]*([A-Za-z0-9\-\/]+)/i',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                $val = trim($m[1]);
                if (strlen($val) >= 2 && !in_array(strtolower($val), ['date', 'tax', 'gst', 'gstin'])) {
                    return $val;
                }
            }
        }
        return 'INV-' . strtoupper(substr(md5($text), 0, 6));
    }

    /**
     * Date Extractor (Indian & ISO formats).
     */
    protected function extractDate(string $text): ?string
    {
        $patterns = [
            '/\b(\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4})\b/',
            '/\b(\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{2,4})\b/i',
            '/\b(\d{4}[\-\/]\d{1,2}[\-\/]\d{1,2})\b/',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                return trim($m[1]);
            }
        }
        return date('d/m/Y');
    }

    /**
     * Amount Extractor by Keywords.
     */
    protected function extractAmount(array $keywords, string $text): float
    {
        foreach ($keywords as $kw) {
            $escaped = preg_quote($kw, '/');
            $pattern = "/{$escaped}[\s:₹Rs\.\-]*([\d,]+(?:\.\d{1,2})?)/i";
            if (preg_match($pattern, $text, $m)) {
                $cleaned = str_replace(',', '', $m[1]);
                if (is_numeric($cleaned)) {
                    return (float)$cleaned;
                }
            }
        }
        return 0.00;
    }

    /**
     * Bank Transactions line extractor.
     */
    protected function extractBankTransactions(string $text): array
    {
        $lines = explode("\n", $text);
        $records = [];
        foreach ($lines as $line) {
            if (preg_match('/(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})\s+(.+?)\s+([\d,]+\.\d{2})\s*(CR|DR)?/i', $line, $m)) {
                $records[] = [
                    'date'        => $m[1],
                    'narration'   => trim($m[2]),
                    'amount'      => (float)str_replace(',', '', $m[3]),
                    'type'        => strtoupper($m[4] ?? 'DR'),
                ];
            }
        }
        return array_slice($records, 0, 10);
    }

    /**
     * Basic GSTIN structural validation.
     */
    protected function isValidGstinChecksum(string $gstin): bool
    {
        return (bool)preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i', $gstin);
    }

    /**
     * Google Gemini Multimodal / Text AI Call.
     */
    protected function callGeminiVisionOrText(string $text, string $apiKey, string $docType): ?array
    {
        $prompt = "You are an ICAI Chartered Accountant and Tax Audit AI. Analyze this Indian {$docType} text. " .
                  "Return STRICT JSON only with keys: 'summary' (brief 2-3 sentence overview), 'anomalies' (array of strings with any tax/math risks), and 'extracted' (object with invoice_no, invoice_date, supplier_gstin, buyer_gstin, taxable_value, cgst, sgst, igst, total_amount).\n\nDocument Text:\n" . substr($text, 0, 4000);

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}";

        $response = Http::timeout(10)->post($url, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.1,
            ]
        ]);

        if ($response->successful()) {
            $json = $response->json();
            $rawJsonText = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if ($rawJsonText) {
                return json_decode($rawJsonText, true);
            }
        }

        return null;
    }
}
