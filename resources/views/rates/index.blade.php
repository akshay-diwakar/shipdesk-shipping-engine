@extends('layouts.app')

@section('title', 'Shipping Rate Calculator')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Shipping Rate Calculator</h1>
            <p class="text-sm text-slate-400 mt-1">Parallel dispatch querying Delhivery, Blue Dart, and DTDC with PIN code validation.</p>
        </div>
        <a href="{{ route('web.shipments.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-blue-500/25 transition">
            + Direct Booking Form
        </a>
    </div>

    <!-- Grid: Form & Real-time Comparison -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Card -->
        <div class="bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
            <h2 class="text-base font-bold text-white mb-4 flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                <span>Package & Route Details</span>
            </h2>

            <form id="rateForm" onsubmit="calculateRates(event)" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Pickup PIN *</label>
                        <input type="text" id="pickup_pincode" name="pickup_pincode" value="110001" maxlength="6" required
                               placeholder="e.g. 110001"
                               class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3.5 py-2 text-sm text-white font-mono outline-none">
                        <span class="text-[10px] text-slate-500">Origin postal code</span>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Delivery PIN *</label>
                        <input type="text" id="delivery_pincode" name="delivery_pincode" value="400001" maxlength="6" required
                               placeholder="e.g. 400001"
                               class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3.5 py-2 text-sm text-white font-mono outline-none">
                        <span class="text-[10px] text-slate-500">Destination postal code</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Actual Weight (KG) *</label>
                    <input type="number" id="weight_kg" name="weight_kg" value="0.5" step="0.05" min="0.05" max="50" required
                           class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3.5 py-2 text-sm text-white font-mono outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Dimensions (L × W × H in CM)</label>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="number" id="length_cm" placeholder="Length" value="15" min="1"
                               class="bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-2.5 py-2 text-xs text-white font-mono outline-none text-center">
                        <input type="number" id="width_cm" placeholder="Width" value="10" min="1"
                               class="bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-2.5 py-2 text-xs text-white font-mono outline-none text-center">
                        <input type="number" id="height_cm" placeholder="Height" value="5" min="1"
                               class="bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-2.5 py-2 text-xs text-white font-mono outline-none text-center">
                    </div>
                    <span class="text-[10px] text-slate-500">Volumetric weight calculation factor (/5000)</span>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Payment Mode</label>
                    <select id="payment_mode" class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl px-3.5 py-2 text-sm text-white outline-none">
                        <option value="prepaid" selected>Prepaid</option>
                        <option value="cod">Cash on Delivery (COD)</option>
                    </select>
                </div>

                <div class="pt-2">
                    <button type="submit" id="submitBtn" class="w-full py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl text-sm shadow-lg shadow-blue-500/25 transition flex items-center justify-center space-x-2">
                        <span id="btnText">Calculate Best Carrier Rates</span>
                        <div id="btnSpinner" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                    </button>
                </div>
            </form>
        </div>

        <!-- Rate Comparison Cards -->
        <div class="lg:col-span-2 space-y-4">
            <div id="emptyState" class="bg-slate-950/60 border border-slate-800 rounded-2xl p-12 text-center flex flex-col items-center justify-center h-full min-h-[360px]">
                <div class="w-16 h-16 bg-blue-500/10 rounded-2xl flex items-center justify-center text-3xl mb-4 text-blue-400">
                    🚚
                </div>
                <h3 class="text-base font-bold text-white">Compare Multi-Carrier Rates Instantly</h3>
                <p class="text-xs text-slate-400 max-w-sm mt-1">
                    Enter the pickup & delivery pincodes to query Delhivery, Blue Dart, and DTDC simultaneously via parallel HTTP pool.
                </p>
            </div>

            <!-- Results Container -->
            <div id="resultsContainer" class="hidden space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-white flex items-center space-x-2">
                        <span>Available Carrier Options</span>
                        <span id="ratesCount" class="text-xs font-mono bg-blue-500/20 text-blue-400 px-2.5 py-0.5 rounded-full"></span>
                    </h2>
                    <span class="text-xs text-slate-400">Sorted by lowest cost</span>
                </div>

                <!-- Carrier Cards Grid -->
                <div id="cardsGrid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>

                <!-- Warnings if any carrier failed -->
                <div id="warningsBox" class="hidden p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl text-xs text-amber-300"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function calculateRates(event) {
        event.preventDefault();

        const pickup = document.getElementById('pickup_pincode').value;
        const delivery = document.getElementById('delivery_pincode').value;
        const weight = document.getElementById('weight_kg').value;
        const length = document.getElementById('length_cm').value;
        const width = document.getElementById('width_cm').value;
        const height = document.getElementById('height_cm').value;
        const paymentMode = document.getElementById('payment_mode').value;

        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');

        submitBtn.disabled = true;
        btnText.innerText = 'Querying Carriers...';
        btnSpinner.classList.remove('hidden');

        try {
            const res = await fetch('{{ route('web.rates.calculate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    pickup_pincode: pickup,
                    delivery_pincode: delivery,
                    weight_kg: weight,
                    length_cm: length,
                    width_cm: width,
                    height_cm: height,
                    payment_mode: paymentMode
                })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                alert(data.message || 'Validation error calculating rates.');
                return;
            }

            document.getElementById('emptyState').classList.add('hidden');
            const resultsContainer = document.getElementById('resultsContainer');
            resultsContainer.classList.remove('hidden');

            document.getElementById('ratesCount').innerText = `${data.rates.length} options`;

            // Render carrier cards
            const cardsGrid = document.getElementById('cardsGrid');
            cardsGrid.innerHTML = data.rates.map((rate, idx) => `
                <div class="bg-slate-950/80 border ${idx === 0 ? 'border-emerald-500/50 shadow-emerald-500/10' : 'border-slate-800'} p-5 rounded-2xl flex flex-col justify-between shadow-xl relative">
                    ${idx === 0 ? '<span class="absolute -top-2.5 right-4 bg-emerald-500 text-slate-950 font-bold text-[10px] uppercase tracking-wider px-2 py-0.5 rounded-full">Best Value</span>' : ''}
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">${rate.courier_name}</span>
                            <span class="text-xs text-slate-400 font-mono">${rate.courier_id}</span>
                        </div>
                        <div class="text-3xl font-extrabold font-mono text-emerald-400 mb-1">
                            ₹${rate.rate}
                        </div>
                        <div class="text-xs text-slate-400 mb-4 flex items-center space-x-1">
                            <span>⏱️ Est. Delivery:</span>
                            <span class="font-semibold text-white">${rate.estimated_days} business days</span>
                        </div>
                        <div class="text-[11px] text-slate-500 space-y-1 border-t border-slate-800/80 pt-3">
                            <div>• Real-time tracking included</div>
                            <div>• Electronic POD support</div>
                        </div>
                    </div>
                    <div class="pt-5">
                        <a href="/shipments/create?courier=${rate.courier_id}&pickup=${pickup}&delivery=${delivery}&weight=${weight}&amount=${rate.rate}"
                           class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-semibold shadow transition flex items-center justify-center space-x-1.5">
                            <span>Book with ${rate.courier_name}</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            `).join('');

            // Render warnings
            const warningsBox = document.getElementById('warningsBox');
            if (data.warnings && data.warnings.length > 0) {
                warningsBox.classList.remove('hidden');
                warningsBox.innerHTML = `<strong>Notice:</strong> ${data.warnings.join('; ')}`;
            } else {
                warningsBox.classList.add('hidden');
            }

        } catch (e) {
            alert('Network error while calculating rates.');
        } finally {
            submitBtn.disabled = false;
            btnText.innerText = 'Calculate Best Carrier Rates';
            btnSpinner.classList.add('hidden');
        }
    }
</script>
@endpush
