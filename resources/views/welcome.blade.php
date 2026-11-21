<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShipDesk | Multi-Carrier Shipping Engine & API</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #0a0e17;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --accent-primary: #3b82f6;
            --accent-hover: #2563eb;
            --accent-cyan: #06b6d4;
            --accent-emerald: #10b981;
            --text-main: #f9fafb;
            --text-muted: #9ca3af;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: 
                radial-gradient(circle at 20% 20%, rgba(59, 130, 246, 0.12) 0%, transparent 40%),
                radial-gradient(circle at 80% 80%, rgba(6, 182, 212, 0.08) 0%, transparent 40%);
        }
        .container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 24px;
            width: 100%;
        }
        header {
            padding: 24px 0;
            border-bottom: 1px solid var(--border-color);
            background: rgba(10, 14, 23, 0.8);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }
        .brand-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-cyan));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 20px;
            color: #ffffff;
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.4);
        }
        .brand-text {
            font-weight: 700;
            font-size: 20px;
            letter-spacing: -0.02em;
        }
        .brand-badge {
            background: rgba(59, 130, 246, 0.15);
            color: var(--accent-cyan);
            border: 1px solid rgba(59, 130, 246, 0.3);
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .status-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--accent-emerald);
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            padding: 6px 14px;
            border-radius: 999px;
            font-weight: 500;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--accent-emerald);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--accent-emerald);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
        .hero {
            padding: 72px 0 48px;
            text-align: center;
        }
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }
        .hero h1 {
            font-size: 48px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            margin-bottom: 20px;
        }
        .hero h1 span {
            background: linear-gradient(135deg, #60a5fa, #22d3ee);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero p {
            font-size: 18px;
            color: var(--text-muted);
            max-width: 680px;
            margin: 0 auto 36px;
            line-height: 1.6;
        }
        .cta-group {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-primary {
            background: var(--accent-primary);
            color: #ffffff;
            box-shadow: 0 4px 20px rgba(59, 130, 246, 0.35);
        }
        .btn-primary:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(59, 130, 246, 0.5);
        }
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin: 48px 0;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 24px;
            backdrop-filter: blur(8px);
        }
        .stat-value {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #60a5fa;
            margin-bottom: 6px;
            font-family: 'JetBrains Mono', monospace;
        }
        .stat-label {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 4px;
        }
        .stat-desc {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.4;
        }
        .section-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .endpoints-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 60px;
        }
        .endpoints-table th {
            text-align: left;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.02);
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .endpoints-table td {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
        }
        .endpoints-table tr:last-child td {
            border-bottom: none;
        }
        .method-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.03em;
        }
        .method-get {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .method-post {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        .endpoint-path {
            font-family: 'JetBrains Mono', monospace;
            font-size: 13px;
            color: var(--text-main);
        }
        .endpoint-link {
            color: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .endpoint-link:hover {
            color: var(--accent-cyan);
        }
        footer {
            margin-top: auto;
            border-top: 1px solid var(--border-color);
            padding: 24px 0;
            text-align: center;
            color: var(--text-muted);
            font-size: 13px;
            background: rgba(10, 14, 23, 0.6);
        }
    </style>
</head>
<body>
    <header>
        <div class="container nav-wrap">
            <a href="/" class="brand">
                <div class="brand-icon">S</div>
                <div class="brand-text">ShipDesk</div>
                <span class="brand-badge">REST API v1</span>
            </a>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div class="status-indicator">
                    <span class="status-dot"></span>
                    <span>System Operational</span>
                </div>
                <a href="/login" style="color: var(--text-main); font-size: 13px; font-weight: 600; text-decoration: none; padding: 6px 14px; border-radius: 8px; border: 1px solid var(--border-color); background: rgba(255,255,255,0.03);">
                    Sign In
                </a>
                <a href="/dashboard" style="background: var(--accent-primary); color: #fff; font-size: 13px; font-weight: 600; text-decoration: none; padding: 6px 14px; border-radius: 8px; box-shadow: 0 2px 10px rgba(59,130,246,0.3);">
                    Web Dashboard &rarr;
                </a>
            </div>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <div class="hero-pill">
                🚀 Multi-Carrier Shipping Engine & FinTech Ledger
            </div>
            <h1>High-Throughput <span>Shipping API</span></h1>
            <p>
                Multi-carrier rate aggregation, atomic wallet transactions with distributed Redis locks, and empirical database optimization benchmarking at 500,000+ scale.
            </p>
            <div class="cta-group">
                <a href="/dashboard" class="btn btn-primary" style="background: linear-gradient(135deg, #2563eb, #06b6d4);">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Open Web Dashboard
                </a>
                <a href="/rates" class="btn btn-secondary">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Rate Calculator
                </a>
                <a href="/docs" class="btn btn-secondary">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    Interactive API Docs
                </a>
            </div>
        </section>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value">500,000</div>
                <div class="stat-label">Seeded Shipments</div>
                <div class="stat-desc">Stress-tested dataset with 750,000+ status histories.</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">884x</div>
                <div class="stat-label">Query Speedup</div>
                <div class="stat-desc">Optimized with composite index (seller_id, status, created_at).</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">100%</div>
                <div class="stat-label">Automated Tests</div>
                <div class="stat-desc">44 Pest/PHPUnit tests covering couriers, RBAC & wallet locks.</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">3 Carriers</div>
                <div class="stat-label">Parallel Aggregation</div>
                <div class="stat-desc">Asynchronous Http::pool dispatch with circuit fallbacks.</div>
            </div>
        </div>

        <div class="section-title">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            Key REST Endpoints
        </div>

        <table class="endpoints-table">
            <thead>
                <tr>
                    <th>Method</th>
                    <th>Endpoint</th>
                    <th>Description</th>
                    <th>Authentication</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="method-badge method-get">GET</span></td>
                    <td><a href="/docs" class="endpoint-link endpoint-path">/docs</a></td>
                    <td>Interactive API Documentation & Sandbox (Scribe)</td>
                    <td>Public</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-get">GET</span></td>
                    <td><span class="endpoint-path">/api/v1/rates</span></td>
                    <td>Multi-Carrier Rate Aggregator (Parallel Http::pool)</td>
                    <td>Public (Throttled)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-post">POST</span></td>
                    <td><span class="endpoint-path">/api/v1/shipments</span></td>
                    <td>Atomic Shipment Booking & AWB Generation</td>
                    <td>Bearer Token (Seller)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-get">GET</span></td>
                    <td><span class="endpoint-path">/api/v1/shipments</span></td>
                    <td>Cursor-Paginated Shipments with Multi-Filters</td>
                    <td>Bearer Token (Seller/Admin)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-get">GET</span></td>
                    <td><span class="endpoint-path">/api/v1/wallet</span></td>
                    <td>Wallet Balance & Ledger Transactions</td>
                    <td>Bearer Token (Seller)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-post">POST</span></td>
                    <td><span class="endpoint-path">/api/v1/wallet/recharge</span></td>
                    <td>Create Razorpay Order for Wallet Credit</td>
                    <td>Bearer Token (Seller)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-post">POST</span></td>
                    <td><span class="endpoint-path">/api/v1/wallet/verify</span></td>
                    <td>Verify Razorpay Payment Signature (Atomic Credit)</td>
                    <td>Bearer Token (Seller)</td>
                </tr>
                <tr>
                    <td><span class="method-badge method-get">GET</span></td>
                    <td><span class="endpoint-path">/api/v1/dashboard</span></td>
                    <td>30-Day Revenue & Analytics (Redis Cached)</td>
                    <td>Bearer Token (Seller/Admin)</td>
                </tr>
            </tbody>
        </table>
    </main>

    <footer>
        <div class="container">
            ShipDesk Multi-Carrier Shipping Engine • Powered by Laravel 12, MySQL, & Redis
        </div>
    </footer>
</body>
</html>
