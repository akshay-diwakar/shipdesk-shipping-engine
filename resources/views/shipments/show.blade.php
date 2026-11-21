@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->awb)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <div class="flex items-center space-x-3">
                <span class="text-xs font-bold px-2.5 py-1 rounded-md uppercase bg-blue-500/10 text-blue-400 border border-blue-500/20">
                    {{ $shipment->courier }}
                </span>
                <h1 class="text-xl sm:text-2xl font-bold font-mono text-white tracking-tight">{{ $shipment->awb }}</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Booked on {{ $shipment->created_at->format('M d, Y h:i A') }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('web.shipments.index') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold transition">
                &larr; All Shipments
            </a>
            <a href="{{ route('web.shipments.label', $shipment) }}" target="_blank" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow transition flex items-center space-x-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Print Shipping Label</span>
            </a>
        </div>
    </div>

    <!-- Quick Stats Summary -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-slate-950/60 border border-slate-800 p-4 rounded-xl">
            <div class="text-[11px] font-medium text-slate-400 uppercase">Current Status</div>
            <div class="text-base font-bold capitalize mt-1
                {{ $shipment->status === 'delivered' ? 'text-emerald-400' : '' }}
                {{ $shipment->status === 'in_transit' ? 'text-cyan-400' : '' }}
                {{ in_array($shipment->status, ['manifested', 'pending', 'booked']) ? 'text-blue-400' : '' }}
                {{ in_array($shipment->status, ['cancelled', 'rto', 'lost']) ? 'text-red-400' : '' }}">
                {{ str_replace('_', ' ', $shipment->status) }}
            </div>
        </div>
        <div class="bg-slate-950/60 border border-slate-800 p-4 rounded-xl">
            <div class="text-[11px] font-medium text-slate-400 uppercase">Routing</div>
            <div class="text-base font-bold font-mono text-white mt-1">{{ $shipment->pickup_pincode }} &rarr; {{ $shipment->delivery_pincode }}</div>
        </div>
        <div class="bg-slate-950/60 border border-slate-800 p-4 rounded-xl">
            <div class="text-[11px] font-medium text-slate-400 uppercase">Weight</div>
            <div class="text-base font-bold font-mono text-white mt-1">{{ $shipment->weight_grams / 1000 }} kg</div>
        </div>
        <div class="bg-slate-950/60 border border-slate-800 p-4 rounded-xl">
            <div class="text-[11px] font-medium text-slate-400 uppercase">Amount (Mode)</div>
            <div class="text-base font-bold font-mono text-emerald-400 mt-1">₹{{ number_format($shipment->amount, 2) }} <span class="text-xs text-slate-400 uppercase">({{ $shipment->payment_mode }})</span></div>
        </div>
    </div>

    <!-- Milestone Visual Progress Bar -->
    <div class="bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <h2 class="text-sm font-bold text-white mb-6 uppercase tracking-wider">Milestone Progress</h2>
        
        @php
            $statuses = ['booked' => 1, 'manifested' => 2, 'in_transit' => 3, 'out_for_delivery' => 4, 'delivered' => 5];
            $currentStep = $statuses[$shipment->status] ?? 3;
        @endphp

        <div class="relative flex items-center justify-between">
            <div class="absolute left-0 top-1/2 -translate-y-1/2 h-1 bg-slate-800 w-full z-0"></div>
            <div class="absolute left-0 top-1/2 -translate-y-1/2 h-1 bg-blue-500 z-0 transition-all duration-500" style="width: {{ ($currentStep - 1) * 25 }}%;"></div>

            <!-- Steps -->
            @foreach(['Booked', 'Manifested', 'In Transit', 'Out for Delivery', 'Delivered'] as $idx => $label)
            @php $stepNum = $idx + 1; @endphp
            <div class="relative z-10 flex flex-col items-center">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition
                    {{ $stepNum <= $currentStep ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/40' : 'bg-slate-800 text-slate-400' }}">
                    @if($stepNum < $currentStep)
                        ✓
                    @else
                        {{ $stepNum }}
                    @endif
                </div>
                <span class="text-[11px] font-medium mt-2 {{ $stepNum <= $currentStep ? 'text-white' : 'text-slate-500' }}">
                    {{ $label }}
                </span>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Status History Audit Trail -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="p-6 border-b border-slate-800">
            <h2 class="text-base font-bold text-white">Carrier Telemetry & Status Logs</h2>
            <p class="text-xs text-slate-400">Chronological lifecycle history of this package</p>
        </div>

        <div class="p-6">
            <ol class="relative border-l border-slate-800 ml-4 space-y-6">
                @foreach($shipment->statusHistories->sortByDesc('created_at') as $history)
                <li class="mb-6 ml-6">
                    <span class="absolute -left-3 flex items-center justify-center w-6 h-6 rounded-full bg-slate-900 border border-blue-500/50 text-blue-400 text-xs">
                        ●
                    </span>
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-white capitalize">{{ str_replace('_', ' ', $history->status) }}</span>
                        <time class="text-xs font-mono text-slate-500">{{ $history->created_at->format('M d, Y • h:i:s A') }}</time>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">{{ $history->note ?: 'Status updated by carrier gateway.' }}</p>
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
@endsection
