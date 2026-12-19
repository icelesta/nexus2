<div class="nexus-po-kpi space-y-4">
    <style>
        .nexus-po-kpi .po-kpi-toolbar {
            display:flex;
            justify-content:flex-end;
            align-items:center;
            gap:.65rem;
            flex-wrap:wrap;
        }
        .nexus-po-kpi .po-kpi-period-label {
            color:#64748b;
            font-size:.75rem;
            font-weight:800;
            letter-spacing:.06em;
            text-transform:uppercase;
        }
        .nexus-po-kpi .po-kpi-period {
            min-width:145px;
            padding:.6rem 2rem .6rem .8rem;
            border:1px solid #cbd5e1;
            border-radius:.65rem;
            background:white;
            color:#17324e;
            font-size:.8rem;
            font-weight:700;
        }
        .nexus-po-kpi .po-kpi-grid {
            display:grid;
            grid-template-columns:repeat(1,minmax(0,1fr));
            gap:1rem;
        }
        @media(min-width:640px) {
            .nexus-po-kpi .po-kpi-grid {
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }
        @media(min-width:1280px) {
            .nexus-po-kpi .po-kpi-grid {
                grid-template-columns:repeat(4,minmax(0,1fr));
            }
        }
        .nexus-po-kpi .po-kpi-card {
            position:relative;
            isolation:isolate;
            display:flex;
            min-width:0;
            min-height:160px;
            flex-direction:column;
            justify-content:space-between;
            overflow:hidden;
            padding:1.2rem;
            border:1px solid rgba(255,255,255,.3);
            border-radius:1rem;
            color:white;
            box-shadow:0 9px 22px rgba(15,35,55,.13);
            transition:transform .2s ease,box-shadow .2s ease;
        }
        .nexus-po-kpi .po-kpi-card:hover {
            transform:translateY(-4px);
            box-shadow:0 15px 28px rgba(15,35,55,.2);
        }
        .nexus-po-kpi .po-kpi-card::before {
            content:"";
            position:absolute;
            z-index:-1;
            width:165px;
            height:165px;
            right:-48px;
            bottom:-65px;
            border:1px solid rgba(255,255,255,.2);
            border-radius:50%;
            box-shadow:0 0 0 18px rgba(255,255,255,.05),
                       0 0 0 40px rgba(255,255,255,.035);
        }
        .nexus-po-kpi .po-kpi-top {
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:.5rem;
        }
        .nexus-po-kpi .po-kpi-label {
            color: #ffffff;
            font-size: 1.10rem;
            font-weight: 900;
            line-height: 1.3;
            letter-spacing: .065em;
            text-transform: uppercase;
            text-shadow: 0 1px 4px rgba(0,0,0,.12);
        }
        .nexus-po-kpi .po-kpi-icon {
            display:flex;
            width:2.7rem;
            height:2.7rem;
            flex:0 0 auto;
            align-items:center;
            justify-content:center;
            border:1px solid rgba(255,255,255,.5);
            border-radius:.85rem;
            background:rgba(255,255,255,.9);
            color:#16324f;
            box-shadow:0 4px 12px rgba(0,0,0,.08);
        }
        .nexus-po-kpi .po-kpi-icon svg {
            width:1.5rem;
            height:1.5rem;
        }

        .nexus-po-kpi .po-kpi-watermark {
            position: absolute;
            z-index: -1;
            right: .35rem;
            bottom: -.35rem;
            width: 8rem;
            height: 8rem;
            color: #fff;
            opacity: .15;
            pointer-events: none;
            transform: rotate(-10deg);
        }

        .nexus-po-kpi .po-kpi-watermark svg {
            width: 100%;
            height: 100%;
        }

        .nexus-po-kpi .po-kpi-value {
            margin-top:.65rem;
            color:white;
            font-size:clamp(2rem,2.4vw,2.5rem);
            font-weight:900;
            line-height:1.1;
            letter-spacing:-.04em;
            text-shadow:0 2px 8px rgba(0,0,0,.12);
        }
        .nexus-po-kpi .po-kpi-description {
            display:inline-flex;
            width:fit-content;
            max-width:100%;
            margin-top:.65rem;
            padding:.38rem .65rem;
            border:1px solid rgba(255,255,255,.5);
            border-radius:999px;
            background:rgba(255,255,255,.92);
            color:#17324e;
            font-size:.68rem;
            font-weight:800;
            line-height:1.35;
        }
        .nexus-po-kpi .po-kpi-total {
            background:linear-gradient(140deg,#36aaf5 0%,#1473d5 58%,#0753b6 100%);
        }
        .nexus-po-kpi .po-kpi-pending {
            background:linear-gradient(140deg,#ffbd45 0%,#f28a00 58%,#d96a00 100%);
        }
        .nexus-po-kpi .po-kpi-waiting {
            background:linear-gradient(140deg,#a65af2 0%,#7735d6 58%,#5221b1 100%);
        }
        .nexus-po-kpi .po-kpi-rejected {
            background:linear-gradient(140deg,#ff6262 0%,#e72f3a 58%,#bd172b 100%);
        }
        @media(max-width:640px) {
            .nexus-po-kpi .po-kpi-card {
                min-height:150px;
            }
        }
    </style>


@php($stats = $this->getStats())

<div class="po-kpi-toolbar">
    <span class="po-kpi-period-label">KPI Period</span>

    <select
        wire:model.live="period"
        class="po-kpi-period"
        aria-label="KPI period"
    >
        <option value="month">This Month</option>
        <option value="year">This Year</option>
        <option value="all">All Time</option>
    </select>
</div>

<div class="po-kpi-grid">

    {{-- TOTAL PURCHASE ORDERS --}}
    <div class="po-kpi-card po-kpi-total">

        <div class="po-kpi-watermark">
            <x-heroicon-o-clipboard-document-list />
        </div>

        <div class="po-kpi-top">
            <div class="po-kpi-label">Total Purchase Orders</div>

            <div class="po-kpi-icon">
                <x-heroicon-o-clipboard-document-list />
            </div>
        </div>

        <div>
            <div class="po-kpi-value">
                {{ number_format($stats['total']) }}
            </div>

            <div class="po-kpi-description">
                All PO Documents
            </div>
        </div>

    </div>


    {{-- PENDING --}}
    <div class="po-kpi-card po-kpi-pending">

        <div class="po-kpi-watermark">
            <x-heroicon-o-document-plus />
        </div>

        <div class="po-kpi-top">
            <div class="po-kpi-label">Pending</div>

            <div class="po-kpi-icon">
                <x-heroicon-o-document />
            </div>
        </div>

        <div>
            <div class="po-kpi-value">
                {{ number_format($stats['pending']) }}
            </div>

            <div class="po-kpi-description">
                Not Submitted Yet
            </div>
        </div>

    </div>


    {{-- WAITING APPROVAL --}}
    <div class="po-kpi-card po-kpi-waiting">

        <div class="po-kpi-watermark">
            <x-heroicon-o-clock />
        </div>

        <div class="po-kpi-top">
            <div class="po-kpi-label">Waiting Approval</div>

            <div class="po-kpi-icon">
                <x-heroicon-o-clock />
            </div>
        </div>

        <div>
            <div class="po-kpi-value">
                {{ number_format($stats['waiting']) }}
            </div>

            <div class="po-kpi-description">
                Awaiting Approval
            </div>
        </div>

    </div>


    {{-- REJECTED --}}
    <div class="po-kpi-card po-kpi-rejected">

        <div class="po-kpi-watermark">
            <x-heroicon-o-x-circle />
        </div>

        <div class="po-kpi-top">
            <div class="po-kpi-label">Rejected</div>

            <div class="po-kpi-icon">
                <x-heroicon-o-x-circle />
            </div>
        </div>

        <div>
            <div class="po-kpi-value">
                {{ number_format($stats['rejected']) }}
            </div>

            <div class="po-kpi-description">
                Rejected Documents
            </div>
        </div>

    </div>

</div>