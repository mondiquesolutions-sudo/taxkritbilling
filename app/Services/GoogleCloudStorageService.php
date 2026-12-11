<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleCloudStorageService
{
    protected string $projectId;
    protected string $bucket;
    protected string $keyFile;
    protected string $pathPrefix;

    public function __construct()
    {
        $this->projectId = (string) config('filesystems.disks.gcs.project_id', env('GOOGLE_CLOUD_PROJECT_ID', ''));
        $this->bucket = trim((string) config('filesystems.disks.gcs.bucket', env('GOOGLE_CLOUD_STORAGE_BUCKET', '')));

        $rawKeyFile = trim((string) config('filesystems.disks.gcs.key_file', ''));
        if ($rawKeyFile === '') {
            $this->keyFile = storage_path('app/google-cloud-key.json');
        } elseif (!str_starts_with($rawKeyFile, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $rawKeyFile)) {
            $this->keyFile = base_path($rawKeyFile);
        } else {
            $this->keyFile = $rawKeyFile;
        }

        $this->pathPrefix = trim((string) config('filesystems.disks.gcs.path_prefix', 'taxkrit-erp'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->bucket !== '' && file_exists($this->keyFile);
    }

    protected function normalizeObjectPath(string $remotePath): string
    {
        $clean = ltrim($remotePath, '/');
        return $this->pathPrefix !== '' ? "{$this->pathPrefix}/{$clean}" : $clean;
    }

    protected function getServiceAccount(): array
    {
        if (!file_exists($this->keyFile)) {
            throw new \RuntimeException("Google Cloud key file not found at: {$this->keyFile}");
        }

        $json = json_decode((string) file_get_contents($this->keyFile), true);
        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            throw new \RuntimeException('Invalid Google Cloud Service Account JSON file.');
        }

        return $json;
    }

    public function getAccessToken(): string
    {
        $tokenCacheFile = storage_path('app/gcs_oauth_cache_' . md5($this->keyFile) . '.json');
        if (file_exists($tokenCacheFile)) {
            $cached = json_decode((string) @file_get_contents($tokenCacheFile), true);
            if (is_array($cached) && !empty($cached['token']) && ($cached['expires_at'] ?? 0) > (time() + 60)) {
                return (string) $cached['token'];
            }
        }

        $sa = $this->getServiceAccount();
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss'   => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/devstorage.read_write',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $unsigned = "{$header}.{$claims}";
        $signature = '';
        $ok = openssl_sign($unsigned, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256);
        if (!$ok) {
            throw new \RuntimeException('Failed to sign Google Cloud JWT with private_key.');
        }

        $jwt = "{$unsigned}." . $this->base64UrlEncode($signature);

        $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Google OAuth token error: ' . $response->body());
        }

        $token = (string) $response->json('access_token', '');
        if ($token === '') {
            throw new \RuntimeException('Google OAuth returned an empty access_token.');
        }

        @file_put_contents($tokenCacheFile, json_encode([
            'token'      => $token,
            'expires_at' => time() + 3000,
        ]));
        return $token;
    }

    public function uploadContent(string $content, string $remotePath, string $contentType = 'application/octet-stream'): array
    {
        if ($this->bucket === '') {
            throw new \RuntimeException('GOOGLE_CLOUD_STORAGE_BUCKET is not set.');
        }

        $objectName = $this->normalizeObjectPath($remotePath);
        $token = $this->getAccessToken();

        $url = 'https://storage.googleapis.com/upload/storage/v1/b/'
            . rawurlencode($this->bucket)
            . '/o?uploadType=media&name='
            . rawurlencode($objectName);

        $res = Http::withToken($token)
            ->withBody($content, $contentType)
            ->timeout(30)
            ->post($url);

        if (!$res->successful()) {
            return [
                'success' => false,
                'message' => 'GCS upload failed: ' . $res->body(),
            ];
        }

        return [
            'success'    => true,
            'bucket'     => $this->bucket,
            'object'     => $objectName,
            'signed_url' => $this->getSignedUrl($remotePath, 60),
            'data'       => $res->json(),
        ];
    }

    /**
     * Generate a temporary V4 Signed URL for a private GCS object (no public bucket access needed).
     */
    public function getSignedUrl(string $remotePath, int $expiresMinutes = 60): string
    {
        $sa = $this->getServiceAccount();
        $objectName = $this->normalizeObjectPath($remotePath);
        $now = time();
        $datestamp = gmdate('Ymd', $now);
        $timestamp = gmdate('Ymd\THis\Z', $now);
        $expiresSeconds = max(60, min(604800, $expiresMinutes * 60));

        $credentialScope = "{$datestamp}/auto/storage/goog4_request";
        $credential = "{$sa['client_email']}/{$credentialScope}";
        $canonicalUri = '/' . rawurlencode($this->bucket) . '/' . str_replace('%2F', '/', rawurlencode($objectName));

        $query = [
            'X-Goog-Algorithm'     => 'GOOG4-RSA-SHA256',
            'X-Goog-Credential'    => $credential,
            'X-Goog-Date'          => $timestamp,
            'X-Goog-Expires'       => (string) $expiresSeconds,
            'X-Goog-SignedHeaders' => 'host',
        ];
        ksort($query);
        $canonicalQuery = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        $canonicalHeaders = "host:storage.googleapis.com\n";
        $canonicalRequest = "GET\n{$canonicalUri}\n{$canonicalQuery}\n{$canonicalHeaders}\nhost\nUNSIGNED-PAYLOAD";
        $stringToSign = "GOOG4-RSA-SHA256\n{$timestamp}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

        $signature = '';
        if (!openssl_sign($stringToSign, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Failed to sign GCS V4 URL.');
        }

        return 'https://storage.googleapis.com' . $canonicalUri . '?' . $canonicalQuery . '&X-Goog-Signature=' . bin2hex($signature);
    }

    public function uploadFile(string $localPath, string $remotePath, string $contentType = 'application/octet-stream'): array
    {
        if (!file_exists($localPath)) {
            return ['success' => false, 'message' => "Local file not found: {$localPath}"];
        }

        return $this->uploadContent((string) file_get_contents($localPath), $remotePath, $contentType);
    }

    public function listFiles(string $prefix = ''): array
    {
        if ($this->bucket === '') {
            return ['success' => false, 'message' => 'GOOGLE_CLOUD_STORAGE_BUCKET is not set.', 'items' => []];
        }

        $token = $this->getAccessToken();
        $fullPrefix = $prefix !== '' ? $this->normalizeObjectPath($prefix) : $this->pathPrefix;

        $res = Http::withToken($token)
            ->timeout(15)
            ->get('https://storage.googleapis.com/storage/v1/b/' . rawurlencode($this->bucket) . '/o', [
                'prefix' => $fullPrefix,
            ]);

        if (!$res->successful()) {
            return ['success' => false, 'message' => $res->body(), 'items' => []];
        }

        return [
            'success' => true,
            'items'   => $res->json('items', []),
        ];
    }

    public function deleteFile(string $remotePath): bool
    {
        if ($this->bucket === '') {
            return false;
        }

        $objectName = $this->normalizeObjectPath($remotePath);
        $token = $this->getAccessToken();

        $res = Http::withToken($token)
            ->timeout(15)
            ->delete('https://storage.googleapis.com/storage/v1/b/' . rawurlencode($this->bucket) . '/o/' . rawurlencode($objectName));

        return $res->successful() || $res->status() === 404;
    }

    public function testConnection(): array
    {
        try {
            if ($this->bucket === '') {
                return [
                    'success' => false,
                    'message' => 'GOOGLE_CLOUD_STORAGE_BUCKET is empty in .env (run php artisan config:clear after editing .env).',
                ];
            }
            if (!file_exists($this->keyFile)) {
                return [
                    'success' => false,
                    'message' => 'Google Cloud key file not found at: ' . $this->keyFile,
                ];
            }

            $list = $this->listFiles();
            if (!$list['success']) {
                return $list;
            }

            return [
                'success' => true,
                'bucket'  => $this->bucket,
                'message' => "Connected to Google Cloud Storage bucket '{$this->bucket}'.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
