<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebAdminController extends Controller
{
    public function sellers(Request $request): View
    {
        $sellers = User::where('role', 'seller')
            ->with(['wallet'])
            ->withCount('shipments')
            ->orderBy('created_at', 'DESC')
            ->paginate(20);

        return view('admin.sellers', compact('sellers'));
    }
}
