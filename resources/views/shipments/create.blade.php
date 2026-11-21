@extends('layouts.app')

@section('title', 'Book Shipment')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Create & Book Shipment</h1>
            <p class="text-sm text-slate-400 mt-1">Instant AWB generation with atomic wallet deduction and distributed lock.</p>
        </div>
        <div class="text-right">
            <span class="text-xs text-slate-400 block">Current Wallet Balance</span>
            <span class="text-lg font-bold font-mono text-emerald-400">₹{{ number_format($walletBalance, 2) }}</span>
        </div>
    </div>

    <!-- Booking Form -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl p-6 sm:p-8">
        <form method="POST" action="{{ route('web.shipments.store') }}" class="space-y-6">
            @csrf

            <!-- Courier Selection -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">1. Select Courier Partner *</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="courier" value="courier-a" {{ $courier === 'courier-a' ? 'checked' : '' }} class="peer sr-only">
                        <div class="p-4 bg-slate-900 border border-slate-800 peer-checked:border-blue-500 peer-checked:bg-blue-500/10 rounded-xl transition">
                            <div class="font-bold text-sm text-white">Courier A</div>
                            <div class="text-xs text-slate-400 mt-1">Express Air • 1-2 days</div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="courier" value="courier-b" {{ $courier === 'courier-b' ? 'checked' : '' }} class="peer sr-only">
                        <div class="p-4 bg-slate-900 border border-slate-800 peer-checked:border-blue-500 peer-checked:bg-blue-500/10 rounded-xl transition">
                            <div class="font-bold text-sm text-white">Courier B</div>
                            <div class="text-xs text-slate-400 mt-1">Surface Cargo • 2-3 days</div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="courier" value="courier-c" {{ $courier === 'courier-c' ? 'checked' : '' }} class="peer sr-only">
                        <div class="p-4 bg-slate-900 border border-slate-800 peer-checked:border-blue-500 peer-checked:bg-blue-500/10 rounded-xl transition">
                            <div class="font-bold text-sm text-white">Courier C</div>
                            <div class="text-xs text-slate-400 mt-1">Economy Saver • 3-4 days</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Route & Package Details -->
            <div class="border-t border-slate-800 pt-6">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-4">2. Route & Package Specifications</label>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Pickup PIN *</label>
                        <input type="text" name="pickup_pincode" value="{{ old('pickup_pincode', $pickupPincode) }}" required maxlength="6"
                               class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white font-mono outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Delivery PIN *</label>
                        <input type="text" name="delivery_pincode" value="{{ old('delivery_pincode', $deliveryPincode) }}" required maxlength="6"
                               class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white font-mono outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Weight (KG) *</label>
                        <input type="number" name="weight_kg" value="{{ old('weight_kg', $weightKg) }}" step="0.05" min="0.05" required
                               class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white font-mono outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1">Freight Cost (₹) *</label>
                        <input type="number" name="amount" value="{{ old('amount', $amount) }}" step="0.5" min="1" required
                               class="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-sm text-white font-mono outline-none focus:border-blue-500">
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-xs font-medium text-slate-400 mb-1">Payment Mode *</label>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center space-x-2 text-sm text-slate-300 cursor-pointer">
                            <input type="radio" name="payment_mode" value="prepaid" checked class="text-blue-600 focus:ring-0">
                            <span>Prepaid</span>
                        </label>
                        <label class="flex items-center space-x-2 text-sm text-slate-300 cursor-pointer">
                            <input type="radio" name="payment_mode" value="cod" class="text-blue-600 focus:ring-0">
                            <span>Cash on Delivery (COD)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Sender & Recipient Addresses -->
            <div class="border-t border-slate-800 pt-6">
                <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-4">3. Sender & Recipient Details</label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Sender -->
                    <div class="bg-slate-900/60 p-4 border border-slate-800 rounded-xl space-y-3">
                        <div class="text-xs font-bold text-blue-400 uppercase">Sender (Pickup)</div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Sender Name *</label>
                            <input type="text" name="sender_name" value="{{ old('sender_name', Auth::user()->name) }}" required
                                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Sender Phone *</label>
                            <input type="text" name="sender_phone" value="{{ old('sender_phone', '+91 9876543210') }}" required
                                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Complete Pickup Address *</label>
                            <textarea name="sender_address" rows="2" required
                                      class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">{{ old('sender_address', 'Plot 42, Okhla Industrial Area Phase III, New Delhi') }}</textarea>
                        </div>
                    </div>

                    <!-- Recipient -->
                    <div class="bg-slate-900/60 p-4 border border-slate-800 rounded-xl space-y-3">
                        <div class="text-xs font-bold text-cyan-400 uppercase">Recipient (Destination)</div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Recipient Name *</label>
                            <input type="text" name="recipient_name" value="{{ old('recipient_name', 'Rahul Sharma') }}" required
                                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Recipient Phone *</label>
                            <input type="text" name="recipient_phone" value="{{ old('recipient_phone', '+91 9123456789') }}" required
                                   class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-[11px] text-slate-400 mb-1">Complete Delivery Address *</label>
                            <textarea name="recipient_address" rows="2" required
                                      class="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500">{{ old('recipient_address', 'Flat 402, Sea View Apartments, Bandra West, Mumbai') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit & Confirmation -->
            <div class="border-t border-slate-800 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-slate-400">
                    Freight charge will be deducted from your wallet balance automatically.
                </div>
                <div class="flex items-center space-x-3 w-full sm:w-auto">
                    <a href="{{ route('web.shipments.index') }}" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-semibold transition text-center w-full sm:w-auto">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-blue-500/25 transition text-center w-full sm:w-auto">
                        Book Shipment & Generate AWB
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
