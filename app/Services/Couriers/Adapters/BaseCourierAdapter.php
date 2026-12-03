<?php

namespace App\Services\Couriers\Adapters;

use App\Http\Controllers\Mock\MockCourierController;
use App\Models\CourierApiLog;
use App\Services\Couriers\Contracts\CourierInterface;
use App\Services\Couriers\Exceptions\CourierApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

abstract class BaseCourierAdapter implements CourierInterface
{
    /**
     * Resolve fully qualified URL for courier endpoints.
     */
    protected function getBaseUrl(): string
    {
        if ($customBase = env('COURIER_MOCK_BASE_URL')) {
            return rtrim($customBase, '/');
        }

        if (app()->bound('request')) {
            $request = request();
            $host = $request->getHost();
            if (! empty($host)) {
                return rtrim($request->schemeAndHttpHost(), '/');
            }
        }

        $configured = config('couriers.base_url');
        if (! empty($configured) && ! in_array(rtrim($configured, '/'), ['http://localhost', 'https://localhost'])) {
            return rtrim($configured, '/');
        }

        return 'http://127.0.0.1:8000';
    }

    /**
     * Detect Windows single-threaded PHP built-in server calling its own /mock/ route.
     */
    protected function shouldBypassLoopbackOnWindowsCliServer(string $endpoint): bool
    {
        return ! app()->environment('testing')
            && PHP_SAPI === 'cli-server'
            && PHP_OS_FAMILY === 'Windows'
            && str_contains($endpoint, '/mock/');
    }

    /**
     * Invoke MockCourierController directly when local HTTP loopback fails or deadlocks on Windows artisan serve.
     */
    protected function invokeLocalMockController(string $endpoint, array $payload): ?array
    {
        if (app()->environment('testing') || ! str_contains($endpoint, '/mock/')) {
            return null;
        }

        $mockController = app(MockCourierController::class);
        $req = Request::create($endpoint, 'POST', $payload);
        $req->headers->set('X-Mock-No-Delay', '1');
        $req->headers->set('X-Mock-Force-Success', '1');

        $methodMap = [
            '/delhivery/bookings' => 'delhiveryBooking',
            '/bluedart/bookings' => 'bluedartBooking',
            '/dtdc/bookings' => 'dtdcBooking',
            '/delhivery/rates' => 'delhiveryRates',
            '/bluedart/rates' => 'bluedartRates',
            '/dtdc/rates' => 'dtdcRates',
        ];

        foreach ($methodMap as $path => $method) {
            if (str_contains($endpoint, $path)) {
                $internalRes = $mockController->{$method}($req);

                if ($internalRes instanceof JsonResponse && $internalRes->getStatusCode() === 200) {
                    return $internalRes->getData(true);
                }
            }
        }

        return null;
    }

    /**
     * Executes HTTP POST call with timeout, exponential backoff retries, and comprehensive audit logging.
     * Design decision: Centralizing retry logic and courier_api_logs logging ensures every external interaction is audited.
     */
    protected function postWithLogging(string $endpoint, array $payload): array
    {
        $startTime = microtime(true);
        $statusCode = null;
        $responseBody = null;
        $success = false;

        $timeout = config('couriers.timeout', 6);
        $retries = config('couriers.retries', 2);
        $backoffMs = config('couriers.retry_backoff_ms', 100);

        try {
            if ($this->shouldBypassLoopbackOnWindowsCliServer($endpoint)) {
                $mockData = $this->invokeLocalMockController($endpoint, $payload);
                if ($mockData !== null) {
                    $statusCode = 200;
                    $responseBody = $mockData;
                    $success = true;

                    return $responseBody;
                }
            }

            $response = Http::timeout($timeout)
                ->retry(
                    $retries,
                    $backoffMs,
                    fn (Throwable $exception) => $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->status() >= 500),
                    throw: false
                )
                ->post($endpoint, $payload);

            $statusCode = $response->status();
            $responseBody = $response->json() ?? ['raw' => $response->body()];
            $success = $response->successful();

            // Local fallback if mock HTTP returned 404 (e.g. Apache port 80 interception on Windows localhost)
            if (! $success && $statusCode === 404) {
                $mockData = $this->invokeLocalMockController($endpoint, $payload);
                if ($mockData !== null) {
                    $statusCode = 200;
                    $responseBody = $mockData;
                    $success = true;
                }
            }

            if (! $success) {
                throw new CourierApiException(
                    message: "Courier {$this->getIdentifier()} returned HTTP {$statusCode}: " . ($responseBody['error'] ?? $response->body()),
                    statusCode: $statusCode,
                    courier: $this->getIdentifier(),
                    rawResponse: $responseBody
                );
            }

            return $responseBody;
        } catch (Throwable $e) {
            if ($e instanceof ConnectionException || ($e instanceof CourierApiException && $e->statusCode === 404)) {
                $mockData = $this->invokeLocalMockController($endpoint, $payload);
                if ($mockData !== null) {
                    $statusCode = 200;
                    $responseBody = $mockData;
                    $success = true;

                    return $responseBody;
                }
            }

            if ($e instanceof RequestException && $e->response) {
                $statusCode = $e->response->status();
                $responseBody = $e->response->json() ?? ['raw' => $e->response->body()];
            }

            if (! ($e instanceof CourierApiException)) {
                $e = new CourierApiException(
                    message: "Courier {$this->getIdentifier()} request failed: {$e->getMessage()}",
                    statusCode: $statusCode ?? 500,
                    courier: $this->getIdentifier(),
                    rawResponse: $responseBody
                );
            }

            throw $e;
        } finally {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);

            // Log every call to courier_api_logs
            CourierApiLog::create([
                'courier' => $this->getIdentifier(),
                'endpoint' => $endpoint,
                'request' => $payload,
                'response' => $responseBody ?? ['error' => 'No response received'],
                'status_code' => $statusCode,
                'duration_ms' => $durationMs,
                'success' => $success,
            ]);
        }
    }
}
