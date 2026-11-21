@extends('layouts.app')

@section('title', 'Admin - Seller Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-bold text-white tracking-tight">Registered Sellers Overview</h1>
                <span class="text-xs bg-amber-500/20 text-amber-400 border border-amber-500/30 px-2.5 py-0.5 rounded-full uppercase font-bold">
                    Admin Portal
                </span>
            </div>
            <p class="text-sm text-slate-400 mt-1">Global monitoring of seller accounts, wallet balances, and shipment volumes.</p>
        </div>
        <div class="text-sm font-mono text-slate-400 bg-slate-900 border border-slate-800 px-4 py-2 rounded-xl">
            Total Sellers: <strong class="text-white">{{ $sellers->total() }}</strong>
        </div>
    </div>

    <!-- Sellers Table -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <th class="py-3 px-6 font-semibold">Seller ID</th>
                        <th class="py-3 px-6 font-semibold">Name</th>
                        <th class="py-3 px-6 font-semibold">Email</th>
                        <th class="py-3 px-6 font-semibold">Wallet Balance</th>
                        <th class="py-3 px-6 font-semibold">Total Shipments</th>
                        <th class="py-3 px-6 font-semibold text-right">Joined Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-sm">
                    @forelse($sellers as $seller)
                    <tr class="hover:bg-slate-900/40 transition">
                        <td class="py-3.5 px-6 font-mono text-xs text-slate-400">
                            #{{ $seller->id }}
                        </td>
                        <td class="py-3.5 px-6 font-medium text-white">
                            {{ $seller->name }}
                        </td>
                        <td class="py-3.5 px-6 font-mono text-xs text-blue-400">
                            {{ $seller->email }}
                        </td>
                        <td class="py-3.5 px-6 font-mono font-bold text-emerald-400">
                            ₹{{ number_format($seller->wallet?->balance ?? 0, 2) }}
                        </td>
                        <td class="py-3.5 px-6 font-mono text-xs text-slate-300">
                            {{ number_format($seller->shipments_count) }}
                        </td>
                        <td class="py-3.5 px-6 text-right text-xs text-slate-500">
                            {{ $seller->created_at->format('M d, Y') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-sm text-slate-500">
                            No sellers registered yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sellers->hasPages())
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            {{ $sellers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
