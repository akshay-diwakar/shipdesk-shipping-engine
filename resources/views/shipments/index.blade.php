@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Shipments Management</h1>
            <p class="text-sm text-slate-400 mt-1">Multi-carrier order telemetry, status tracking, and label printing.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('web.rates') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-xl text-sm font-semibold transition">
                Check Rates
            </a>
            <a href="{{ route('web.shipments.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-blue-500/25 transition">
                + Book Shipment
            </a>
        </div>
    </div>

    <!-- Search & Filters Bar -->
    <div class="bg-slate-950/60 border border-slate-800 p-5 rounded-2xl">
        <form method="GET" action="{{ route('web.shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-400 mb-1">Search AWB</label>
                <input type="text" name="awb" value="{{ request('awb') }}" placeholder="AWB-XXXX..."
                       class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3 py-2 text-xs text-white font-mono outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-400 mb-1">Filter by Status</label>
                <select name="status" class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3 py-2 text-xs text-white outline-none">
                    <option value="">All Statuses</option>
                    <option value="booked" {{ request('status') === 'booked' ? 'selected' : '' }}>Booked</option>
                    <option value="manifested" {{ request('status') === 'manifested' ? 'selected' : '' }}>Manifested</option>
                    <option value="in_transit" {{ request('status') === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                    <option value="out_for_delivery" {{ request('status') === 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                    <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-400 mb-1">Filter by Courier</label>
                <select name="courier" class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3 py-2 text-xs text-white outline-none">
                    <option value="">All Couriers</option>
                    <option value="courier-a" {{ request('courier') === 'courier-a' ? 'selected' : '' }}>Courier A</option>
                    <option value="courier-b" {{ request('courier') === 'courier-b' ? 'selected' : '' }}>Courier B</option>
                    <option value="courier-c" {{ request('courier') === 'courier-c' ? 'selected' : '' }}>Courier C</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-400 mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ request('from_date') }}"
                       class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3 py-2 text-xs text-white outline-none">
            </div>

            <div class="flex items-end space-x-2">
                <button type="submit" class="flex-1 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold transition">
                    Filter
                </button>
                @if(request()->anyFilled(['awb', 'status', 'courier', 'from_date', 'to_date']))
                <a href="{{ route('web.shipments.index') }}" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded-xl text-xs font-medium transition" title="Clear Filters">
                    &times;
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <th class="py-3 px-6 font-semibold">AWB</th>
                        <th class="py-3 px-6 font-semibold">Courier</th>
                        <th class="py-3 px-6 font-semibold">Route</th>
                        <th class="py-3 px-6 font-semibold">Weight</th>
                        <th class="py-3 px-6 font-semibold">Amount</th>
                        <th class="py-3 px-6 font-semibold">Status</th>
                        <th class="py-3 px-6 font-semibold">Date</th>
                        <th class="py-3 px-6 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-sm">
                    @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-900/40 transition">
                        <td class="py-3.5 px-6 font-mono text-xs font-bold text-blue-400">
                            <a href="{{ route('web.shipments.show', $shipment) }}" class="hover:underline">
                                {{ $shipment->awb }}
                            </a>
                        </td>
                        <td class="py-3.5 px-6">
                            <span class="inline-block px-2.5 py-1 rounded-md text-xs font-medium uppercase
                                {{ $shipment->courier === 'courier-a' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' : '' }}
                                {{ $shipment->courier === 'courier-b' ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : '' }}
                                {{ $shipment->courier === 'courier-c' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : '' }}">
                                {{ $shipment->courier }}
                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-300 font-mono">
                            {{ $shipment->pickup_pincode }} &rarr; {{ $shipment->delivery_pincode }}
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-300">
                            {{ $shipment->weight_grams / 1000 }} kg
                        </td>
                        <td class="py-3.5 px-6 text-xs font-mono font-bold text-white">
                            ₹{{ number_format($shipment->amount, 2) }}
                        </td>
                        <td class="py-3.5 px-6">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize
                                {{ $shipment->status === 'delivered' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : '' }}
                                {{ $shipment->status === 'in_transit' ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : '' }}
                                {{ in_array($shipment->status, ['manifested', 'pending', 'booked']) ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : '' }}
                                {{ in_array($shipment->status, ['cancelled', 'rto', 'lost']) ? 'bg-red-500/10 text-red-400 border border-red-500/20' : '' }}">
                                {{ str_replace('_', ' ', $shipment->status) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-400">
                            {{ $shipment->created_at->format('M d, Y') }}
                        </td>
                        <td class="py-3.5 px-6 text-right space-x-2">
                            <a href="{{ route('web.shipments.show', $shipment) }}" class="text-xs text-blue-400 hover:text-blue-300 font-medium">
                                Track
                            </a>
                            <span class="text-slate-700">|</span>
                            <a href="{{ route('web.shipments.label', $shipment) }}" target="_blank" class="text-xs text-slate-400 hover:text-slate-200 font-medium">
                                Label
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-sm text-slate-500">
                            No shipments match the filter criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($shipments->hasPages())
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            {{ $shipments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
