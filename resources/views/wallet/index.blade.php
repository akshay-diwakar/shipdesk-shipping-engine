@extends('layouts.app')

@section('title', 'FinTech Wallet & Recharge')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Wallet & Prepaid Balance</h1>
            <p class="text-sm text-slate-400 mt-1">Atomic ledger, distributed concurrency locking, and live Razorpay payments.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="text-xs bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-3 py-1 rounded-full font-medium flex items-center space-x-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Active Concurrency Lock: Redis</span>
            </span>
        </div>
    </div>

    <!-- Balance & Recharge Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Giant Balance Card -->
        <div class="bg-gradient-to-br from-blue-950/60 via-slate-900 to-slate-950 border border-blue-500/30 p-6 rounded-2xl flex flex-col justify-between shadow-2xl relative overflow-hidden">
            <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl pointer-events-none"></div>
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-blue-400 uppercase tracking-wider">Available Balance</span>
                    <span class="text-xs font-mono text-slate-400 bg-slate-900/80 px-2 py-0.5 rounded border border-slate-800">INR (₹)</span>
                </div>
                <div class="text-4xl sm:text-5xl font-black font-mono text-white mt-4" id="walletBalanceDisplay">
                    ₹{{ number_format($wallet->balance, 2) }}
                </div>
                <p class="text-xs text-slate-400 mt-2">
                    Used for automated courier freight deductions during shipment booking.
                </p>
            </div>

            <div class="pt-6 border-t border-slate-800/80 text-xs text-slate-400 space-y-1">
                <div class="flex justify-between">
                    <span>Account Holder:</span>
                    <span class="text-white font-medium">{{ $seller->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Seller ID:</span>
                    <span class="text-white font-mono">#{{ $seller->id }}</span>
                </div>
            </div>
        </div>

        <!-- Recharge Card with Razorpay Modal -->
        <div class="lg:col-span-2 bg-slate-950/60 border border-slate-800 p-6 rounded-2xl">
            <h2 class="text-base font-bold text-white mb-2 flex items-center space-x-2">
                <span>💳 Add Money via Razorpay</span>
                <span class="text-[10px] bg-blue-500/20 text-blue-400 px-2 py-0.5 rounded-full font-mono uppercase">Instant Credit</span>
            </h2>
            <p class="text-xs text-slate-400 mb-6">Select a preset recharge amount or enter custom rupees to trigger checkout.</p>

            <!-- Quick Preset Buttons -->
            <div class="grid grid-cols-3 gap-3 mb-4">
                <button type="button" onclick="setRechargeAmount(500)" class="py-2.5 px-3 bg-slate-900 hover:bg-slate-800 border border-slate-800 hover:border-blue-500 rounded-xl text-xs font-bold text-white font-mono transition">
                    + ₹500
                </button>
                <button type="button" onclick="setRechargeAmount(1000)" class="py-2.5 px-3 bg-slate-900 hover:bg-slate-800 border border-slate-800 hover:border-blue-500 rounded-xl text-xs font-bold text-white font-mono transition">
                    + ₹1,000
                </button>
                <button type="button" onclick="setRechargeAmount(2500)" class="py-2.5 px-3 bg-slate-900 hover:bg-slate-800 border border-slate-800 hover:border-blue-500 rounded-xl text-xs font-bold text-white font-mono transition">
                    + ₹2,500
                </button>
            </div>

            <form id="rechargeForm" onsubmit="initiateRecharge(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Enter Recharge Amount (₹) *</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 font-bold font-mono">₹</span>
                        <input type="number" id="recharge_amount" name="amount" value="500" min="1" max="50000" step="1" required
                               class="w-full bg-slate-900 border border-slate-800 focus:border-blue-500 rounded-xl pl-9 pr-4 py-3 text-lg font-bold font-mono text-white outline-none">
                    </div>
                </div>

                <button type="submit" id="payBtn" class="w-full py-3.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl text-sm shadow-lg shadow-blue-500/25 transition flex items-center justify-center space-x-2">
                    <span id="payBtnText">Proceed to Razorpay Checkout</span>
                    <div id="paySpinner" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                </button>
            </form>

            <div class="mt-4 flex items-center justify-between text-[11px] text-slate-500">
                <span>🔒 256-Bit Cryptographic HMAC-SHA256 Signature Verification</span>
                <span>Idempotent Webhook Defense</span>
            </div>
        </div>
    </div>

    <!-- Transactions Ledger Table -->
    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-white">Wallet Passbook & Ledger</h2>
                <p class="text-xs text-slate-400">Complete immutable audit trail of credits and debits</p>
            </div>
            <span class="text-xs font-mono text-slate-400 bg-slate-900 px-3 py-1 rounded-full border border-slate-800">
                {{ $transactions->total() }} Total Entries
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-900/60 text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-800">
                        <th class="py-3 px-6 font-semibold">Transaction ID</th>
                        <th class="py-3 px-6 font-semibold">Type</th>
                        <th class="py-3 px-6 font-semibold">Reference</th>
                        <th class="py-3 px-6 font-semibold">Description</th>
                        <th class="py-3 px-6 font-semibold">Amount</th>
                        <th class="py-3 px-6 font-semibold">Balance After</th>
                        <th class="py-3 px-6 font-semibold text-right">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-sm">
                    @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-900/40 transition">
                        <td class="py-3.5 px-6 font-mono text-xs text-slate-400">
                            #TX-{{ $tx->id }}
                        </td>
                        <td class="py-3.5 px-6">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold uppercase
                                {{ $tx->type === 'credit' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                                {{ $tx->type }}
                            </span>
                        </td>
                        <td class="py-3.5 px-6 font-mono text-xs text-blue-400">
                            {{ $tx->reference ?: 'N/A' }}
                        </td>
                        <td class="py-3.5 px-6 text-xs text-slate-300">
                            {{ $tx->description ?: 'Wallet transaction' }}
                        </td>
                        <td class="py-3.5 px-6 font-mono text-xs font-bold {{ $tx->type === 'credit' ? 'text-emerald-400' : 'text-red-400' }}">
                            {{ $tx->type === 'credit' ? '+' : '-' }}₹{{ number_format($tx->amount, 2) }}
                        </td>
                        <td class="py-3.5 px-6 font-mono text-xs font-semibold text-white">
                            ₹{{ number_format($tx->balance_after, 2) }}
                        </td>
                        <td class="py-3.5 px-6 text-right text-xs font-mono text-slate-500">
                            {{ $tx->created_at->format('M d, Y • h:i A') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-sm text-slate-500">
                            No ledger transactions recorded yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function setRechargeAmount(amount) {
        document.getElementById('recharge_amount').value = amount;
    }

    async function initiateRecharge(event) {
        event.preventDefault();

        const amountInput = document.getElementById('recharge_amount');
        const amount = parseFloat(amountInput.value);

        if (isNaN(amount) || amount < 1) {
            alert('Please enter a valid amount.');
            return;
        }

        const payBtn = document.getElementById('payBtn');
        const payBtnText = document.getElementById('payBtnText');
        const paySpinner = document.getElementById('paySpinner');

        payBtn.disabled = true;
        payBtnText.innerText = 'Initializing Razorpay Order...';
        paySpinner.classList.remove('hidden');

        try {
            // Step 1: Create Order on backend
            const res = await fetch('{{ route('web.wallet.recharge') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ amount: amount })
            });

            const orderData = await res.json();

            if (!res.ok || !orderData.success) {
                alert(orderData.message || 'Failed to create order.');
                payBtn.disabled = false;
                payBtnText.innerText = 'Proceed to Razorpay Checkout';
                paySpinner.classList.add('hidden');
                return;
            }

            // Step 2: Open Razorpay Checkout modal
            const options = {
                key: orderData.key,
                amount: orderData.amount,
                currency: orderData.currency,
                name: 'ShipDesk Logistics',
                description: `Wallet Recharge of ₹${amount}`,
                order_id: orderData.order_id,
                prefill: {
                    name: '{{ $seller->name }}',
                    email: '{{ $seller->email }}',
                    contact: '+919876543210'
                },
                theme: {
                    color: '#2563eb'
                },
                handler: async function (response) {
                    payBtnText.innerText = 'Verifying Payment Cryptography...';

                    // Step 3: Verify HMAC signature on backend
                    const verifyRes = await fetch('{{ route('web.wallet.verify') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_signature: response.razorpay_signature,
                            amount: amount
                        })
                    });

                    const verifyData = await verifyRes.json();

                    if (verifyRes.ok && verifyData.success) {
                        alert(`Payment Verified! ₹${amount} added to your wallet.`);
                        window.location.reload();
                    } else {
                        alert(verifyData.message || 'Signature verification failed.');
                        window.location.reload();
                    }
                },
                modal: {
                    ondismiss: function () {
                        payBtn.disabled = false;
                        payBtnText.innerText = 'Proceed to Razorpay Checkout';
                        paySpinner.classList.add('hidden');
                    }
                }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function (response) {
                alert('Payment failed: ' + response.error.description);
                payBtn.disabled = false;
                payBtnText.innerText = 'Proceed to Razorpay Checkout';
                paySpinner.classList.add('hidden');
            });

            rzp.open();

        } catch (e) {
            alert('Error communicating with payment gateway.');
            payBtn.disabled = false;
            payBtnText.innerText = 'Proceed to Razorpay Checkout';
            paySpinner.classList.add('hidden');
        }
    }
</script>
@endpush
