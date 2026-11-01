<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AdminSellerResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminSellerController extends Controller
{
    /**
     * List all sellers with their current wallet balances.
     * Design decision: Eager-loads wallet relationship to prevent N+1 queries during administrative reporting.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $sellers = User::where('role', 'seller')
            ->with('wallet')
            ->latest('id')
            ->paginate($perPage);

        return AdminSellerResource::collection($sellers);
    }
}
