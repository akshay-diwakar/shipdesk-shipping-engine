<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WebDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Base query - if seller, global scope already isolates shipments; if admin, sees all
        $shipmentsQuery = Shipment::query();

        // Status counts
        $statusCounts = (clone $shipmentsQuery)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalShipments = array_sum($statusCounts);
        $deliveredCount = $statusCounts['delivered'] ?? 0;
        $inTransitCount = $statusCounts['in_transit'] ?? 0;
        $pendingCount = ($statusCounts['pending'] ?? 0) + ($statusCounts['manifested'] ?? 0);

        // Wallet info
        $wallet = $user->wallet;
        $walletBalance = $wallet ? $wallet->balance : 0.00;

        // 30-day activity trend for visual chart
        $thirtyDaysAgo = Carbon::now()->subDays(30)->startOfDay();
        $dailyTrends = (clone $shipmentsQuery)
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();

        $chartLabels = [];
        $chartData = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = Carbon::now()->subDays($i)->format('Y-m-d');
            $chartLabels[] = Carbon::now()->subDays($i)->format('M d');
            $match = $dailyTrends->firstWhere('date', $d);
            $chartData[] = $match ? (int) $match->total : 0;
        }

        // Recent 10 shipments
        $recentShipments = (clone $shipmentsQuery)
            ->orderBy('created_at', 'DESC')
            ->limit(10)
            ->get();

        // Admin-specific counts
        $totalSellers = $user->isAdmin() ? User::where('role', 'seller')->count() : 0;

        return view('dashboard.index', compact(
            'user',
            'totalShipments',
            'deliveredCount',
            'inTransitCount',
            'pendingCount',
            'walletBalance',
            'chartLabels',
            'chartData',
            'recentShipments',
            'totalSellers'
        ));
    }
}
