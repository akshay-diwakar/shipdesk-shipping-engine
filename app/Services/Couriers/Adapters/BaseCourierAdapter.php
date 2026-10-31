<?php

namespace App\Services\Couriers\Adapters;

use App\Models\CourierApiLog;
use App\Services\Couriers\Contracts\CourierInterface;
use App\Services\Couriers\Exceptions\CourierApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

abstract class BaseCourierAdapter implements CourierInterface
{
    /**
     * Resolve fully qualified URL for courier endpoints.
     */
    protected function getBaseUrl(): string
    {
        return rtrim(config('couriers.base_url', url('/')), '/');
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
