<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    /**
     * Return JSON health status for database and Redis.
     * Status 200 if both OK, 503 otherwise.
     */
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'ok';
        $redisStatus = 'ok';
        $errors = [];

        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $dbStatus = 'error';
            $errors['database'] = [$e->getMessage()];
        }

        try {
            Redis::connection()->ping();
        } catch (Throwable $e) {
            $redisStatus = 'error';
            $errors['redis'] = [$e->getMessage()];
        }

        $isHealthy = ($dbStatus === 'ok' && $redisStatus === 'ok');

        return response()->json([
            'status' => $isHealthy ? 'ok' : 'error',
            'services' => [
                'database' => $dbStatus,
                'redis' => $redisStatus,
            ],
            'message' => $isHealthy ? 'All services operational.' : 'Service degraded.',
            'errors' => empty($errors) ? (object) [] : $errors,
        ], $isHealthy ? 200 : 503);
    }
}
