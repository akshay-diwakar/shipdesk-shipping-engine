<?php

namespace App\Services\Pincode;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PincodeService
{
    /**
     * Cache TTL in seconds (24 hours).
     */
    public const CACHE_TTL_SECONDS = 86400;

    /**
     * Regex pattern for standard 6-digit Indian Postal PIN codes.
     */
    public const PINCODE_REGEX = '/^[1-9][0-9]{5}$/';

    /**
     * Verify whether a given pincode is deliverable.
     */
    public function isValid(string $pin): bool
    {
        $info = $this->lookup($pin);

        return (bool) ($info['valid'] ?? false);
    }

    /**
     * Look up pincode metadata via Postal Pincode API, cached in Redis for 24 hours.
     * Design decision: Uses Redis cache for 24h to avoid API rate limits.
     * Implements timeout + retry, and falls back gracefully to format validation if upstream is down.
     *
     * @return array{valid: bool, pincode: string, district?: string, state?: string, is_fallback: bool, message?: string}
     */
    public function lookup(string $pin): array
    {
        $pin = trim($pin);

        // Preliminary syntax check
        if (! preg_match(self::PINCODE_REGEX, $pin)) {
            return [
                'valid' => false,
                'pincode' => $pin,
                'is_fallback' => false,
                'message' => 'Invalid pincode format. Must be 6 digits and cannot start with 0.',
            ];
        }

        $cacheStore = config('cache.default') === 'redis' ? 'redis' : config('cache.default');

        try {
            return Cache::store($cacheStore)->remember(
                "pincode_lookup:{$pin}",
                self::CACHE_TTL_SECONDS,
                fn () => $this->fetchFromUpstream($pin)
            );
        } catch (Throwable $e) {
            // Redis cache failure fallback
            Log::warning("Pincode cache access failed: {$e->getMessage()}");

            return $this->fetchFromUpstream($pin);
        }
    }

    /**
     * Fetch postal data from external API with timeout, retry, and graceful degradation.
     */
    protected function fetchFromUpstream(string $pin): array
    {
        try {
            $response = Http::timeout(5)
                ->retry(2, 100, throw: false)
                ->get("https://api.postalpincode.in/pincode/{$pin}");

            if ($response->successful()) {
                $data = $response->json();

                if (is_array($data) && isset($data[0])) {
                    $status = $data[0]['Status'] ?? '';
                    $postOffices = $data[0]['PostOffice'] ?? null;

                    if ($status === 'Success' && ! empty($postOffices)) {
                        $primary = $postOffices[0];

                        return [
                            'valid' => true,
                            'pincode' => $pin,
                            'district' => $primary['District'] ?? null,
                            'state' => $primary['State'] ?? null,
                            'is_fallback' => false,
                        ];
                    }

                    if ($status === 'Error') {
                        return [
                            'valid' => false,
                            'pincode' => $pin,
                            'is_fallback' => false,
                            'message' => $data[0]['Message'] ?? 'Pincode not found.',
                        ];
                    }
                }
            }

            // Upstream returned unexpected response (e.g. 500 or rate limited): trigger graceful fallback
            return $this->gracefulFallback($pin, 'Upstream returned non-200 or invalid payload.');
        } catch (Throwable $e) {
            Log::warning("Pincode API failed for {$pin}: {$e->getMessage()}. Using graceful fallback.");

            return $this->gracefulFallback($pin, $e->getMessage());
        }
    }

    /**
     * Graceful fallback when upstream postal API is unavailable or timing out.
     * If pincode conforms to Indian 6-digit postal format, consider valid to avoid blocking checkout.
     */
    protected function gracefulFallback(string $pin, string $reason): array
    {
        $isValidFormat = (bool) preg_match(self::PINCODE_REGEX, $pin);

        return [
            'valid' => $isValidFormat,
            'pincode' => $pin,
            'district' => 'Unknown',
            'state' => 'Unknown',
            'is_fallback' => true,
            'message' => "Fallback applied due to postal service unavailability: {$reason}",
        ];
    }
}
