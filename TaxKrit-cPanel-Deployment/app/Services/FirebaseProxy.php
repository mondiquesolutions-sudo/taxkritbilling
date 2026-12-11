<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class FirebaseProxy
{
    public function call(string $userId, string $action, array $data): array
    {
        $secret = config('integrations.proxy_secret');
        $url = config('integrations.proxy_url');
        abort_unless(is_string($secret) && strlen($secret) >= 32 && is_string($url) && str_starts_with($url, 'https://'), 503, 'Integration configuration missing');
        // Scope comes only from the authenticated server-side user, never from request input.
        $body = json_encode([
            'scope' => hash('sha256', 'user:' . $userId),
            'action' => $action,
            'data' => $data,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $time = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $time . "\n" . $nonce . "\n" . hash('sha256', $body), $secret);
        try {
            // No automatic retries, particularly for WhatsApp sends.
            $response = Http::connectTimeout(10)->timeout(65)->withoutRedirecting()
                ->acceptJson()->withHeaders([
                    'X-Proxy-Time' => $time,
                    'X-Proxy-Nonce' => $nonce,
                    'X-Proxy-Signature' => $signature,
                ])->withBody($body, 'application/json')->post($url);
        } catch (ConnectionException $e) {
            abort(502, 'Proxy timeout; WhatsApp send outcome may be unknown. Reuse the same idempotency key.');
        }
        if (!$response->successful()) {
            abort(in_array($response->status(), [409, 422, 429]) ? $response->status() : 502,
                $response->json('error') ?? 'Integration request failed');
        }
        $result = $response->json();
        abort_unless(is_array($result), 502, 'Invalid proxy response');
        return $result;
    }
}
