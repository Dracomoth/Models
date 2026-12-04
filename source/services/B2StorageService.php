<?php
/**
 * Backblaze B2 Storage Service (S3-Compatible API + Cloudflare Proxy Routing)
 *
 * Handles:
 * - Direct authenticated uploads (PUT) and deletes (DELETE) to Backblaze B2 S3 API.
 * - S3 Signature V4 presigned download URLs routed via:
 *   - 'cloudflare': Cloudflare Worker proxy only (zero egress)
 *   - 'backblaze': Backblaze B2 direct only
 *   - 'cloudflare_fallback': Cloudflare primary with automatic Backblaze fallback
 * - Optional WebP optimization when PHP GD is available.
 */

class B2StorageService {
    private static ?array $configCache = null;

    /**
     * Load the 'blackblaze' configuration section from config/config.php.
     */
    private static function getConfig(): array {
        if (self::$configCache !== null) {
            return self::$configCache;
        }

        $configFile = dirname(__DIR__, 2) . '/config/config.php';
        if (!file_exists($configFile)) {
            throw new Exception("Configuration file not found.");
        }

        $fullConfig = require $configFile;
        $b2 = $fullConfig['blackblaze'] ?? [];

        if (empty($b2['key_id']) || empty($b2['application_key']) || empty($b2['bucket_name'])) {
            throw new Exception("Backblaze B2 credentials are not configured in config.php.");
        }

        $s3Endpoint = rtrim((string) ($b2['s3_endpoint'] ?? ''), '/');
        if ($s3Endpoint === '') {
            $region = (string) ($b2['region'] ?? 'eu-central-003');
            $s3Endpoint = "https://s3.{$region}.backblazeb2.com";
        } elseif (!preg_match('#^https?://#i', $s3Endpoint)) {
            $s3Endpoint = 'https://' . $s3Endpoint;
        }

        $cfProxyUrl = rtrim((string) ($b2['cloudflare_proxy_url'] ?? ''), '/');
        if ($cfProxyUrl !== '' && !preg_match('#^https?://#i', $cfProxyUrl)) {
            $cfProxyUrl = 'https://' . $cfProxyUrl;
        }

        self::$configCache = [
            'key_id'               => (string) $b2['key_id'],
            'application_key'      => (string) $b2['application_key'],
            'bucket_name'          => (string) $b2['bucket_name'],
            'models_folder'        => trim((string) ($b2['models_folder'] ?? 'models'), '/'),
            'images_folder'        => trim((string) ($b2['images_folder'] ?? 'images'), '/'),
            'samples_folder'       => trim((string) ($b2['samples_folder'] ?? 'samples'), '/'),
            's3_endpoint'          => $s3Endpoint,
            's3_host'              => (string) (parse_url($s3Endpoint, PHP_URL_HOST) ?? ''),
            'region'               => (string) ($b2['region'] ?? 'eu-central-003'),
            'cloudflare_proxy_url' => $cfProxyUrl,
            'download_mode'        => (string) ($b2['download_mode'] ?? 'cloudflare_fallback'),
            'download_expiry'      => max(60, (int) ($b2['download_expiry'] ?? 3600)),
        ];

        return self::$configCache;
    }

    /**
     * Build the full B2 object key for a model's WebP image using the configured models_folder.
     */
    public static function getModelImageKey(string $imageGuid): string {
        $cfg = self::getConfig();
        $folder = $cfg['models_folder'];
        $filename = ltrim($imageGuid, '/') . '.webp';
        return $folder !== '' ? ($folder . '/' . $filename) : $filename;
    }

    /**
     * Build the full B2 object key for a generated sample image using the configured images_folder.
     */
    public static function getSampleImageKey(string $imageGuid): string {
        $cfg = self::getConfig();
        $folder = $cfg['images_folder'];
        $filename = ltrim($imageGuid, '/') . '.webp';
        return $folder !== '' ? ($folder . '/' . $filename) : $filename;
    }

    /**
     * Build the full B2 object key for a prompt sample image using the configured samples_folder.
     */
    public static function getPromptSampleKey(string $imageGuid): string {
        $cfg = self::getConfig();
        $folder = $cfg['samples_folder'];
        $filename = ltrim($imageGuid, '/') . '.webp';
        return $folder !== '' ? ($folder . '/' . $filename) : $filename;
    }

    /**
     * Encode an object key path segment by segment for S3 Canonical URI.
     */
    private static function encodeObjectKey(string $objectKey): string {
        $trimmed = ltrim($objectKey, '/');
        $segments = explode('/', $trimmed);
        return implode('/', array_map('rawurlencode', $segments));
    }

    /**
     * Compute AWS Signature V4 signing key.
     */
    private static function getSigningKey(string $secretKey, string $dateStamp, string $region, string $service = 's3'): string {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    /**
     * Execute a signed S3 request against Backblaze B2.
     */
    private static function sendSignedRequest(string $method, string $canonicalUri, string $queryString = '', string $payload = '', string $contentType = 'application/octet-stream'): array {
        $cfg = self::getConfig();
        $url = $cfg['s3_endpoint'] . $canonicalUri . ($queryString !== '' ? '?' . $queryString : '');

        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $payload);

        $headers = [
            'host'                 => $cfg['s3_host'],
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date'           => $amzDate,
        ];
        if ($method === 'PUT') {
            $headers['content-type'] = $contentType;
        }
        ksort($headers);

        $canonicalHeaders = '';
        foreach ($headers as $k => $v) {
            $canonicalHeaders .= $k . ':' . trim($v) . "\n";
        }
        $signedHeaders = implode(';', array_keys($headers));

        $canonicalRequest = implode("\n", [
            $method,
            $canonicalUri,
            $queryString,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $credentialScope = "{$dateStamp}/{$cfg['region']}/s3/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $signingKey = self::getSigningKey($cfg['application_key'], $dateStamp, $cfg['region']);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        $authorization = "AWS4-HMAC-SHA256 Credential={$cfg['key_id']}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $curlHeaders = [
            "Authorization: {$authorization}",
            "x-amz-content-sha256: {$payloadHash}",
            "x-amz-date: {$amzDate}",
        ];
        if ($method === 'PUT') {
            $curlHeaders[] = "Content-Type: {$contentType}";
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $responseBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlError !== '') {
            return [
                'success' => false,
                'status'  => 0,
                'body'    => '',
                'error'   => "cURL error: {$curlError}",
            ];
        }

        $ok = ($httpCode >= 200 && $httpCode < 300) || ($method === 'DELETE' && $httpCode === 404);
        return [
            'success' => $ok,
            'status'  => $httpCode,
            'body'    => (string) $responseBody,
            'error'   => $ok ? null : "B2 S3 error (HTTP {$httpCode}): " . trim((string) $responseBody),
        ];
    }

    /**
     * Upload binary data to Backblaze B2 and immediately purge any prior versions.
     */
    public static function upload(string $objectKey, string $binaryData, string $contentType = 'image/webp'): array {
        $cfg = self::getConfig();
        $cleanKey = ltrim($objectKey, '/');
        $canonicalUri = '/' . rawurlencode($cfg['bucket_name']) . '/' . self::encodeObjectKey($cleanKey);
        $res = self::sendSignedRequest('PUT', $canonicalUri, '', $binaryData, $contentType);
        $res['key'] = $cleanKey;

        if ($res['success']) {
            self::purgePriorVersions($cleanKey);
        }

        return $res;
    }

    /**
     * Delete all non-latest versions and delete markers for an object key.
     */
    private static function purgePriorVersions(string $cleanKey): void {
        $cfg = self::getConfig();
        $bucketUri = '/' . rawurlencode($cfg['bucket_name']);
        $objectUri = $bucketUri . '/' . self::encodeObjectKey($cleanKey);

        $listQuery = http_build_query([
            'prefix'   => $cleanKey,
            'versions' => '',
        ], '', '&', PHP_QUERY_RFC3986);

        $listRes = self::sendSignedRequest('GET', $bucketUri, $listQuery);
        if (!$listRes['success'] || $listRes['body'] === '') {
            return;
        }

        $xml = @simplexml_load_string($listRes['body']);
        if ($xml === false) {
            return;
        }

        foreach ($xml->Version as $v) {
            if ((string) $v->Key === $cleanKey && (string) $v->IsLatest !== 'true' && (string) $v->VersionId !== '') {
                $delQuery = http_build_query(['versionId' => (string) $v->VersionId], '', '&', PHP_QUERY_RFC3986);
                self::sendSignedRequest('DELETE', $objectUri, $delQuery);
            }
        }

        foreach ($xml->DeleteMarker as $dm) {
            if ((string) $dm->Key === $cleanKey && (string) $dm->IsLatest !== 'true' && (string) $dm->VersionId !== '') {
                $delQuery = http_build_query(['versionId' => (string) $dm->VersionId], '', '&', PHP_QUERY_RFC3986);
                self::sendSignedRequest('DELETE', $objectUri, $delQuery);
            }
        }
    }

    /**
     * Permanently delete all versions and delete markers of an object from Backblaze B2.
     */
    public static function delete(string $objectKey): array {
        $cfg = self::getConfig();
        $cleanKey = ltrim($objectKey, '/');
        $bucketUri = '/' . rawurlencode($cfg['bucket_name']);
        $objectUri = $bucketUri . '/' . self::encodeObjectKey($cleanKey);

        // List all versions & delete markers for this exact key so nothing remains hidden
        $listQuery = http_build_query([
            'prefix'   => $cleanKey,
            'versions' => '',
        ], '', '&', PHP_QUERY_RFC3986);
        // S3 expects '?prefix=...&versions' (or '=...' — RFC3986 empty value '=' is valid)
        $listRes = self::sendSignedRequest('GET', $bucketUri, $listQuery);

        $deletedCount = 0;
        if ($listRes['success'] && $listRes['body'] !== '') {
            $xml = @simplexml_load_string($listRes['body']);
            if ($xml !== false) {
                $targets = [];
                foreach ($xml->Version as $v) {
                    if ((string) $v->Key === $cleanKey && (string) $v->VersionId !== '') {
                        $targets[] = (string) $v->VersionId;
                    }
                }
                foreach ($xml->DeleteMarker as $dm) {
                    if ((string) $dm->Key === $cleanKey && (string) $dm->VersionId !== '') {
                        $targets[] = (string) $dm->VersionId;
                    }
                }

                foreach ($targets as $versionId) {
                    $delQuery = http_build_query(['versionId' => $versionId], '', '&', PHP_QUERY_RFC3986);
                    $delRes = self::sendSignedRequest('DELETE', $objectUri, $delQuery);
                    if (!$delRes['success']) {
                        return $delRes;
                    }
                    $deletedCount++;
                }
            }
        }

        // Fallback standard delete if no versions were listed
        if ($deletedCount === 0) {
            $res = self::sendSignedRequest('DELETE', $objectUri);
            $res['key'] = $cleanKey;
            return $res;
        }

        return [
            'success' => true,
            'status'  => 204,
            'key'     => $cleanKey,
            'error'   => null,
        ];
    }

    /**
     * Generate S3 SigV4 presigned query string for GET requests.
     */
    private static function buildPresignedQuery(string $canonicalUri, int $expiresIn): string {
        $cfg = self::getConfig();
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $credentialScope = "{$dateStamp}/{$cfg['region']}/s3/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm'     => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential'    => "{$cfg['key_id']}/{$credentialScope}",
            'X-Amz-Date'          => $amzDate,
            'X-Amz-Expires'       => (string) $expiresIn,
            'X-Amz-SignedHeaders' => 'host',
        ];
        ksort($queryParams);
        $canonicalQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);

        $canonicalHeaders = "host:{$cfg['s3_host']}\n";
        $canonicalRequest = implode("\n", [
            'GET',
            $canonicalUri,
            $canonicalQuery,
            $canonicalHeaders,
            'host',
            'UNSIGNED-PAYLOAD',
        ]);

        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $signingKey = self::getSigningKey($cfg['application_key'], $dateStamp, $cfg['region']);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        return $canonicalQuery . '&X-Amz-Signature=' . $signature;
    }

    /**
     * Build primary and fallback download URLs according to config 'download_mode'.
     *
     * @return array{primary: string, fallback: ?string, mode: string}
     */
    public static function getDownloadUrls(string $objectKey, ?int $expiresIn = null): array {
        $cfg = self::getConfig();
        $expiry = $expiresIn !== null ? max(60, $expiresIn) : $cfg['download_expiry'];
        $encodedKey = self::encodeObjectKey($objectKey);
        $canonicalUri = '/' . rawurlencode($cfg['bucket_name']) . '/' . $encodedKey;

        $presignedQuery = self::buildPresignedQuery($canonicalUri, $expiry);
        $backblazeUrl = $cfg['s3_endpoint'] . $canonicalUri . '?' . $presignedQuery;
        $hasCf = $cfg['cloudflare_proxy_url'] !== '';
        $cloudflareUrl = $hasCf ? ($cfg['cloudflare_proxy_url'] . '/' . $encodedKey . '?' . $presignedQuery) : null;

        $mode = $cfg['download_mode'];
        if ($mode === 'backblaze' || !$hasCf) {
            return [
                'primary'  => $backblazeUrl,
                'fallback' => null,
                'mode'     => 'backblaze',
            ];
        }

        if ($mode === 'cloudflare') {
            return [
                'primary'  => $cloudflareUrl,
                'fallback' => null,
                'mode'     => 'cloudflare',
            ];
        }

        // Default: 'cloudflare_fallback'
        return [
            'primary'  => $cloudflareUrl,
            'fallback' => $backblazeUrl,
            'mode'     => 'cloudflare_fallback',
        ];
    }

    /**
     * Get the primary download URL for an object key.
     */
    public static function getDownloadUrl(string $objectKey, ?int $expiresIn = null): string {
        $urls = self::getDownloadUrls($objectKey, $expiresIn);
        return $urls['primary'];
    }

    /**
     * Optimize an uploaded image to WebP (resized to maxDim) if PHP GD WebP is available.
     * Falls back to original file bytes and detected MIME type if GD WebP is unavailable.
     *
     * @return array{data: string, mime: string, ext: string}
     * @throws Exception
     */
    public static function prepareImageForUpload(string $filePath, string $originalMime, int $maxDim = 1600, int $quality = 82): array {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new Exception("Unable to read uploaded image file.");
        }

        $mimeToExt = [
            'image/webp' => 'webp',
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/gif'  => 'gif',
        ];
        $fallbackExt = $mimeToExt[strtolower($originalMime)] ?? 'bin';

        if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            return [
                'data' => $raw,
                'mime' => $originalMime,
                'ext'  => $fallbackExt,
            ];
        }

        $img = @imagecreatefromstring($raw);
        if (!$img) {
            return [
                'data' => $raw,
                'mime' => $originalMime,
                'ext'  => $fallbackExt,
            ];
        }

        $width = imagesx($img);
        $height = imagesy($img);

        if ($width > $maxDim || $height > $maxDim) {
            $scale = min($maxDim / $width, $maxDim / $height);
            $newW = max(1, (int) round($width * $scale));
            $newH = max(1, (int) round($height * $scale));
            $resized = imagecreatetruecolor($newW, $newH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($img);
            $img = $resized;
        } else {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }

        ob_start();
        $ok = imagewebp($img, null, $quality);
        $webpData = ob_get_clean();
        imagedestroy($img);

        if ($ok && is_string($webpData) && $webpData !== '') {
            return [
                'data' => $webpData,
                'mime' => 'image/webp',
                'ext'  => 'webp',
            ];
        }

        return [
            'data' => $raw,
            'mime' => $originalMime,
            'ext'  => $fallbackExt,
        ];
    }
}
