<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Goods Issue Handover - {{ $goodsIssue->gi_no }}</title>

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
            --surface: #ffffff;
            --background: #eef3f8;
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
            max-width: 760px;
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

        .section-heading {
            margin-bottom: 15px;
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

        .qr-panel {
            padding: 25px 18px;
            text-align: center;
            background: linear-gradient(145deg, #f6f9fc, #edf4fa);
            border: 1px solid #e2ebf4;
            border-radius: 16px;
        }

        .qr-frame {
            display: flex;
            align-items: center;
            justify-content: center;
            width: min(100%, 340px);
            margin: 0 auto 15px;
            padding: 16px;
            background: white;
            border: 1px solid #e8edf3;
            border-radius: 14px;
            box-shadow: 0 7px 22px rgba(25, 56, 88, .08);
        }

        .qr svg {
            display: block;
            width: 100%;
            height: auto;
        }

        .qr-caption {
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
        }

        .qr-hint {
            max-width: 440px;
            margin: 6px auto 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-top: 17px;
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

        .info-section {
            margin-top: 23px;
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

        .evidence-section {
            margin-top: 23px;
            padding: 19px;
            background: #f7fbf9;
            border: 1px solid #dcefe5;
            border-radius: 13px;
        }

        .evidence-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 15px;
            color: #176a49;
            font-size: 13px;
            font-weight: 700;
        }

        .evidence-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid #e3eee8;
        }

        .evidence-row:last-child {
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
            line-height: 1.6;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 17px;
            color: white;
            background: linear-gradient(110deg, var(--navy), var(--blue));
            border-radius: 9px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            transition: transform .2s, box-shadow .2s;
            white-space: nowrap;
        }

        .back-button:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 17px rgba(18, 52, 90, .22);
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
                padding: 17px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .footer {
                align-items: stretch;
                flex-direction: column;
            }

            .back-button {
                width: 100%;
            }

            .system-label {
                display: none;
            }

            .evidence-row {
                align-items: flex-start;
                flex-direction: column;
                gap: 4px;
            }

            .evidence-value {
                text-align: left;
            }
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .page-container {
                max-width: 100%;
            }

            .hero,
            .content {
                box-shadow: none;
            }

            .back-button,
            .copyright {
                display: none;
            }
        }
    </style>
</head>

<body>

@php
    $isAwaiting = $goodsIssue->status === \App\Models\GoodsIssue::STATUS_AWAITING_RECEIPT;
    $isCompleted = $goodsIssue->status === \App\Models\GoodsIssue::STATUS_COMPLETED;
    $isCancelled = $goodsIssue->status === \App\Models\GoodsIssue::STATUS_CANCELLED;

    $statusClass = $isCompleted
        ? 'status-completed'
        : ($isCancelled ? 'status-cancelled' : 'status-awaiting');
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

        <div class="system-label">DIGITAL GOODS HANDOVER</div>
    </header>

    <section class="hero">
        <div class="hero-content">

            <div class="hero-top">
                <div class="eyebrow">Inventory Transaction / Goods Issue</div>

                <span class="status {{ $statusClass }}">
                    {{ str_replace('_', ' ', $goodsIssue->status) }}
                </span>
            </div>

            <h1>Goods Issue Handover</h1>

            <p class="hero-description">
                Digital Goods Receipt & Recipient Verification
            </p>

            <div class="document-number">
                {{ $goodsIssue->gi_no }}
            </div>

        </div>
    </section>

    <section class="content">

        <div class="section-heading">
            <h2>Recipient QR Code</h2>
            <p>Scan the QR code to access this Goods Issue receipt.</p>
        </div>

        <div class="qr-panel">

            <div class="qr-frame">
                <div class="qr">
                    {!! $qrSvg !!}
                </div>
            </div>

            @if($isAwaiting)
                <div class="qr-caption">Scan this QR code</div>
                <p class="qr-hint">
                    Ask the recipient to scan this QR using their phone camera
                    and complete the receipt confirmation.
                </p>
            @elseif($isCompleted)
                <div class="qr-caption">Goods Issue Receipt Confirmed</div>
                <p class="qr-hint">
                    This QR code is retained as transaction evidence.
                    The receipt has already been confirmed and is read-only.
                </p>
            @elseif($isCancelled)
                <div class="qr-caption">Cancelled Goods Issue</div>
                <p class="qr-hint">
                    This QR code is retained for historical reference.
                    This transaction can no longer be confirmed.
                </p>
            @endif

        </div>

        @if($isAwaiting)
            <div class="notice notice-awaiting">
                <div class="notice-icon">◷</div>
                <div>
                    <strong>Awaiting Recipient Confirmation</strong><br>
                    Inventory stock will only be posted after the recipient
                    completes the receipt confirmation.
                </div>
            </div>
        @elseif($isCompleted)
            <div class="notice notice-completed">
                <div class="notice-icon">✓</div>
                <div>
                    <strong>Receipt Successfully Confirmed</strong><br>
                    The recipient has accepted the issued goods.
                    This transaction is now completed and read-only.
                </div>
            </div>
        @elseif($isCancelled)
            <div class="notice notice-cancelled">
                <div class="notice-icon">!</div>
                <div>
                    <strong>Goods Issue Cancelled</strong><br>
                    This transaction has been cancelled.
                    The QR code is retained for audit reference only.
                </div>
            </div>
        @endif

        <section class="info-section">

            <div class="section-heading">
                <h2>Transaction Information</h2>
                <p>Goods Issue document details</p>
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

                <div class="info-item">
                    <span class="info-label">Goods Issue Number</span>
                    <div class="info-value">
                        {{ $goodsIssue->gi_no }}
                    </div>
                </div>

                <div class="info-item">
                    <span class="info-label">Transaction Status</span>
                    <div class="info-value">
                        {{ str_replace('_', ' ', $goodsIssue->status) }}
                    </div>
                </div>

            </div>
        </section>

        @if($isCompleted && filled($goodsIssue->receipt_confirmed_at))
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
                        {{ $goodsIssue->receipt_confirmed_at->format('d M Y H:i:s') }}
                    </span>
                </div>

                <div class="evidence-row">
                    <span class="evidence-label">Signature Verification</span>
                    <span class="evidence-value">
                        {{ filled($goodsIssue->recipient_signature_sha256) ? 'SHA-256 Recorded' : 'Not Available' }}
                    </span>
                </div>

            </section>
        @endif

        <footer class="footer">

            <div class="footer-note">
                <strong>NEXUS 2.0</strong><br>
                Inventory Transaction Management
            </div>

            <a class="back-button"
               href="{{ route('filament.admin.resources.goods-issues.index') }}">
                ← Back to Goods Issues
            </a>

        </footer>

    </section>

    <div class="copyright">
        NEXUS 2.0 · DIGITAL GOODS ISSUE MANAGEMENT
    </div>

</main>

</body>
</html>