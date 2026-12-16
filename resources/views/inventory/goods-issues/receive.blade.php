<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Goods Issue Receipt - {{ $goodsIssue->gi_no }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #12345a;
            --navy-dark: #0b2442;
            --blue: #2463a6;
            --teal: #159b86;
            --green: #16845b;
            --green-light: #e8f7ef;
            --amber: #c58a19;
            --amber-light: #fff6df;
            --red: #c44747;
            --red-light: #fff0f0;
            --text: #23354b;
            --muted: #718096;
            --border: #e5ebf2;
            --background: #eef3f8;
            --surface: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 36px 18px;
            color: var(--text);
            background:
                radial-gradient(circle at 10% 5%, rgba(36, 99, 166, .10), transparent 28%),
                radial-gradient(circle at 95% 90%, rgba(21, 155, 134, .10), transparent 30%),
                var(--background);
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
        }

        .page-container {
            width: 100%;
            max-width: 820px;
            margin: 0 auto;
        }

        .brand-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            padding: 0 4px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            color: white;
            background: linear-gradient(135deg, var(--teal), var(--blue));
            border-radius: 12px;
            font-size: 19px;
            font-weight: 800;
            box-shadow: 0 5px 15px rgba(18, 52, 90, .16);
        }

        .brand-name {
            color: var(--navy);
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            margin-top: 2px;
            color: var(--muted);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1.2px;
        }

        .system-label {
            color: var(--muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .8px;
        }

        .hero {
            position: relative;
            overflow: hidden;
            padding: 32px;
            color: white;
            background: linear-gradient(120deg, var(--navy-dark), #174b79 65%, #147d83);
            border-radius: 20px 20px 0 0;
        }

        .hero::after {
            position: absolute;
            top: -100px;
            right: -65px;
            width: 260px;
            height: 260px;
            border: 35px solid rgba(255,255,255,.055);
            border-radius: 50%;
            content: "";
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .eyebrow {
            color: #b9d8eb;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .5px;
            white-space: nowrap;
        }

        .status::before {
            width: 7px;
            height: 7px;
            background: currentColor;
            border-radius: 50%;
            content: "";
        }

        .status-awaiting {
            color: #ffe1a1;
            background: rgba(255, 193, 74, .16);
            border: 1px solid rgba(255, 220, 150, .25);
        }

        .status-completed {
            color: #a8f1cb;
            background: rgba(53, 211, 135, .16);
            border: 1px solid rgba(125, 241, 183, .25);
        }

        .status-cancelled {
            color: #ffc0c0;
            background: rgba(255, 95, 95, .16);
            border: 1px solid rgba(255, 160, 160, .25);
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(23px, 4vw, 31px);
            font-weight: 700;
            letter-spacing: -.7px;
        }

        .hero-description {
            margin: 8px 0 20px;
            color: #c3d6e8;
            font-size: 12px;
            line-height: 1.8;
        }

        .document-number {
            display: inline-block;
            padding: 9px 14px;
            color: #ffffff;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: .3px;
        }

        .content {
            padding: 25px;
            background: var(--surface);
            border-radius: 0 0 20px 20px;
            box-shadow: 0 14px 45px rgba(26, 51, 78, .09);
        }

        .section-card {
            margin-bottom: 20px;
            padding: 21px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 14px;
        }

        .section-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .section-heading h2 {
            margin: 0;
            color: var(--navy);
            font-size: 15px;
            font-weight: 700;
        }

        .section-heading p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .info-item {
            padding: 14px;
            background: #f7f9fc;
            border: 1px solid var(--border);
            border-radius: 11px;
        }

        .info-label {
            display: block;
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 500;
        }

        .info-value {
            color: var(--navy);
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        th {
            padding: 13px 12px;
            color: white;
            background: var(--navy);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .4px;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 14px 12px;
            color: var(--text);
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #f7fafc;
        }

        .item-name {
            color: var(--navy);
            font-weight: 600;
            min-width: 220px;
        }

        .uom {
            color: var(--muted);
            font-weight: 600;
            white-space: nowrap;
        }

        .quantity {
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .quantity-summary {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            margin-top: 13px;
            color: var(--muted);
            font-size: 11px;
        }

        .quantity-summary strong {
            color: var(--navy);
        }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-bottom: 20px;
            padding: 14px 15px;
            border-radius: 11px;
            font-size: 11px;
            line-height: 1.7;
        }

        .notice-icon {
            flex-shrink: 0;
            font-size: 17px;
        }

        .notice-awaiting {
            color: #805b13;
            background: var(--amber-light);
            border: 1px solid #f4e5bd;
        }

        .notice-completed {
            color: #176a49;
            background: var(--green-light);
            border: 1px solid #ccebd9;
        }

        .notice-cancelled {
            color: #a13c3c;
            background: var(--red-light);
            border: 1px solid #f3d3d3;
        }

        .evidence-section {
            padding: 21px;
            background: #f7fbf9;
            border: 1px solid #dcefe5;
            border-radius: 14px;
        }

        .evidence-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 17px;
            color: #176a49;
            font-size: 14px;
            font-weight: 700;
        }

        .evidence-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #e3eee8;
        }

        .evidence-row:last-of-type {
            border-bottom: 0;
        }

        .evidence-label {
            color: var(--muted);
            font-size: 11px;
        }

        .evidence-value {
            color: var(--text);
            font-size: 11px;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .signature-panel {
            margin-top: 18px;
            padding: 15px;
            background: white;
            border: 1px solid #dce7e1;
            border-radius: 11px;
        }

        .signature-heading {
            margin-bottom: 10px;
            color: #176a49;
            font-size: 11px;
            font-weight: 700;
        }

        .signature-image {
            display: block;
            width: 100%;
            max-width: 440px;
            max-height: 180px;
            object-fit: contain;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5ebf2;
            border-radius: 8px;
        }

        .signature-placeholder {
            padding: 25px;
            color: var(--muted);
            font-size: 11px;
            text-align: center;
        }

        .read-only-note {
            margin: 13px 0 0;
            color: #176a49;
            font-size: 10px;
            line-height: 1.7;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            color: var(--navy);
            font-size: 11px;
            font-weight: 600;
        }

        .required {
            color: var(--red);
        }

        input[type="text"] {
            width: 100%;
            min-height: 45px;
            padding: 11px 13px;
            color: var(--text);
            background: #fbfcfe;
            border: 1px solid #d9e2ec;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
            transition: border-color .2s, box-shadow .2s;
        }

        input[type="text"]:focus {
            background: #fff;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(36, 99, 166, .10);
        }

        .signature-instruction {
            margin: 5px 0 10px;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.6;
        }

        .signature-canvas-wrap {
            padding: 8px;
            background: #f7f9fc;
            border: 1px solid var(--border);
            border-radius: 11px;
        }

        canvas {
            display: block;
            width: 100%;
            height: 180px;
            background: #fff;
            border: 1px dashed #9aafc3;
            border-radius: 8px;
            touch-action: none;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 8px;
        }

        button {
            border: 0;
            cursor: pointer;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            transition: transform .2s, box-shadow .2s;
        }

        .clear {
            padding: 9px 14px;
            color: #475569;
            background: #e9eff5;
            border: 1px solid #dce5ee;
            border-radius: 8px;
        }

        .clear:hover {
            background: #dce7f1;
        }

        .check {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-top: 20px;
            padding: 14px;
            color: #475569;
            background: #f4f8fc;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 10px;
            font-weight: 400;
            line-height: 1.7;
        }

        .check input {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            margin: 2px 0 0;
            accent-color: var(--green);
        }

        .submit {
            width: 100%;
            min-height: 47px;
            margin-top: 17px;
            color: white;
            background: linear-gradient(110deg, #14754e, #159b70);
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 5px 13px rgba(22, 132, 91, .17);
        }

        .submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(22, 132, 91, .25);
        }

        .submit:disabled {
            cursor: wait;
            opacity: .65;
            transform: none;
        }

        .alert {
            margin-bottom: 14px;
            padding: 12px 14px;
            color: #a13c3c;
            background: var(--red-light);
            border: 1px solid #f3d3d3;
            border-radius: 9px;
            font-size: 11px;
            line-height: 1.6;
        }

        .success {
            color: #176a49;
            background: var(--green-light);
            border-color: #ccebd9;
        }

        .field-error {
            margin-top: 6px;
            color: #c44747;
            font-size: 10px;
        }

        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 25px;
            padding-top: 19px;
            border-top: 1px solid var(--border);
        }

        .footer-note {
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        .footer-note strong {
            color: var(--navy);
        }

        .copyright {
            margin-top: 18px;
            color: #94a3b8;
            font-size: 9px;
            text-align: center;
            letter-spacing: .5px;
        }

        @media (max-width: 600px) {
            body {
                padding: 18px 12px;
            }

            .hero {
                padding: 24px 20px;
            }

            .content {
                padding: 15px;
            }

            .section-card,
            .evidence-section {
                padding: 15px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .system-label {
                display: none;
            }

            .hero-top {
                align-items: flex-start;
            }

            .eyebrow {
                max-width: 180px;
                line-height: 1.7;
            }

            .evidence-row {
                align-items: flex-start;
                flex-direction: column;
                gap: 4px;
            }

            .evidence-value {
                text-align: left;
            }

            .footer {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

@php
    $isAwaiting = $goodsIssue->isAwaitingReceipt();
    $isCompleted = $goodsIssue->isCompleted();
    $isCancelled = $goodsIssue->isCancelled();

    $statusClass = $isCompleted
        ? 'status-completed'
        : ($isCancelled ? 'status-cancelled' : 'status-awaiting');

    $totalItems = $goodsIssue->items->count();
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

        <div class="system-label">DIGITAL GOODS RECEIPT</div>
    </header>

    <section class="hero">
        <div class="hero-content">

            <div class="hero-top">
                <div class="eyebrow">Inventory Transaction / Goods Issue</div>

                <span class="status {{ $statusClass }}">
                    {{ str_replace('_', ' ', $goodsIssue->status) }}
                </span>
            </div>

            <h1>Goods Issue Receipt</h1>

            <p class="hero-description">
                Recipient Verification & Digital Handover
            </p>

            <div class="document-number">
                {{ $goodsIssue->gi_no }}
            </div>

        </div>
    </section>

    <section class="content">

        @if (session('receipt_error'))
            <div class="alert">
                {{ session('receipt_error') }}
            </div>
        @endif

        @if (session('receipt_success'))
            <div class="alert success">
                {{ session('receipt_success') }}
            </div>
        @endif

        @if ($isAwaiting)
            <div class="notice notice-awaiting">
                <div class="notice-icon">◷</div>
                <div>
                    <strong>Awaiting Recipient Confirmation</strong><br>
                    Please verify all issued goods and actual quantities before accepting.
                    Inventory stock will only be posted after successful confirmation.
                </div>
            </div>
        @elseif ($isCompleted)
            <div class="notice notice-completed">
                <div class="notice-icon">✓</div>
                <div>
                    <strong>Goods Issue Successfully Confirmed</strong><br>
                    The recipient has accepted the issued goods.
                    This transaction is completed and read-only.
                </div>
            </div>
        @elseif ($isCancelled)
            <div class="notice notice-cancelled">
                <div class="notice-icon">!</div>
                <div>
                    <strong>Goods Issue Cancelled</strong><br>
                    This transaction has been cancelled and cannot be accepted.
                </div>
            </div>
        @endif

        <section class="section-card">

            <div class="section-heading">
                <div>
                    <h2>Transaction Information</h2>
                    <p>Goods Issue document details</p>
                </div>
            </div>

            <div class="info-grid">

                <div class="info-item">
                    <span class="info-label">Warehouse</span>
                    <div class="info-value">
                        {{ $goodsIssue->warehouse?->warehouse_name ?? '-' }}
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Goods Issue Date</span>
                    <div class="info-value">
                        {{ $goodsIssue->gi_date?->format('d M Y') ?? '-' }}
                    </div>
                </div>

                <div class="info-item" style="grid-column: 1 / -1;">
                    <span class="info-label">Store Request</span>
                    <div class="info-value">
                        {{ $goodsIssue->storeRequest?->sr_no ?? '-' }}
                    </div>
                </div>

            </div>
        </section>

        <section class="section-card">

            <div class="section-heading">
                <div>
                    <h2>Issued Items</h2>
                    <p>Verify the actual goods and quantities listed below</p>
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
                        @foreach ($goodsIssue->items as $item)
                            <tr>
                                <td class="item-name">
                                    {{ $item->item?->item_name
                                        ?? $item->item?->name
                                        ?? ('Item #' . $item->item_id) }}
                                </td>

                                <td class="uom">
                                    {{ $item->uom?->uom_name
                                        ?? $item->uom?->name
                                        ?? '-' }}
                                </td>

                                <td class="quantity">
                                    {{ rtrim(rtrim(number_format((float) $item->issue_qty, 4, '.', ''), '0'), '.') ?: '0' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="quantity-summary">
                Total Items: <strong>{{ $totalItems }}</strong>
            </div>

        </section>

        @if ($isCompleted)

            <section class="evidence-section">

                <div class="evidence-title">
                    <span>✓</span>
                    Receipt Confirmation Evidence
                </div>

                <div class="evidence-row">
                    <span class="evidence-label">Recipient Name</span>
                    <span class="evidence-value">
                        {{ $goodsIssue->recipient_name ?? '-' }}
                    </span>
                </div>

                <div class="evidence-row">
                    <span class="evidence-label">Employee ID</span>
                    <span class="evidence-value">
                        {{ $goodsIssue->recipient_identifier ?? '-' }}
                    </span>
                </div>

                <div class="evidence-row">
                    <span class="evidence-label">Confirmed At</span>
                    <span class="evidence-value">
                        {{ $goodsIssue->receipt_confirmed_at?->format('d M Y H:i:s') ?? '-' }}
                    </span>
                </div>

                <div class="signature-panel">
                    <div class="signature-heading">
                        Recipient Digital Signature
                    </div>

                    @if (filled($goodsIssue->recipient_signature_path))
                        <img
                            class="signature-image"
                            src="{{ route('goods-issues.receive.signature', ['token' => $token]) }}"
                            alt="Recipient digital signature"
                        >
                    @else
                        <div class="signature-placeholder">
                            Signature evidence is not available.
                        </div>
                    @endif

                    <p class="read-only-note">
                        ✓ This receipt has already been confirmed.
                        This page is read-only.
                    </p>
                </div>

            </section>

        @elseif ($isCancelled)

            <section class="section-card">
                <div class="section-heading">
                    <div>
                        <h2>Transaction Cancelled</h2>
                        <p>This Goods Issue is retained for historical reference.</p>
                    </div>
                </div>

                <div class="notice notice-cancelled" style="margin-bottom:0;">
                    <div class="notice-icon">!</div>
                    <div>
                        Recipient confirmation is unavailable for this cancelled transaction.
                    </div>
                </div>
            </section>

        @elseif ($goodsIssue->canConfirmReceipt())

            <section class="section-card">

                <div class="section-heading">
                    <div>
                        <h2>Recipient Confirmation</h2>
                        <p>Complete the following information to acknowledge receipt.</p>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('goods-issues.receive.confirm', ['token' => $token]) }}"
                    id="receiptForm"
                >
                    @csrf

                    <label for="recipient_name">
                        Recipient Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="recipient_name"
                        name="recipient_name"
                        maxlength="255"
                        value="{{ old('recipient_name') }}"
                        placeholder="Enter recipient full name"
                        autocomplete="name"
                        required
                    >

                    @error('recipient_name')
                        <div class="field-error">{{ $message }}</div>
                    @enderror

                    <label for="recipient_identifier">
                        Employee ID <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="recipient_identifier"
                        name="recipient_identifier"
                        maxlength="100"
                        value="{{ old('recipient_identifier') }}"
                        placeholder="Enter employee ID"
                        autocomplete="off"
                        required
                    >

                    @error('recipient_identifier')
                        <div class="field-error">{{ $message }}</div>
                    @enderror

                    <label>
                        Digital Signature <span class="required">*</span>
                    </label>

                    <p class="signature-instruction">
                        Please sign inside the box using your finger on a mobile device
                        or your mouse on a computer.
                    </p>

                    <div class="signature-canvas-wrap">
                        <canvas id="signaturePad"></canvas>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="clear" id="clearSignature">
                            Clear Signature
                        </button>
                    </div>

                    <input
                        type="hidden"
                        name="signature"
                        id="signatureInput"
                    >

                    @error('signature')
                        <div class="field-error">{{ $message }}</div>
                    @enderror

                    <label class="check">
                        <input
                            type="checkbox"
                            name="acceptance"
                            value="1"
                            required
                        >

                        <span>
                            I confirm that I have received the goods and quantities
                            listed above in accordance with this Goods Issue.
                        </span>
                    </label>

                    @error('acceptance')
                        <div class="field-error">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="submit" id="submitReceipt">
                        ✓ &nbsp; Accept &amp; Agree
                    </button>

                </form>

            </section>

        @else

            <section class="section-card">
                <h2>Receipt Not Available</h2>
                <p class="muted">
                    This Goods Issue is not available for confirmation.
                </p>
            </section>

        @endif

        <footer class="footer">
            <div class="footer-note" align="text-align-center">
                <strong>NEXUS 2.0</strong><br>
                Inventory Transaction Management
            </div>

            <div class="footer-note" style="text-align:right;">
                DIGITAL GOODS ISSUE RECEIPT
            </div>
        </footer>

    </section>

    <div class="copyright">
        NEXUS 2.0 · DIGITAL GOODS ISSUE MANAGEMENT
    </div>

</main>

@if ($goodsIssue->canConfirmReceipt())
<script>
(() => {
    const canvas = document.getElementById('signaturePad');
    const context = canvas.getContext('2d');
    const form = document.getElementById('receiptForm');
    const signatureInput = document.getElementById('signatureInput');
    const clearButton = document.getElementById('clearSignature');
    const submitButton = document.getElementById('submitReceipt');

    let drawing = false;
    let hasSignature = false;

    function resizeCanvas() {
        const ratio = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();

        const previous = hasSignature ? canvas.toDataURL() : null;

        canvas.width = Math.max(1, Math.floor(rect.width * ratio));
        canvas.height = Math.max(1, Math.floor(rect.height * ratio));

        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.lineWidth = 2.2;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#17375e';

        if (previous) {
            const image = new Image();

            image.onload = () => {
                context.drawImage(image, 0, 0, rect.width, rect.height);
            };

            image.src = previous;
        }
    }

    function position(event) {
        const rect = canvas.getBoundingClientRect();

        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        };
    }

    canvas.addEventListener('pointerdown', (event) => {
        event.preventDefault();

        drawing = true;
        canvas.setPointerCapture(event.pointerId);

        const point = position(event);

        context.beginPath();
        context.moveTo(point.x, point.y);
    });

    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) return;

        event.preventDefault();

        const point = position(event);

        context.lineTo(point.x, point.y);
        context.stroke();

        hasSignature = true;
    });

    function stopDrawing() {
        drawing = false;
    }

    canvas.addEventListener('pointerup', stopDrawing);
    canvas.addEventListener('pointercancel', stopDrawing);
    canvas.addEventListener('lostpointercapture', stopDrawing);

    clearButton.addEventListener('click', () => {
        context.clearRect(0, 0, canvas.width, canvas.height);

        hasSignature = false;
        signatureInput.value = '';
    });

    form.addEventListener('submit', (event) => {
        if (!hasSignature) {
            event.preventDefault();
            alert('Please provide your digital signature.');
            return;
        }

        signatureInput.value = canvas.toDataURL('image/png');

        submitButton.disabled = true;
        submitButton.textContent = 'Processing Receipt Confirmation...';
    });

    resizeCanvas();

    window.addEventListener('resize', resizeCanvas);
})();
</script>
@endif

</body>
</html>