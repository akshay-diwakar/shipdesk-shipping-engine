<?php

namespace App\Services\Rates;

use App\Http\Controllers\Mock\MockCourierController;
use App\Models\CourierApiLog;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\RateCalculationDTO;
use App\Services\Pincode\PincodeService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class RateAggregatorService
{
    /**
     * Short TTL for rate quote cache (60 seconds).
     */
    public const RATE_CACHE_TTL_SECONDS = 60;

    public function __construct(
        protected CourierManager $courierManager,
        protected PincodeService $pincodeService,
    ) {}

    /**
     * Aggregate rates across all couriers in parallel using Http::pool.
     * Design decision: Parallel execution eliminates sequential latency bottleneck.
     * If individual couriers fail or timeout, partial results are returned alongside an informative warnings array.
     *
     * @return array{rates: array, warnings: list<string>}
     */
    public function getRates(RateCalculationDTO $dto): array
    {
        // 1. Validate pincodes using PincodeService
        $this->validatePincodes($dto->pickupPincode, $dto->deliveryPincode);

        // 2. Check short-lived Redis cache
        $cacheKey = $this->generateCacheKey($dto);
        $cacheStore = config('cache.default') === 'redis' ? 'redis' : config('cache.default');

        if ($cached = Cache::store($cacheStore)->get($cacheKey)) {
            return $cached;
        }

        // 3. Parallel dispatch via Http::pool (skip self-loopback on single-threaded Windows php artisan serve)
        $adapters = $this->courierManager->all();
        $startTimes = [];
        $timeout = config('couriers.timeout', 6);
        $retries = config('couriers.retries', 2);
        $backoffMs = config('couriers.retry_backoff_ms', 100);

        $bypassPool = ! app()->environment('testing')
            && PHP_SAPI === 'cli-server'
            && PHP_OS_FAMILY === 'Windows';

        $responses = $bypassPool ? [] : Http::pool(function (Pool $pool) use ($adapters, $dto, &$startTimes, $timeout, $retries, $backoffMs) {
            $poolRequests = [];
            foreach ($adapters as $identifier => $adapter) {
                $startTimes[$identifier] = microtime(true);
                $endpoint = $adapter->getRateEndpoint();
                $payload = $adapter->buildRatePayload($dto);

                $poolRequests[$identifier] = $pool->as($identifier)
                    ->timeout($timeout)
                    ->retry(
                        $retries,
                        $backoffMs,
                        fn (Throwable $exception) => $exception instanceof ConnectionException
                            || ($exception instanceof RequestException && $exception->response?->status() >= 500),
                        throw: false
                    )
                    ->post($endpoint, $payload);
            }

            return $poolRequests;
        });

        // 4. Process and audit log each courier response
        $rates = [];
        $warnings = [];

        foreach ($adapters as $identifier => $adapter) {
            $response = $responses[$identifier] ?? null;
            $startTime = $startTimes[$identifier] ?? microtime(true);
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);
            $endpoint = $adapter->getRateEndpoint();
            $payload = $adapter->buildRatePayload($dto);

            $responseData = null;
            $statusCode = $response instanceof Response ? $response->status() : null;

            if ($response instanceof Response && $response->successful()) {
                $responseData = $response->json() ?? [];
            } elseif (! app()->environment('testing') && str_contains($endpoint, '/mock/') && ($bypassPool || $statusCode === 404 || $statusCode === null)) {
                $responseData = $this->invokeLocalMockRates($identifier, $endpoint, $payload);
                if ($responseData !== null) {
                    $statusCode = 200;
                }
            }

            if ($responseData !== null) {
                CourierApiLog::create([
                    'courier' => $identifier,
                    'endpoint' => $endpoint,
                    'request' => $payload,
                    'response' => $responseData,
                    'status_code' => $statusCode,
                    'duration_ms' => $durationMs,
                    'success' => true,
                ]);

                try {
                    $rateDto = $adapter->parseRateResponse($responseData);
                    $rates[] = $rateDto->toArray();
                } catch (Throwable $parseError) {
                    $warnings[] = "Courier {$adapter->getDisplayName()} rate parsing failed: {$parseError->getMessage()}";
                }
            } else {
                $errorBody = $response instanceof Response ? ($response->json() ?? ['raw' => $response->body()]) : ['error' => 'Connection timed out or dropped'];

                CourierApiLog::create([
                    'courier' => $identifier,
                    'endpoint' => $endpoint,
                    'request' => $payload,
                    'response' => $errorBody,
                    'status_code' => $statusCode,
                    'duration_ms' => $durationMs,
                    'success' => false,
                ]);

                $warnings[] = "Courier {$adapter->getDisplayName()} unavailable (" . ($statusCode ? "HTTP {$statusCode}" : 'timeout/network error') . ').';
            }
        }

        // 5. Sort by price ascending
        usort($rates, fn ($a, $b) => $a['rate'] <=> $b['rate']);

        $result = [
            'rates' => $rates,
            'warnings' => $warnings,
        ];

        // 6. Cache in Redis with short TTL
        Cache::store($cacheStore)->put($cacheKey, $result, self::RATE_CACHE_TTL_SECONDS);

        return $result;
    }

    /**
     * Validate both pickup and delivery pincodes.
     */
    protected function validatePincodes(string $pickup, string $delivery): void
    {
        $errors = [];

        if (! $this->pincodeService->isValid($pickup)) {
            $errors['pickup_pincode'] = ['The pickup pincode is invalid or undeliverable.'];
        }

        if (! $this->pincodeService->isValid($delivery)) {
            $errors['delivery_pincode'] = ['The delivery pincode is invalid or undeliverable.'];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Generate cache key based on rate calculation parameters.
     */
    protected function generateCacheKey(RateCalculationDTO $dto): string
    {
        $hash = md5("{$dto->pickupPincode}_{$dto->deliveryPincode}_{$dto->weightGrams}_{$dto->paymentMode}");

        return "shipping_rates:{$hash}";
    }

    /**
     * Invoke local MockCourierController directly when Windows PHP built-in server cannot handle self-loopback or returns 404.
     */
    protected function invokeLocalMockRates(string $identifier, string $endpoint, array $payload): ?array
    {
        $mockController = app(MockCourierController::class);
        $req = Request::create($endpoint, 'POST', $payload);
        $req->headers->set('X-Mock-No-Delay', '1');
        $req->headers->set('X-Mock-Force-Success', '1');

        $methodMap = [
            'delhivery' => 'delhiveryRates',
            'bluedart' => 'bluedartRates',
            'dtdc' => 'dtdcRates',
        ];

        $method = $methodMap[$identifier] ?? null;
        if ($method === null) {
            return null;
        }

        $mockRes = $mockController->{$method}($req);

        return ($mockRes instanceof JsonResponse && $mockRes->getStatusCode() === 200)
            ? $mockRes->getData(true)
            : null;
    }
}
