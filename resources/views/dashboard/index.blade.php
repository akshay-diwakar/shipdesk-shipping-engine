@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Welcome Header & Quick Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-bold text-white tracking-tight">Welcome, {{ $user->name }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase tracking-wider {{ $user->isAdmin() ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-blue-500/20 text-blue-400 border border-blue-500/30' }}">
                    {{ $user->role }}
                </span>
            </div>
            <p class="text-sm text-slate-400 mt-1">Multi-carrier shipping overview and real-time operations telemetry.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('web.rates') }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-xl text-sm font-semibold transition flex items-center space-x-2">
                <span>⚡ Rate Calculator</span>
            </a>
            <a href="{{ route('web.shipments.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-semibold shadow-lg shadow-blue-500/25 transition flex items-center space-x-2">
                <span>+ Book Shipment</span>
            </a>
        </div>
    </div>

    <!-- KPI Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
        <!-- Total Shipments -->
        <div class="bg-slate-950/60 border border-slate-800 p-5 rounded-2xl">
            <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Total Shipments</div>
            <div class="text-2xl font-bold font-mono text-white mt-2">{{ number_format($totalShipments) }}</div>
            <div class="text-xs text-blue-400 mt-1 font-medium">All-time volume</div>
        </div>

        <!-- In-Transit -->
        <div class="bg-slate-950/60 border border-slate-800 p-5 rounded-2xl">
            <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">In Transit</div>
            <div class="text-2xl font-bold font-mono text-cyan-400 mt-2">{{ number_format($inTransitCount) }}</div>
            <div class="text-xs text-slate-500 mt-1">On the road</div>
        </div>

        <!-- Delivered -->
        <div class="bg-slate-950/60 border border-slate-800 p-5 rounded-2xl">
            <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Delivered</div>
            <div class="text-2xl font-bold font-mono text-emerald-400 mt-2">{{ number_format($deliveredCount) }}</div>
            <div class="text-xs text-emerald-500/80 mt-1">Completed orders</div>
        </div>

        <!-- Pending / Manifested -->
        <div class="bg-slate-950/60 border border-slate-800 p-5 rounded-2xl">
            <div class="text-xs font-medium text-slate-400 uppercase tracking-wider">Pending / Processing</div>
            <div class="text-2xl font-bold font-mono text-amber-400 mt-2">{{ number_format($pendingCount) }}</div>
            <div class="text-xs text-slate-500 mt-1">Awaiting dispatch</div>
        </div>

        <!-- Wallet Balance -->
        <div class="col-span-2 md:col-span-4 lg:col-span-1 bg-gradient-to-br from-blue-900/30 to-slate-950 border border-blue-500/30 p-5 rounded-2xl flex flex-col justify-between">
            <div>
                <div class="text-xs font-medium text-blue-300 uppercase tracking-wider">Wallet Balance</div>
                <div class="text-2xl font-bold font-mono text-emerald-400 mt-2">₹{{ number_format($walletBalance, 2) }}</div>
            </div>
            <a href="{{ route('web.wallet') }}" class="text-xs font-semibold text-blue-400 hover:text-blue-300 mt-2 inline-flex items-center space-x-1">
                <span>Recharge now</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>

    <!-- Chart & Quick Calculator Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 30-Day Shipments Chart -->
        <div class="lg:col-span-2 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-white">30-Day Shipment Activity</h2>
                    <p class="text-xs text-slate-400">Daily creation volume trend</p>
                </div>
                <span class="text-xs font-mono text-slate-400 bg-slate-900 px-3 py-1 rounded-full border border-slate-800">
                    Live Telemetry
                </span>
            </div>
            <div class="h-64">
                <canvas id="shipmentsChart"></canvas>
            </div>
        </div>

        <!-- Quick Rate Estimator Mini-Widget -->
        <div class="bg-slate-950/60 border border-slate-800 p-6 rounded-2xl flex flex-col justify-between">
            <div>
                <h2 class="text-base font-bold text-white mb-1">⚡ Quick Rate Estimate</h2>
                <p class="text-xs text-slate-400 mb-4">Instant parallel dispatch across all 3 carriers</p>

                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-400 mb-1">Pickup PIN</label>
                            <input type="text" id="mini_pickup" value="110001" maxlength="6"
                                   class="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500 font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-400 mb-1">Delivery PIN</label>
                            <input type="text" id="mini_delivery" value="400001" maxlength="6"
                                   class="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-400 mb-1">Weight (KG)</label>
                        <input type="number" id="mini_weight" value="0.5" step="0.1" min="0.1"
                               class="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-blue-500 font-mono">
                    </div>
                    <button onclick="estimateMiniRates()" id="mini_calc_btn" class="w-full py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold transition mt-2">
                        Check Live Rates
                    </button>
                </div>

                <!-- Mini Results -->
                <div id="mini_results" class="mt-4 space-y-2 hidden"></div>
            </div>

            <div class="pt-4 border-t border-slate-800 mt-4 text-center">
                <a href="{{ route('web.rates') }}" class="text-xs text-blue-400 hover:text-blue-300 font-medium">
                    Open Advanced Calculator with Dimensions &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Shipments Table -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-white">Recent Shipments</h2>
                <p class="text-xs text-slate-400">Latest orders processed on the multi-carrier network</p>
            </div>
            <a href="{{ route('web.shipments.index') }}" class="text-xs text-blue-400 hover:text-blue-300 font-medium">
                View All Shipments &rarr;
            </a>
        </div>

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
                        <th class="py-3 px-6 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-sm">
                    @forelse($recentShipments as $shipment)
                    <tr class="hover:bg-slate-900/40 transition">
                        <td class="py-3.5 px-6 font-mono text-xs font-semibold text-blue-400">
                            {{ $shipment->awb }}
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
                        <td class="py-3.5 px-6 text-right">
                            <a href="{{ route('web.shipments.show', $shipment) }}" class="text-xs text-blue-400 hover:text-blue-300 font-medium">
                                Track &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-sm text-slate-500">
                            No shipments booked yet. <a href="{{ route('web.shipments.create') }}" class="text-blue-400 underline">Book your first shipment</a>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Initialize 30-Day Activity Chart
    const ctx = document.getElementById('shipmentsChart').getContext('2d');
    const chartLabels = {!! json_encode($chartLabels) !!};
    const chartData = {!! json_encode($chartData) !!};

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Shipments Created',
                data: chartData,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.08)',
                borderWidth: 2,
                fill: true,
                tension: 0.35,
                pointRadius: 2,
                pointHoverRadius: 5,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#64748b', font: { size: 10 } }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#64748b', font: { size: 10 } }
                }
            }
        }
    });

    // Mini Rate Estimator function
    async function estimateMiniRates() {
        const pickup = document.getElementById('mini_pickup').value;
        const delivery = document.getElementById('mini_delivery').value;
        const weight = document.getElementById('mini_weight').value;
        const btn = document.getElementById('mini_calc_btn');
        const results = document.getElementById('mini_results');

        btn.disabled = true;
        btn.innerText = 'Calculating...';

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
                    payment_mode: 'prepaid'
                })
            });

            const data = await res.json();
            results.classList.remove('hidden');

            if (data.success && data.rates && data.rates.length > 0) {
                results.innerHTML = data.rates.map(r => `
                    <div class="flex items-center justify-between p-2.5 bg-slate-900 border border-slate-800 rounded-lg">
                        <div>
                            <div class="text-xs font-bold text-white uppercase">${r.courier_name}</div>
                            <div class="text-[11px] text-slate-400">${r.estimated_days} days delivery</div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs font-bold font-mono text-emerald-400">₹${r.rate}</div>
                            <a href="/shipments/create?courier=${r.courier_id}&pickup=${pickup}&delivery=${delivery}&weight=${weight}&amount=${r.rate}" class="text-[10px] text-blue-400 font-semibold hover:underline">Book &rarr;</a>
                        </div>
                    </div>
                `).join('');
            } else {
                results.innerHTML = `<div class="text-xs text-red-400">${data.message || 'No rates available.'}</div>`;
            }
        } catch (e) {
            results.innerHTML = `<div class="text-xs text-red-400">Error calculating rates.</div>`;
        } finally {
            btn.disabled = false;
            btn.innerText = 'Check Live Rates';
        }
    }
</script>
@endpush
