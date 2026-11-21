<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Label - {{ $shipment->awb }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700;800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; color: #111827; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            body { background: transparent; padding: 0; }
            .no-print { display: none; }
            .label-card { box-shadow: none; border: 2px solid #000 !important; }
        }
    </style>
</head>
<body class="p-6 flex flex-col items-center justify-center min-h-screen">
    <!-- Actions Bar -->
    <div class="no-print mb-6 flex items-center space-x-4">
        <button onclick="window.print()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-sm shadow transition flex items-center space-x-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            <span>Print Label</span>
        </button>
        <button onclick="window.close()" class="px-4 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-xl text-sm transition">
            Close Window
        </button>
    </div>

    <!-- 4x6 Printable Shipping Label -->
    <div class="label-card w-[420px] bg-white border-2 border-black p-5 text-black shadow-xl">
        <!-- Top Carrier Header -->
        <div class="flex items-center justify-between border-b-2 border-black pb-3">
            <div>
                <div class="text-2xl font-black tracking-tight uppercase">{{ $shipment->courier }}</div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-600">Standard Surface Express</div>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold uppercase">{{ strtoupper($shipment->payment_mode) }}</div>
                <div class="text-sm font-black font-mono">₹{{ number_format($shipment->amount, 2) }}</div>
            </div>
        </div>

        <!-- Simulated Barcode & AWB -->
        <div class="py-4 border-b-2 border-black text-center">
            <div class="tracking-widest font-mono text-2xl font-black py-2 bg-gray-100 border border-dashed border-gray-400">
                |||||| | |||||||| |||| | |||||||
            </div>
            <div class="text-base font-extrabold font-mono mt-1 tracking-wider">{{ $shipment->awb }}</div>
        </div>

        <!-- Routing Information -->
        <div class="grid grid-cols-2 border-b-2 border-black text-xs">
            <div class="p-3 border-r-2 border-black">
                <span class="text-[9px] uppercase font-bold text-gray-500 block">ORIGIN PIN</span>
                <span class="text-xl font-black font-mono">{{ $shipment->pickup_pincode }}</span>
            </div>
            <div class="p-3">
                <span class="text-[9px] uppercase font-bold text-gray-500 block">DESTINATION PIN</span>
                <span class="text-xl font-black font-mono text-blue-700">{{ $shipment->delivery_pincode }}</span>
            </div>
        </div>

        <!-- Deliver To -->
        <div class="p-3 border-b-2 border-black text-xs leading-relaxed">
            <span class="text-[9px] uppercase font-bold text-gray-500 block mb-1">SHIP TO (RECIPIENT):</span>
            <div class="font-bold text-sm">Rahul Sharma</div>
            <div class="text-gray-700">Flat 402, Sea View Apartments, Bandra West</div>
            <div class="font-bold font-mono">Mumbai, MH - {{ $shipment->delivery_pincode }}</div>
            <div class="text-gray-600 text-[11px] mt-1">Phone: +91 9123456789</div>
        </div>

        <!-- Return / Shipper Address -->
        <div class="p-3 border-b-2 border-black text-[11px] leading-relaxed">
            <span class="text-[9px] uppercase font-bold text-gray-500 block mb-0.5">RETURN ADDRESS (SHIPPER):</span>
            <div class="font-bold">{{ Auth::user()->name }}</div>
            <div class="text-gray-700">Plot 42, Okhla Industrial Area Phase III, New Delhi - {{ $shipment->pickup_pincode }}</div>
        </div>

        <!-- Package Metadata Footer -->
        <div class="pt-3 flex items-center justify-between text-[10px] font-mono text-gray-600">
            <div>WEIGHT: <strong>{{ $shipment->weight_grams / 1000 }} KG</strong></div>
            <div>DATE: <strong>{{ $shipment->created_at->format('d/m/Y') }}</strong></div>
            <div>DESK: <strong>SHIPDESK-V1</strong></div>
        </div>
    </div>
</body>
</html>
