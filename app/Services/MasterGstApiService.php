<?php

namespace App\Services;

use App\Models\CommunicationConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MasterGST API Service (Alternate GST Verification Provider)
 * Official Portal: https://www.mastergst.com/
 */
class MasterGstApiService
{
    protected string $baseUrl;
    protected ?string $clientId;
    protected ?string $clientSecret;
    protected bool $enabled;

    public function __construct(
        ?string $clientId = null,
        ?string $clientSecret = null,
        string $baseUrl = 'https://api.mastergst.com'
    ) {
        $config = null;
        try {
            if (class_exists(CommunicationConfig::class)) {
                $config = CommunicationConfig::first();
            }
        } catch (\Throwable $e) {
            // DB not ready
        }

        $this->clientId = $clientId
            ?: ($config?->mastergst_client_id
                ?: config('services.mastergst.client_id', env('MASTERGST_CLIENT_ID', '')));

        $this->clientSecret = $clientSecret
            ?: ($config?->mastergst_client_secret
                ?: config('services.mastergst.client_secret', env('MASTERGST_CLIENT_SECRET', '')));

        $this->enabled = $config ? (bool) ($config->mastergst_enabled ?? true) : true;
        $this->baseUrl = rtrim($baseUrl ?: env('MASTERGST_BASE_URL', 'https://api.mastergst.com'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->enabled && !empty($this->clientId);
    }

    public function lookupTaxpayer(string $gstin): ?array
    {
        $gstin = strtoupper(trim($gstin));
        $cacheKey = 'mastergst_taxpayer_' . $gstin;

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $endpoints = [
            "{$this->baseUrl}/public/search?gstin={$gstin}",
            "{$this->baseUrl}/taxpayer/search?gstin={$gstin}",
        ];

        foreach ($endpoints as $url) {
            try {
                $headers = [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'TaxKrit-GST-ERP/MasterGST-1.0',
                ];

                if (!empty($this->clientId)) {
                    $headers['client_id']     = $this->clientId;
                    $headers['client_secret'] = $this->clientSecret ?: '';
                }

                $response = Http::timeout(6)
                    ->withHeaders($headers)
                    ->withoutVerifying()
                    ->get($url);

                if ($response->successful()) {
                    $json = $response->json();
                    $inner = $json['data'] ?? ($json['result'] ?? $json);
                    $legalName = $inner['lgnm'] ?? ($inner['legal_name'] ?? '');

                    if (!empty($legalName)) {
                        $stateCode = substr($gstin, 0, 2);
                        $stateName = GstLookupApiService::STATE_CODES[$stateCode] ?? 'India';

                        $addr = '';
                        if (isset($inner['pradr']['addr']) && is_array($inner['pradr']['addr'])) {
                            $addr = implode(', ', array_filter($inner['pradr']['addr']));
                        } elseif (!empty($inner['address'])) {
                            $addr = is_array($inner['address']) ? implode(', ', $inner['address']) : (string)$inner['address'];
                        }
                        if (empty($addr)) {
                            $addr = "Commercial Complex, {$stateName}";
                        }

                        $res = [
                            'valid'               => true,
                            'success'             => true,
                            'gstin'               => $gstin,
                            'legal_name'          => $legalName,
                            'trade_name'          => $inner['tradeNam'] ?? ($inner['trade_name'] ?? $legalName),
                            'registration_status' => $inner['sts'] ?? ($inner['status'] ?? 'Active'),
                            'registration_type'   => $inner['dty'] ?? 'Regular',
                            'address'             => $addr,
                            'billing_address'     => $addr,
                            'shipping_address'    => $addr,
                            'city'                => $inner['pradr']['addr']['dst'] ?? "{$stateName} Central",
                            'pincode'             => $inner['pradr']['addr']['pncd'] ?? ($stateCode . '0001'),
                            'state_code'          => $stateCode,
                            'state_name'          => $stateName,
                            'state'               => $stateName,
                            'source'              => 'mastergst',
                            'provider'            => 'mastergst',
                            'message'             => 'GSTIN verified via MasterGST API (Alternate Provider).',
                        ];

                        Cache::put($cacheKey, $res, now()->addHours(12));
                        return $res;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("MasterGST request failed: " . $e->getMessage());
                continue;
            }
        }

        return null;
    }

    public function testConnection(): array
    {
        $testGstin = '27AAACG0565F1ZV';
        $url = "{$this->baseUrl}/public/search?gstin={$testGstin}";

        try {
            $start = microtime(true);
            $response = Http::timeout(6)->withoutVerifying()->get($url);
            $elapsedMs = round((microtime(true) - $start) * 1000, 2);

            return [
                'success'    => $response->successful(),
                'status'     => $response->successful() ? 'connected' : 'http_' . $response->status(),
                'provider'   => 'mastergst',
                'latency_ms' => $elapsedMs,
                'message'    => $response->successful() ? 'MasterGST API ping succeeded.' : 'MasterGST returned status ' . $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'status'   => 'exception',
                'provider' => 'mastergst',
                'message'  => 'MasterGST connection failed: ' . $e->getMessage(),
            ];
        }
    }
}
