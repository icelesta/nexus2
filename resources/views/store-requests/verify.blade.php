<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Goods Issue Receipt | {{ $record->sr_no }} | Nexus ERP 2.0</title>
    <style>
        :root {
            --navy:#12345a; --navy-dark:#0b2442; --blue:#2463a6;
            --teal:#159b86; --green:#16845b; --green-light:#e8f7ef;
            --amber:#c58a19; --amber-light:#fff6df; --red:#c44747;
            --red-light:#fff0f0; --text:#23354b; --muted:#718096;
            --border:#e5ebf2; --background:#eef3f8; --surface:#fff;
        }
        * { box-sizing:border-box; }
        body {
            margin:0; min-height:100vh; padding:36px 18px; color:var(--text);
            background:radial-gradient(circle at 10% 5%,rgba(36,99,166,.10),transparent 28%),
                       radial-gradient(circle at 95% 90%,rgba(21,155,134,.10),transparent 30%),
                       var(--background);
            font-family:Arial,sans-serif; font-size:13px;
        }
        .page-container { width:100%; max-width:820px; margin:0 auto; }
        .brand-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; padding:0 4px; }
        .brand { display:flex; align-items:center; gap:12px; }
        .brand-logo {
            display:flex; align-items:center; justify-content:center; width:43px; height:43px;
            color:#fff; background:linear-gradient(135deg,var(--teal),var(--blue));
            border-radius:12px; font-size:19px; font-weight:800;
        }
        .brand-name { color:var(--navy); font-size:16px; font-weight:800; letter-spacing:1px; }
        .brand-subtitle { margin-top:2px; color:var(--muted); font-size:9px; font-weight:600; letter-spacing:1.2px; }
        .system-label { color:var(--muted); font-size:10px; font-weight:600; letter-spacing:.8px; }
        .hero {
            position:relative; overflow:hidden; padding:32px; color:#fff;
            background:linear-gradient(120deg,var(--navy-dark),#174b79 65%,#147d83);
            border-radius:20px 20px 0 0;
        }
        .hero:after {
            position:absolute; top:-100px; right:-65px; width:260px; height:260px;
            border:35px solid rgba(255,255,255,.055); border-radius:50%; content:"";
        }
        .hero-content { position:relative; z-index:1; }
        .hero-top { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:22px; }
        .eyebrow { color:#b9d8eb; font-size:10px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; }
        .status { display:inline-flex; align-items:center; gap:7px; padding:7px 12px; border-radius:30px; font-size:10px; font-weight:700; white-space:nowrap; }
        .status:before { width:7px; height:7px; background:currentColor; border-radius:50%; content:""; }
        .status-completed { color:#a8f1cb; background:rgba(53,211,135,.16); border:1px solid rgba(125,241,183,.25); }
        .status-awaiting { color:#ffe1a1; background:rgba(255,193,74,.16); border:1px solid rgba(255,220,150,.25); }
        .status-cancelled { color:#ffc0c0; background:rgba(255,95,95,.16); border:1px solid rgba(255,160,160,.25); }
        .status-other { color:#dbeafe; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2); }
        .hero h1 { margin:0; font-size:clamp(23px,4vw,31px); font-weight:700; letter-spacing:-.7px; }
        .hero-description { margin:8px 0 20px; color:#c3d6e8; font-size:12px; line-height:1.8; }
        .document-number { display:inline-block; padding:9px 14px; color:#fff; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.15); border-radius:8px; font-size:13px; font-weight:600; }
        .content { padding:25px; background:var(--surface); border-radius:0 0 20px 20px; box-shadow:0 14px 45px rgba(26,51,78,.09); }
        .notice { display:flex; align-items:flex-start; gap:11px; margin-bottom:20px; padding:14px 15px; border-radius:11px; font-size:11px; line-height:1.7; }
        .notice-completed { color:#176a49; background:var(--green-light); border:1px solid #ccebd9; }
        .notice-awaiting { color:#805b13; background:var(--amber-light); border:1px solid #f4e5bd; }
        .notice-cancelled { color:#a13c3c; background:var(--red-light); border:1px solid #f3d3d3; }
        .section-card { margin-bottom:20px; padding:21px; background:#fff; border:1px solid var(--border); border-radius:14px; }
        .section-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:16px; }
        .section-heading h2 { margin:0; color:var(--navy); font-size:15px; font-weight:700; }
        .section-heading p { margin:5px 0 0; color:var(--muted); font-size:11px; }
        .info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        .info-item { padding:14px; background:#f7f9fc; border:1px solid var(--border); border-radius:11px; min-width:0; }
        .info-item.full { grid-column:1/-1; }
        .info-label { display:block; margin-bottom:6px; color:var(--muted); font-size:10px; font-weight:500; }
        .info-value { color:var(--navy); font-size:12px; font-weight:600; overflow-wrap:anywhere; }
        .gi-card { margin-bottom:18px; padding:18px; border:1px solid var(--border); border-radius:13px; }
        .gi-card:last-child { margin-bottom:0; }
        .gi-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; }
        .gi-heading h3 { margin:0; color:var(--navy); font-size:14px; }
        .gi-date { margin-top:5px; color:var(--muted); font-size:10px; }
        .table-wrap { overflow-x:auto; border:1px solid var(--border); border-radius:10px; }
        table { width:100%; border-collapse:collapse; font-size:12px; }
        th { padding:13px 12px; color:#fff; background:var(--navy); font-size:10px; font-weight:600; letter-spacing:.4px; text-align:left; white-space:nowrap; }
        td { padding:13px 12px; color:var(--text); border-bottom:1px solid var(--border); vertical-align:middle; }
        tbody tr:last-child td { border-bottom:0; }
        .item-name { color:var(--navy); font-weight:600; min-width:180px; }
        .uom { color:var(--muted); font-weight:600; white-space:nowrap; }
        .quantity { color:var(--navy); font-size:13px; font-weight:700; text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
        .quantity-summary { display:flex; justify-content:flex-end; gap:9px; margin-top:12px; color:var(--muted); font-size:11px; }
        .quantity-summary strong { color:var(--navy); }
        .evidence-section { margin-top:16px; padding:18px; background:#f7fbf9; border:1px solid #dcefe5; border-radius:12px; }
        .evidence-title { margin-bottom:12px; color:#176a49; font-size:13px; font-weight:700; }
        .evidence-row { display:flex; justify-content:space-between; gap:12px; padding:9px 0; border-bottom:1px solid #e3eee8; }
        .evidence-label { color:var(--muted); font-size:11px; }
        .evidence-value { color:var(--text); font-size:11px; font-weight:600; text-align:right; overflow-wrap:anywhere; }
        .signature-panel { margin-top:15px; padding:14px; background:#fff; border:1px solid #dce7e1; border-radius:10px; }
        .signature-heading { margin-bottom:10px; color:#176a49; font-size:11px; font-weight:700; }
        .signature-image { display:block; width:100%; max-width:440px; max-height:180px; object-fit:contain; margin:0 auto; border:1px solid var(--border); border-radius:8px; }
        .signature-placeholder { padding:20px; color:var(--muted); font-size:11px; text-align:center; }
        .read-only-note { margin:12px 0 0; color:#176a49; font-size:10px; line-height:1.7; }
        .empty-state { padding:22px; color:var(--muted); background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; text-align:center; font-size:12px; }
        .footer { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-top:25px; padding-top:19px; border-top:1px solid var(--border); }
        .footer-note { color:var(--muted); font-size:10px; line-height:1.7; }
        .footer-note strong { color:var(--navy); }
        .copyright { margin-top:18px; color:#94a3b8; font-size:9px; text-align:center; letter-spacing:.5px; }
        @media(max-width:600px) {
            body { padding:18px 12px; }
            .hero { padding:24px 20px; }
            .content { padding:15px; }
            .section-card,.gi-card,.evidence-section { padding:15px; }
            .info-grid { grid-template-columns:1fr; }
            .info-item.full { grid-column:auto; }
            .system-label { display:none; }
            .hero-top { align-items:flex-start; }
            .footer { align-items:flex-start; flex-direction:column; }
            .evidence-row { align-items:flex-start; flex-direction:column; gap:4px; }
            .evidence-value { text-align:left; }
        }
    </style>
</head>
<body>
@php
    $totalGoodsIssues = $goodsIssues->count();
    $completedGoodsIssues = $goodsIssues->where('status', \App\Models\GoodsIssue::STATUS_COMPLETED)->count();

    $overallStatus = $totalGoodsIssues > 0 && $completedGoodsIssues === $totalGoodsIssues
        ? 'COMPLETED'
        : ($goodsIssues->contains('status', \App\Models\GoodsIssue::STATUS_AWAITING_RECEIPT)
            ? 'AWAITING RECEIPT'
            : strtoupper((string) $record->status));

    $overallStatusClass = $overallStatus === 'COMPLETED'
        ? 'status-completed'
        : ($overallStatus === 'AWAITING RECEIPT' ? 'status-awaiting' : 'status-other');
@endphp

<main class="page-container">
    <header class="brand-header">
        <div class="brand">
            <div class="brand-logo">N</div>
            <div>
                <div class="brand-name">NEXUS 2.0</div>
                <div class="brand-subtitle">INVENTORY MANAGEMENT SYSTEM</div>
            </div>
        </div>
        <div class="system-label">DIGITAL GOODS ISSUE RECEIPT</div>
    </header>

    <section class="hero">
        <div class="hero-content">
            <div class="hero-top">
                <div class="eyebrow">Inventory Transaction / Goods Issue</div>
                <span class="status {{ $overallStatusClass }}">{{ $overallStatus }}</span>
            </div>
            <h1>Goods Issue Receipt</h1>
            <p class="hero-description">Recipient Verification &amp; Digital Handover</p>
            <div class="document-number">{{ $record->sr_no ?? '-' }}</div>
        </div>
    </section>

    <section class="content">
        @if ($totalGoodsIssues > 0 && $completedGoodsIssues === $totalGoodsIssues)
            <div class="notice notice-completed">
                <div>✓</div>
                <div><strong>Goods Issue Successfully Confirmed</strong><br>
                    All Goods Issue transactions linked to this Store Request have been confirmed.
                    This page is read-only.
                </div>
            </div>
        @elseif ($goodsIssues->contains('status', \App\Models\GoodsIssue::STATUS_AWAITING_RECEIPT))
            <div class="notice notice-awaiting">
                <div>◷</div>
                <div><strong>Goods Issue Awaiting Recipient Confirmation</strong><br>
                    One or more Goods Issue transactions are awaiting recipient confirmation.
                    This verification page is read-only and cannot be used to confirm receipt.
                </div>
            </div>
        @elseif ($goodsIssues->contains('status', \App\Models\GoodsIssue::STATUS_CANCELLED))
            <div class="notice notice-cancelled">
                <div>!</div>
                <div><strong>Goods Issue Cancelled</strong><br>
                    One or more linked Goods Issue transactions have been cancelled.
                </div>
            </div>
        @else
            <div class="notice notice-awaiting">
                <div>i</div>
                <div><strong>Store Request Record Verified</strong><br>
                    The Store Request exists in Nexus ERP 2.0. Goods Issue receipt details will appear here when available.
                </div>
            </div>
        @endif

        <section class="section-card">
            <div class="section-heading">
                <div>
                    <h2>Transaction Information</h2>
                    <p>Store Request document details</p>
                </div>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Company</span>
                    <div class="info-value">{{ $record->company?->company_name ?? '-' }}</div>
                </div>
                <div class="info-item">
                    <span class="info-label">Department</span>
                    <div class="info-value">{{ $record->department?->department_name ?? '-' }}</div>
                </div>
                <div class="info-item">
                    <span class="info-label">Warehouse</span>
                    <div class="info-value">{{ $record->warehouse?->warehouse_name ?? '-' }}</div>
                </div>
                <div class="info-item">
                    <span class="info-label">Store Request Date</span>
                    <div class="info-value">{{ $record->sr_date?->format('d M Y') ?? '-' }}</div>
                </div>
                <div class="info-item full">
                    <span class="info-label">Store Request Number</span>
                    <div class="info-value">{{ $record->sr_no ?? '-' }}</div>
                </div>
            </div>
        </section>

        <section class="section-card">
            <div class="section-heading">
                <div>
                    <h2>Issued Goods &amp; Recipient Confirmation</h2>
                    <p>{{ $totalGoodsIssues }} Goods Issue transaction(s) linked to this Store Request</p>
                </div>
            </div>

            @forelse ($goodsIssues as $goodsIssue)
                @php
                    $giStatusClass = $goodsIssue->status === \App\Models\GoodsIssue::STATUS_COMPLETED
                        ? 'status-completed'
                        : ($goodsIssue->status === \App\Models\GoodsIssue::STATUS_CANCELLED
                            ? 'status-cancelled'
                            : ($goodsIssue->status === \App\Models\GoodsIssue::STATUS_AWAITING_RECEIPT
                                ? 'status-awaiting' : 'status-other'));
                    $giIsCompleted = $goodsIssue->status === \App\Models\GoodsIssue::STATUS_COMPLETED;
                    $totalItems = $goodsIssue->items->count();
                @endphp

                <article class="gi-card">
                    <div class="gi-heading">
                        <div>
                            <h3>{{ $goodsIssue->gi_no ?? 'Goods Issue' }}</h3>
                            <div class="gi-date">Goods Issue Date: {{ $goodsIssue->gi_date?->format('d M Y') ?? '-' }}</div>
                        </div>
                        <span class="status {{ $giStatusClass }}">{{ str_replace('_', ' ', $goodsIssue->status) }}</span>
                    </div>

                    <div class="info-grid" style="margin-bottom:14px;">
                        <div class="info-item">
                            <span class="info-label">Warehouse</span>
                            <div class="info-value">{{ $goodsIssue->warehouse?->warehouse_name ?? '-' }}</div>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Goods Issue Date</span>
                            <div class="info-value">{{ $goodsIssue->gi_date?->format('d M Y') ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Item Description</th>
                                    <th>UOM</th>
                                    <th style="text-align:right;">Actual Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($goodsIssue->items as $item)
                                    <tr>
                                        <td class="item-name">
                                            {{ $item->item?->item_name ?? $item->item?->name ?? ('Item #' . $item->item_id) }}
                                        </td>
                                        <td class="uom">{{ $item->uom?->uom_code ?? $item->uom?->uom_name ?? $item->uom?->name ?? '-' }}</td>
                                        <td class="quantity">
                                            {{ rtrim(rtrim(number_format((float) $item->issue_qty, 4, '.', ''), '0'), '.') ?: '0' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" style="text-align:center;color:var(--muted);">No Goods Issue items found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="quantity-summary">Total Items: <strong>{{ $totalItems }}</strong></div>

                    @if ($giIsCompleted)
                        <section class="evidence-section">
                            <div class="evidence-title">✓ Receipt Confirmation Evidence</div>
                            <div class="evidence-row">
                                <span class="evidence-label">Recipient Name</span>
                                <span class="evidence-value">{{ $goodsIssue->recipient_name ?? '-' }}</span>
                            </div>
                            <div class="evidence-row">
                                <span class="evidence-label">Employee ID</span>
                                <span class="evidence-value">{{ $goodsIssue->recipient_identifier ?? '-' }}</span>
                            </div>
                            <div class="evidence-row">
                                <span class="evidence-label">Confirmed At</span>
                                <span class="evidence-value">{{ $goodsIssue->receipt_confirmed_at?->format('d M Y H:i:s') ?? '-' }}</span>
                            </div>
                            <div class="signature-panel">
                                <div class="signature-heading">Recipient Digital Signature</div>
                                @if ($goodsIssue->verification_signature_data_uri)
                                    <img class="signature-image" src="{{ $goodsIssue->verification_signature_data_uri }}" alt="Recipient digital signature">
                                @else
                                    <div class="signature-placeholder">Signature evidence is unavailable or failed integrity verification.</div>
                                @endif
                                <p class="read-only-note">✓ This receipt has already been confirmed. This page is read-only.</p>
                            </div>
                        </section>
                    @elseif ($goodsIssue->status === \App\Models\GoodsIssue::STATUS_AWAITING_RECEIPT)
                        <div class="notice notice-awaiting" style="margin:14px 0 0;">
                            Recipient confirmation is pending. Receipt evidence will be displayed after confirmation.
                        </div>
                    @elseif ($goodsIssue->status === \App\Models\GoodsIssue::STATUS_CANCELLED)
                        <div class="notice notice-cancelled" style="margin:14px 0 0;">
                            This Goods Issue was cancelled. Recipient confirmation is unavailable.
                        </div>
                    @endif
                </article>
            @empty
                <div class="empty-state">
                    No Goods Issue documents are currently linked to this Store Request.
                </div>
            @endforelse
        </section>

        <footer class="footer">
            <div class="footer-note"><strong>NEXUS 2.0</strong><br>Inventory Transaction Management</div>
            <div class="footer-note" style="text-align:right;">DIGITAL GOODS ISSUE RECEIPT</div>
        </footer>
    </section>

    <div class="copyright">NEXUS 2.0 · DIGITAL GOODS ISSUE MANAGEMENT</div>
</main>
</body>
</html>