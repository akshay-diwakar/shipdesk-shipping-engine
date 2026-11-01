<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DashboardResource;
use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Cache TTL in seconds (5 minutes).
     */
    public const CACHE_TTL_SECONDS = 300;

    /**
     * Retrieve status counts and 30-day revenue metrics.
     * Design decision: Leverages Redis 5-minute cache; admin receives global aggregates while seller
     * scope automatically restricts queries to their own tenant via SellerShipmentScope.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $cacheKey = $isAdmin ? 'dashboard:admin' : "dashboard:seller:{$user->id}";

        $cacheStore = config('cache.default') === 'redis' ? 'redis' : config('cache.default');

        $data = Cache::store($cacheStore)->remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($isAdmin) {
            $startDate = Carbon::now()->subDays(30)->startOfDay();

            // 1. Status counts
            $statuses = ['booked', 'in_transit', 'delivered', 'cancelled'];
            $counts = Shipment::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->pluck('count', 'status')
                ->all();

            $statusCounts = [];
            foreach ($statuses as $st) {
                $statusCounts[$st] = (int) ($counts[$st] ?? 0);
            }

            // 2. Revenue per day for the last 30 days
            $dailyStats = Shipment::where('created_at', '>=', $startDate)
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as shipments_count'),
                    DB::raw('COALESCE(SUM(amount), 0) as total_revenue')
                )
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->map(fn ($row) => [
                    'date' => (string) $row->date,
                    'shipments_count' => (int) $row->shipments_count,
                    'total_revenue' => round((float) $row->total_revenue, 2),
                ])
                ->values()
                ->all();

            return [
                'scope' => $isAdmin ? 'global' : 'seller',
                'cached_at' => Carbon::now()->toIso8601String(),
                'status_counts' => $statusCounts,
                'revenue_per_day' => $dailyStats,
            ];
        });

        return (new DashboardResource($data))->response();
    }
}
