<x-filament-panels::page>

    <style>
        /* =====================================================
           NEXUS PURCHASING DASHBOARD — STAGE 1
           Scoped styles only
        ===================================================== */

        .nexus-purchasing-dashboard {
            --np-navy: #10243b;
            --np-navy-deep: #091a2d;
            --np-gold: #c9a45c;
            --np-gold-light: #e4c783;
        }

        .nexus-purchasing-dashboard .np-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .nexus-purchasing-dashboard .np-title {
            color: var(--np-navy);
            font-size: 1.9rem;
            font-weight: 800;
            letter-spacing: -0.04em;
        }

        .dark .nexus-purchasing-dashboard .np-title {
            color: #f8fafc;
        }

        .nexus-purchasing-dashboard .np-subtitle {
            margin-top: .3rem;
            color: #64748b;
            font-size: .85rem;
        }

        .nexus-purchasing-dashboard .np-date {
            text-align: right;
        }

        .nexus-purchasing-dashboard .np-date-day {
            color: var(--np-gold);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .nexus-purchasing-dashboard .np-date-value {
            color: var(--np-navy);
            font-size: 1.2rem;
            font-weight: 750;
        }

        .dark .nexus-purchasing-dashboard .np-date-value {
            color: #f8fafc;
        }

        /* WELCOME BANNER */

        .nexus-purchasing-dashboard .np-hero {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            min-height: 230px;
            padding: 2.25rem;
            border: 1px solid rgba(201,164,92,.35);
            border-radius: 1.25rem;
            background:
                linear-gradient(90deg,
                    rgba(7,22,39,.97) 0%,
                    rgba(12,34,56,.91) 48%,
                    rgba(12,34,56,.50) 100%),
                url('/images/nexus/purchasing-oil-gas-banner.jpg')
                center 48% / cover no-repeat,
                linear-gradient(120deg,#091a2d,#244766);
            box-shadow: 0 15px 35px rgba(9,26,45,.16);
        }

        .nexus-purchasing-dashboard .np-hero::after {
            content: "";
            position: absolute;
            z-index: -1;
            right: -70px;
            bottom: -150px;
            width: 330px;
            height: 330px;
            border: 1px solid rgba(228,199,131,.25);
            border-radius: 50%;
            box-shadow:
                0 0 0 25px rgba(228,199,131,.035),
                0 0 0 55px rgba(228,199,131,.025);
        }

        .nexus-purchasing-dashboard .np-hero-content {
            position: relative;
            z-index: 1;
            max-width: 720px;
        }

        .nexus-purchasing-dashboard .np-hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            color: var(--np-gold-light);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        .nexus-purchasing-dashboard .np-hero-title {
            margin-top: 1rem;
            color: #fff;
            font-size: clamp(1.8rem, 4vw, 2.65rem);
            font-weight: 850;
            line-height: 1.15;
            letter-spacing: -.04em;
        }

        .nexus-purchasing-dashboard .np-hero-description {
            max-width: 650px;
            margin-top: .9rem;
            color: #d7e1ec;
            font-size: .92rem;
            line-height: 1.8;
        }

        .nexus-purchasing-dashboard .np-hero-line {
            width: 65px;
            height: 3px;
            margin-top: 1.4rem;
            border-radius: 5px;
            background: var(--np-gold);
        }

        /* FILTER PANEL */

        .nexus-purchasing-dashboard .np-filter {
            overflow: hidden;
            border: 1px solid #dbe2ea;
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15,35,55,.055);
        }

        .dark .nexus-purchasing-dashboard .np-filter {
            border-color: #334155;
            background: #172638;
        }

        .nexus-purchasing-dashboard .np-filter-accent {
            height: 4px;
            background: linear-gradient(
                90deg,
                var(--np-navy),
                #315675,
                var(--np-gold)
            );
        }

        .nexus-purchasing-dashboard .np-filter-body {
            padding: 1.4rem;
        }

        .nexus-purchasing-dashboard .np-filter-heading {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.35rem;
        }

        .nexus-purchasing-dashboard .np-filter-title {
            color: #172b43;
            font-size: .95rem;
            font-weight: 800;
        }

        .dark .nexus-purchasing-dashboard .np-filter-title {
            color: #f8fafc;
        }

        .nexus-purchasing-dashboard .np-filter-description {
            margin-top: .2rem;
            color: #8492a4;
            font-size: .75rem;
        }

        .nexus-purchasing-dashboard .np-filter-status {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .45rem .75rem;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            color: #64748b;
            font-size: .7rem;
            font-weight: 700;
        }

        .nexus-purchasing-dashboard .np-filter-status.is-active {
            border-color: #e7d8b6;
            background: #fbf7ed;
            color: #92713a;
        }

        .nexus-purchasing-dashboard .np-filter-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #94a3b8;
        }

        .nexus-purchasing-dashboard .np-filter-status.is-active .np-filter-dot {
            background: #c49b4b;
        }

        .nexus-purchasing-dashboard .np-filter-label {
            display: flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: .55rem;
            color: #64748b;
            font-size: .69rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .dark .nexus-purchasing-dashboard .np-filter-label {
            color: #cbd5e1;
        }

        .nexus-purchasing-dashboard .np-filter-control {
            display: block;
            width: 100%;
            min-height: 43px;
            border: 1px solid #dbe2ea;
            border-radius: .7rem;
            background-color: #f8fafc;
            padding: .65rem .85rem;
            color: #334155;
            font-size: .82rem;
            font-weight: 600;
            transition: .2s ease;
        }

        .dark .nexus-purchasing-dashboard .np-filter-control {
            border-color: #475569;
            background-color: #0f1e30;
            color: #f1f5f9;
        }

        .nexus-purchasing-dashboard .np-filter-control:focus {
            border-color: var(--np-gold);
            outline: none;
            box-shadow: 0 0 0 3px rgba(201,164,92,.16);
        }

        .nexus-purchasing-dashboard .np-refresh {
            display: inline-flex;
            width: 100%;
            min-height: 43px;
            align-items: center;
            justify-content: center;
            gap: .55rem;
            border: 1px solid #b28d4b;
            border-radius: .7rem;
            background: linear-gradient(120deg,#10243b,#203e5c);
            padding: .65rem 1rem;
            color: #fff;
            font-size: .8rem;
            font-weight: 800;
            transition: .2s ease;
        }

        .nexus-purchasing-dashboard .np-refresh:hover {
            border-color: var(--np-gold-light);
            background: linear-gradient(120deg,#1a3653,#315675);
            box-shadow: 0 5px 15px rgba(16,36,59,.18);
            transform: translateY(-1px);
        }

        @media (max-width: 640px) {
            .nexus-purchasing-dashboard .np-hero {
                min-height: 210px;
                padding: 1.4rem;
            }

            .nexus-purchasing-dashboard .np-date {
                text-align: left;
            }

            .nexus-purchasing-dashboard .np-filter-body {
                padding: 1rem;
            }
        }


        /* =====================================================
           COLORFUL PURCHASING KPI CARDS — STAGE 2
        ===================================================== */

        .nexus-purchasing-dashboard .np-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.1rem;
        }

        @media (min-width: 640px) {
            .nexus-purchasing-dashboard .np-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (min-width: 1280px) {
            .nexus-purchasing-dashboard .np-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1536px) {
            .nexus-purchasing-dashboard .np-kpi-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }

        .nexus-purchasing-dashboard .np-kpi-card {
            --kpi-light: rgba(255,255,255,.18);
            position: relative;
            isolation: isolate;
            display: flex;
            min-width: 0;
            min-height: 174px;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 1.25rem;
            border: 1px solid rgba(255,255,255,.28);
            border-radius: 1.1rem;
            color: #fff;
            box-shadow: 0 9px 22px rgba(15,35,55,.13);
            transition: transform .22s ease, box-shadow .22s ease;
        }

        .nexus-purchasing-dashboard .np-kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 28px rgba(15,35,55,.2);
        }

        .nexus-purchasing-dashboard .np-kpi-card::before {
            content: "";
            position: absolute;
            z-index: -1;
            width: 175px;
            height: 175px;
            right: -48px;
            bottom: -65px;
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 50%;
            box-shadow:
                0 0 0 18px rgba(255,255,255,.045),
                0 0 0 40px rgba(255,255,255,.035);
        }

        .nexus-purchasing-dashboard .np-kpi-watermark {
            position: absolute;
            z-index: -1;
            right: .45rem;
            bottom: .15rem;
            width: 7.5rem;
            height: 7.5rem;
            color: #fff;
            opacity: .16;
            pointer-events: none;
            transform: rotate(-9deg);
        }

        .nexus-purchasing-dashboard .np-kpi-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .5rem;
        }

        .nexus-purchasing-dashboard .np-kpi-label {
            max-width: 72%;
            color: rgba(255,255,255,.96);
            font-size: .7rem;
            font-weight: 850;
            line-height: 1.45;
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .nexus-purchasing-dashboard .np-kpi-icon {
            display: flex;
            width: 2.65rem;
            height: 2.65rem;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255,255,255,.48);
            border-radius: .85rem;
            background: rgba(255,255,255,.88);
            color: #16324f;
            box-shadow: 0 4px 12px rgba(0,0,0,.08);
        }

        .nexus-purchasing-dashboard .np-kpi-icon svg {
            width: 1.45rem;
            height: 1.45rem;
        }

        .nexus-purchasing-dashboard .np-kpi-value {
            position: relative;
            z-index: 1;
            margin-top: .6rem;
            color: #fff;
            font-size: clamp(1.9rem, 2.2vw, 2.35rem);
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -.045em;
            overflow-wrap: anywhere;
            text-shadow: 0 2px 8px rgba(0,0,0,.12);
        }

        .nexus-purchasing-dashboard .np-kpi-value.is-currency {
            font-size: clamp(1.2rem, 1.55vw, 1.65rem);
            letter-spacing: -.035em;
        }

        .nexus-purchasing-dashboard .np-kpi-description {
            position: relative;
            z-index: 1;
            display: inline-flex;
            width: fit-content;
            max-width: 100%;
            align-items: center;
            gap: .4rem;
            margin-top: .65rem;
            padding: .38rem .65rem;
            border: 1px solid rgba(255,255,255,.5);
            border-radius: 999px;
            background: rgba(255,255,255,.91);
            color: #17324e;
            font-size: .7rem;
            font-weight: 800;
            line-height: 1.35;
        }

        .nexus-purchasing-dashboard .np-kpi-mr {
            background: linear-gradient(140deg,#36aaf5 0%,#1473d5 58%,#0753b6 100%);
        }

        .nexus-purchasing-dashboard .np-kpi-assignment {
            background: linear-gradient(140deg,#ffad22 0%,#f28a00 58%,#d96a00 100%);
        }

        .nexus-purchasing-dashboard .np-kpi-po {
            background: linear-gradient(140deg,#20c875 0%,#0aa65b 58%,#087b48 100%);
        }

        .nexus-purchasing-dashboard .np-kpi-open {
            background: linear-gradient(140deg,#ff6262 0%,#e72f3a 58%,#bd172b 100%);
        }

        .nexus-purchasing-dashboard .np-kpi-spend {
            background: linear-gradient(140deg,#a65af2 0%,#7735d6 58%,#5221b1 100%);
        }

        .nexus-purchasing-dashboard .np-kpi-approval {
            background: linear-gradient(140deg,#ffc52f 0%,#efa900 58%,#c98100 100%);
        }

        @media (max-width: 640px) {
            .nexus-purchasing-dashboard .np-kpi-card {
                min-height: 160px;
            }

            .nexus-purchasing-dashboard .np-kpi-watermark {
                width: 6.5rem;
                height: 6.5rem;
            }
        }

    </style>

    <div class="nexus-purchasing-dashboard space-y-6">

        {{-- ========================================================= --}}
        {{-- PAGE HEADER --}}
        {{-- ========================================================= --}}

        <div class="np-header">

            <div>
                <div class="np-title">
                    Purchasing Dashboard
                </div>

                <div class="np-subtitle">
                    Procurement Performance & Operational Overview
                </div>
            </div>

            <div class="np-date">
                <div class="np-date-day">
                    {{ now()->format('l') }}
                </div>

                <div class="np-date-value">
                    {{ now()->format('d F Y') }}
                </div>
            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- WELCOME BANNER --}}
        {{-- ========================================================= --}}

        <section class="np-hero">

            <div class="np-hero-content">

                <div class="np-hero-eyebrow">
                    <span>◆</span>
                    NEXUS 2.0 · PURCHASING COMMAND CENTER
                </div>

                <h2 class="np-hero-title">
                    Procurement Intelligence
                </h2>

                <p class="np-hero-description">
                    Manage Material Requisition, Assignment Material
                    Requisition, Purchase Orders, Goods Receipt,
                    Vendor Performance and Purchasing Analytics
                    from one integrated command center.
                </p>

                <div class="np-hero-line"></div>

            </div>

        </section>

        {{-- ========================================================= --}}
        {{-- DASHBOARD FILTER --}}
        {{-- ========================================================= --}}

        @php
            $hasActiveFilters =
                $branchFilter !== null ||
                $departmentFilter !== null ||
                $dateFrom !== now()->startOfMonth()->toDateString() ||
                $dateTo !== now()->endOfMonth()->toDateString();
        @endphp

        <section class="np-filter">

            <div class="np-filter-accent"></div>

            <div class="np-filter-body">

                <div class="np-filter-heading">

                    <div class="flex items-center gap-3">

                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                            <x-filament::icon
                                icon="heroicon-o-funnel"
                                class="h-5 w-5"
                            />
                        </div>

                        <div>
                            <div class="np-filter-title">
                                Dashboard Filters
                            </div>

                            <div class="np-filter-description">
                                Refine purchasing analytics
                            </div>
                        </div>

                    </div>

                    <div class="np-filter-status {{ $hasActiveFilters ? 'is-active' : '' }}">
                        <span class="np-filter-dot"></span>

                        {{ $hasActiveFilters ? 'Custom Filters Applied' : 'Default Period' }}
                    </div>

                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-12">

                    {{-- Branch --}}
                    <div class="xl:col-span-3">

                        <label class="np-filter-label">
                            <x-filament::icon icon="heroicon-o-building-office-2" class="h-4 w-4"/>
                            Branch
                        </label>

                        <select
                            wire:model.live="branchFilter"
                            class="np-filter-control"
                        >
                            <option value="">All Branch</option>

                            @foreach ($this->branchOptions as $id => $name)
                                <option value="{{ $id }}">
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>

                    </div>

                    {{-- Department --}}
                    <div class="xl:col-span-3">

                        <label class="np-filter-label">
                            <x-filament::icon icon="heroicon-o-briefcase" class="h-4 w-4"/>
                            Department
                        </label>

                        <select
                            wire:model.live="departmentFilter"
                            class="np-filter-control"
                        >
                            <option value="">All Department</option>

                            @foreach ($this->departmentOptions as $id => $name)
                                <option value="{{ $id }}">
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>

                    </div>

                    {{-- Date From --}}
                    <div class="xl:col-span-2">

                        <label class="np-filter-label">
                            <x-filament::icon icon="heroicon-o-calendar" class="h-4 w-4"/>
                            From
                        </label>

                        <input
                            type="date"
                            wire:model.live="dateFrom"
                            class="np-filter-control"
                        >

                    </div>

                    {{-- Date To --}}
                    <div class="xl:col-span-2">

                        <label class="np-filter-label">
                            <x-filament::icon icon="heroicon-o-calendar" class="h-4 w-4"/>
                            To
                        </label>

                        <input
                            type="date"
                            wire:model.live="dateTo"
                            class="np-filter-control"
                        >

                    </div>

                    {{-- Refresh --}}
                    <div class="flex items-end xl:col-span-2">

                        <button
                            type="button"
                            wire:click="$refresh"
                            class="np-refresh"
                        >
                            <x-filament::icon
                                icon="heroicon-o-arrow-path"
                                class="h-4 w-4"
                            />

                            Refresh Dashboard
                        </button>

                    </div>

                </div>

            </div>

        </section>

        {{-- END STAGE 1 --}}


        {{-- ========================================================= --}}
        {{-- KPI SECTION — COLORFUL ENTERPRISE CARDS --}}
        {{-- UI ONLY — DATA / QUERY UNCHANGED --}}
        {{-- ========================================================= --}}

        <div class="np-kpi-grid">

            {{-- MATERIAL REQUISITION --}}
            <div class="np-kpi-card np-kpi-mr">

                <x-filament::icon
                    icon="heroicon-o-clipboard-document-check"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Material Requisition
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-document-text"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value">
                        {{ number_format($this->materialRequisitionCount) }}
                    </div>

                    <div class="np-kpi-description">
                        +12 This Month
                    </div>
                </div>

            </div>


            {{-- ASSIGNMENT --}}
            <div class="np-kpi-card np-kpi-assignment">

                <x-filament::icon
                    icon="heroicon-o-user-group"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Assignment
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-user-plus"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value">
                        {{ number_format($this->assignmentMaterialRequisitionCount) }}
                    </div>

                    <div class="np-kpi-description">
                        Purchasing PIC Assignment
                    </div>
                </div>

            </div>


            {{-- PURCHASE ORDER --}}
            <div class="np-kpi-card np-kpi-po">

                <x-filament::icon
                    icon="heroicon-o-shopping-cart"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Purchase Order
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-clipboard-document-list"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value">
                        {{ number_format($this->purchaseOrderCount) }}
                    </div>

                    <div class="np-kpi-description">
                        Generated PO
                    </div>
                </div>

            </div>


            {{-- OPEN PURCHASE ORDER --}}
            <div class="np-kpi-card np-kpi-open">

                <x-filament::icon
                    icon="heroicon-o-clock"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Open (PO)
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-clock"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value">
                        {{ number_format($this->openPurchaseOrderCount) }}
                    </div>

                    <div class="np-kpi-description">
                        Waiting Receipt
                    </div>
                </div>

            </div>


            {{-- TOTAL SPEND --}}
            <div class="np-kpi-card np-kpi-spend">

                <x-filament::icon
                    icon="heroicon-o-chart-bar-square"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Total Spend
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-banknotes"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value is-currency">
                        Rp {{ number_format(
                            $this->purchaseOrderSpend,
                            0,
                            ',',
                            '.'
                        ) }}
                    </div>

                    <div class="np-kpi-description">
                        Current Period
                    </div>
                </div>

            </div>


            {{-- PENDING APPROVAL --}}
            <div class="np-kpi-card np-kpi-approval">

                <x-filament::icon
                    icon="heroicon-o-document-check"
                    class="np-kpi-watermark"
                />

                <div class="np-kpi-top">
                    <div class="np-kpi-label">
                        Pending Approval
                    </div>

                    <div class="np-kpi-icon">
                        <x-filament::icon icon="heroicon-o-exclamation-circle"/>
                    </div>
                </div>

                <div>
                    <div class="np-kpi-value">
                        {{ number_format($this->pendingApprovalCount) }}
                    </div>

                    <div class="np-kpi-description">
                        Documents
                    </div>
                </div>

            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- PURCHASING WORKFLOW PIPELINE --}}
        {{-- UI ONLY — DATA / QUERY UNCHANGED --}}
        {{-- ========================================================= --}}

        <div class="overflow-x-auto">

            <div class="flex w-full min-w-[1050px] items-center px-6 py-6">

                @php

                    $pipeline = [

                        [
                            'code' => 'DM',
                            'title' => 'Direct Market',
                            'count' => $this->directMarketCount,
                            'status' => 'Open',
                            'icon' => 'heroicon-o-document-text',

                            'iconBg' => 'bg-gradient-to-br from-blue-50 to-blue-200',
                            'iconColor' => 'text-blue-600',

                            'connectorColor' => '#3b82f6',
                        ],

                        [
                            'code' => 'ADM',
                            'title' => 'Assignment Direct Market',
                            'count' => $this->assignmentDirectMarketCount,
                            'status' => 'In Progress',
                            'icon' => 'heroicon-o-user-plus',

                            'iconBg' => 'bg-gradient-to-br from-amber-50 to-amber-200',
                            'iconColor' => 'text-amber-600',

                            'connectorColor' => '#f59e0b',
                        ],

                        [
                            'code' => 'RR',
                            'title' => 'Receiving Record',
                            'count' => $this->goodsReceiptCount,
                            'status' => 'Receiving',
                            'icon' => 'heroicon-o-archive-box',

                            'iconBg' => 'bg-gradient-to-br from-rose-50 to-rose-200',
                            'iconColor' => 'text-rose-600',

                            'connectorColor' => '#f43f5e',
                        ],

                    ];

                @endphp


                @foreach($pipeline as $stage)

                    {{-- ================================================= --}}
                    {{-- PIPELINE CARD --}}
                    {{-- ================================================= --}}


                    <div class="min-w-0 flex-1">

                        <div
                            class="relative isolate min-h-[190px] overflow-hidden rounded-2xl
                                   border border-white/20
                                   bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800
                                   px-5 py-5 text-white shadow-lg
                                   transition-all duration-200 hover:-translate-y-1 hover:shadow-xl"
                            @if($stage['code'] === 'DM')
                                style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 55%, #1e40af 100%);"
                            @elseif($stage['code'] === 'ADM')
                                style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 55%, #b45309 100%);"
                            @else
                                style="background: linear-gradient(135deg, #10b981 0%, #059669 55%, #047857 100%);"
                            @endif
                        >

                            {{-- LARGE BACKGROUND WATERMARK --}}
                            <div class="pointer-events-none absolute -bottom-5 -right-4 z-0 opacity-[0.13]">
                                <x-filament::icon
                                    :icon="$stage['icon']"
                                    class="h-36 w-36 text-white"
                                />
                            </div>

                            {{-- CARD CONTENT --}}
                            <div class="relative z-10">

                                {{-- HEADER --}}
                                <div class="flex items-start justify-between gap-3">

                                    <div>
                                        <div class="text-[10px] font-bold tracking-[0.25em] text-white/75">
                                            {{ $stage['code'] }}
                                        </div>

                                        <div class="mt-1.5 text-base font-semibold leading-5 text-white">
                                            {{ $stage['title'] }}
                                        </div>
                                    </div>

                                    {{-- ICON --}}
                                    <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-white/20 text-white ring-1 ring-white/30 backdrop-blur-sm">
                                        <x-filament::icon
                                            :icon="$stage['icon']"
                                            class="h-6 w-6"
                                        />
                                    </div>

                                </div>

                                {{-- KPI COUNT --}}
                                <div class="mt-6">
                                    <div class="text-4xl font-extrabold leading-none tracking-tight text-white">
                                        {{ number_format($stage['count']) }}
                                    </div>

                                    <div class="mt-2 text-xs font-medium text-white/75">
                                        Total Documents
                                    </div>
                                </div>

                                {{-- STATUS --}}
                                <div class="mt-4">
                                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/15 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                                        <span class="h-2 w-2 rounded-full bg-white"></span>
                                        {{ $stage['status'] }}
                                    </span>
                                </div>

                            </div>

                        </div>

                    </div>



                    {{-- ================================================= --}}
                    {{-- CONNECTOR --}}
                    {{-- ================================================= --}}

                    @if(!$loop->last)

                        <div
                            class="relative z-10 flex min-w-[110px] flex-1 items-center"
                        >

                            {{-- Line Before Arrow --}}
                            <div
                                class="h-[2px] flex-1"
                                style="
                                    background-color: {{ $stage['connectorColor'] }};
                                    opacity: 0.45;
                                "
                            ></div>


                            {{-- Arrow --}}
                            <div
                                class="relative z-20 mx-3 flex h-9 w-9 flex-shrink-0
                                       items-center justify-center
                                       rounded-full
                                       border border-gray-200
                                       bg-white
                                       shadow-sm"
                            >

                                <x-filament::icon
                                    icon="heroicon-m-chevron-right"
                                    class="h-4 w-4 text-gray-500"
                                />

                            </div>


                            {{-- Line After Arrow --}}
                            <div
                                class="h-[2px] flex-1"
                                style="
                                    background-color: {{ $stage['connectorColor'] }};
                                    opacity: 0.45;
                                "
                            ></div>

                        </div>

                    @endif

                @endforeach

            </div>

        </div>


        {{-- ============================================================= --}}
        {{-- PURCHASING ANALYTICS CHARTS --}}
        {{-- 2 ROW × 2 COLUMN ENTERPRISE LAYOUT --}}
        {{-- UI ONLY — DATA / QUERY / FUNCTION UNCHANGED --}}
        {{-- ============================================================= --}}

        <div class="space-y-6">


            {{-- ========================================================= --}}
            {{-- ROW 1 --}}
            {{-- PURCHASE VALUE TREND + TOP 5 CATEGORIES --}}
            {{-- ========================================================= --}}

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">


                {{-- ===================================================== --}}
                {{-- PURCHASE VALUE TREND --}}
                {{-- ===================================================== --}}
                {{-- ANNUAL CHART — UI ONLY --}}
                {{-- Branch / Department respected --}}
                {{-- From / To filter intentionally ignored --}}
                {{-- ===================================================== --}}

                <div class="min-w-0">

                    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

                        {{-- HEADER --}}

                        <div class="flex items-center justify-between border-b border-blue-400/30 bg-gradient-to-r from-blue-700 via-blue-600 to-cyan-600 px-6 py-5">

                            <div>

                                <div class="flex items-center gap-3">

                                    <div
                                        class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20"
                                    >

                                        <x-filament::icon
                                            icon="heroicon-o-arrow-trending-up"
                                            class="h-5 w-5 text-white"
                                        />

                                    </div>

                                    <div>

                                        <h3 class="text-lg font-semibold text-white">

                                            Purchase Value Trend

                                            <span class="font-normal text-white-500">
                                                (IDR)
                                            </span>

                                        </h3>

                                        <p class="mt-0.5 text-xs text-blue-100">
                                            Approved Purchase Orders by month
                                        </p>

                                    </div>

                                </div>

                            </div>


                            {{-- PERIOD --}}

                            <div
                                class="flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white shadow-sm"
                            >

                                <span>
                                    This Year
                                </span>

                                <span class="text-xs font-bold text-gray-900">
                                    {{ now()->year }}
                                </span>

                                <x-filament::icon
                                    icon="heroicon-m-chevron-down"
                                    class="h-4 w-4 text-gray-400"
                                />

                            </div>

                        </div>


                        {{-- CHART --}}

                        <div class="px-6 pb-6 pt-4">

                            @php

                                $trendData = $this->purchaseValueTrend;

                                $trendValues = collect($trendData)
                                    ->pluck('purchase_value')
                                    ->map(fn ($value) => (float) $value);

                                $maxTrendValue = (float) (
                                    $trendValues->max() ?? 0
                                );

                                /*
                                |--------------------------------------------------------------------------
                                | Dynamic Chart Scale
                                |--------------------------------------------------------------------------
                                */

                                if ($maxTrendValue <= 0) {

                                    $chartMax = 100000;

                                } else {

                                    $magnitude = pow(
                                        10,
                                        floor(log10($maxTrendValue))
                                    );

                                    $step = $magnitude / 2;

                                    $chartMax = ceil(
                                        $maxTrendValue / $step
                                    ) * $step;

                                }

                                $chartMax = max(
                                    $chartMax,
                                    100000
                                );

                                /*
                                |--------------------------------------------------------------------------
                                | SVG Coordinates
                                |--------------------------------------------------------------------------
                                */

                                $chartLeft   = 70;
                                $chartRight  = 970;
                                $chartTop    = 30;
                                $chartBottom = 275;

                                $chartWidth = $chartRight - $chartLeft;
                                $chartHeight = $chartBottom - $chartTop;

                                $pointCount = count($trendData);

                                $points = [];

                                foreach ($trendData as $index => $trend) {

                                    $x = $chartLeft
                                        + (
                                            $index
                                            * (
                                                $chartWidth
                                                / max($pointCount - 1, 1)
                                            )
                                        );

                                    $value = (float) $trend['purchase_value'];

                                    $y = $chartBottom
                                        - (
                                            ($value / $chartMax)
                                            * $chartHeight
                                        );

                                    $points[] = [
                                        'x' => $x,
                                        'y' => $y,
                                        'value' => $value,
                                        'label' => $trend['label'],
                                    ];

                                }

                                /*
                                |--------------------------------------------------------------------------
                                | SVG Line Path
                                |--------------------------------------------------------------------------
                                */

                                $linePath = collect($points)
                                    ->map(
                                        fn ($point, $index) =>
                                            ($index === 0 ? 'M' : 'L')
                                            . ' '
                                            . round($point['x'], 2)
                                            . ' '
                                            . round($point['y'], 2)
                                    )
                                    ->implode(' ');

                                /*
                                |--------------------------------------------------------------------------
                                | IDR Formatter
                                |--------------------------------------------------------------------------
                                */

                                $formatChartValue = function ($value) {

                                    $value = (float) $value;

                                    if ($value >= 1000000000) {

                                        return 'Rp '
                                            . rtrim(
                                                rtrim(
                                                    number_format(
                                                        $value / 1000000000,
                                                        1,
                                                        '.',
                                                        ''
                                                    ),
                                                    '0'
                                                ),
                                                '.'
                                            )
                                            . ' B';

                                    }

                                    if ($value >= 1000000) {

                                        return 'Rp '
                                            . rtrim(
                                                rtrim(
                                                    number_format(
                                                        $value / 1000000,
                                                        1,
                                                        '.',
                                                        ''
                                                    ),
                                                    '0'
                                                ),
                                                '.'
                                            )
                                            . ' Jt';

                                    }

                                    if ($value >= 1000) {

                                        return 'Rp '
                                            . rtrim(
                                                rtrim(
                                                    number_format(
                                                        $value / 1000,
                                                        1,
                                                        '.',
                                                        ''
                                                    ),
                                                    '0'
                                                ),
                                                '.'
                                            )
                                            . ' K';

                                    }

                                    return 'Rp '
                                        . number_format(
                                            $value,
                                            0,
                                            ',',
                                            '.'
                                        );

                                };

                            @endphp


                            {{-- LEGEND --}}

                            <div class="mb-3 flex items-center justify-between">

                                <div class="flex items-center gap-2">

                                    <span
                                        class="h-2.5 w-2.5 rounded-full bg-blue-600"
                                    ></span>

                                    <span class="text-xs font-medium text-gray-600">
                                        Actual
                                    </span>

                                </div>

                                <div class="text-xs text-gray-400">
                                    IDR
                                </div>

                            </div>


                            {{-- SVG CHART --}}

                            <div class="w-full overflow-hidden">

                                <style>
                                    .purchase-value-trend-svg .purchase-trend-point {
                                        cursor: crosshair;
                                        outline: none;
                                    }

                                    /* Semua tooltip tersembunyi secara default */
                                    .purchase-value-trend-svg .purchase-trend-tooltip {
                                        opacity: 0 !important;
                                        visibility: hidden !important;
                                        pointer-events: none !important;
                                        transition: opacity 160ms ease, visibility 160ms ease;
                                    }

                                    /* Hanya tooltip titik yang sedang di-hover yang muncul */
                                    .purchase-value-trend-svg .purchase-trend-point:hover .purchase-trend-tooltip,
                                    .purchase-value-trend-svg .purchase-trend-point:focus .purchase-trend-tooltip {
                                        opacity: 1 !important;
                                        visibility: visible !important;
                                    }

                                    /* Highlight titik aktif */
                                    .purchase-value-trend-svg .purchase-trend-highlight {
                                        opacity: 0 !important;
                                        transition: opacity 160ms ease;
                                    }

                                    .purchase-value-trend-svg .purchase-trend-point:hover .purchase-trend-highlight,
                                    .purchase-value-trend-svg .purchase-trend-point:focus .purchase-trend-highlight {
                                        opacity: 1 !important;
                                    }

                                    /* Garis vertikal hanya untuk titik aktif */
                                    .purchase-value-trend-svg .purchase-trend-guide {
                                        opacity: 0 !important;
                                    }

                                    .purchase-value-trend-svg .purchase-trend-point:hover .purchase-trend-guide,
                                    .purchase-value-trend-svg .purchase-trend-point:focus .purchase-trend-guide {
                                        opacity: .65 !important;
                                    }
                                </style>

                                <svg
                                    viewBox="0 0 1000 340"
                                    class="purchase-value-trend-svg h-auto w-full"
                                    preserveAspectRatio="none"
                                    role="img"
                                    aria-label="Purchase Value Trend"
                                >

                                    <defs>
                                        <linearGradient id="purchaseTrendGradient" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.35"/>
                                            <stop offset="100%" stop-color="#3B82F6" stop-opacity="0.02"/>
                                        </linearGradient>
                                    </defs>                                

                                    {{-- GRID LINES --}}

                                    @for($grid = 0; $grid <= 4; $grid++)

                                        @php

                                            $gridRatio = $grid / 4;

                                            $gridY = $chartTop
                                                + (
                                                    $gridRatio
                                                    * $chartHeight
                                                );

                                            $gridValue = $chartMax
                                                * (
                                                    1 - $gridRatio
                                                );

                                        @endphp

                                        <line
                                            x1="{{ $chartLeft }}"
                                            y1="{{ $gridY }}"
                                            x2="{{ $chartRight }}"
                                            y2="{{ $gridY }}"
                                            stroke="currentColor"
                                            stroke-width="1"
                                            stroke-dasharray="5 5"
                                            class="text-gray-200"
                                        />

                                        <text
                                            x="{{ $chartLeft - 12 }}"
                                            y="{{ $gridY + 4 }}"
                                            text-anchor="end"
                                            class="fill-gray-400 text-[12px]"
                                        >
                                            {{ $formatChartValue($gridValue) }}
                                        </text>

                                    @endfor


                                    {{-- X AXIS --}}

                                    <line
                                        x1="{{ $chartLeft }}"
                                        y1="{{ $chartBottom }}"
                                        x2="{{ $chartRight }}"
                                        y2="{{ $chartBottom }}"
                                        stroke="currentColor"
                                        stroke-width="1"
                                        class="text-gray-200"
                                    />


                                    {{-- TREND LINE --}}

                                    <path
                                        d="{{ $linePath }}"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="4"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="text-blue-600"
                                    />


                                    {{-- AREA UNDER LINE --}}

                                    @php

                                        $areaPath = $linePath
                                            . ' L '
                                            . $chartRight
                                            . ' '
                                            . $chartBottom
                                            . ' L '
                                            . $chartLeft
                                            . ' '
                                            . $chartBottom
                                            . ' Z';

                                    @endphp

                                    <path
                                        d="{{ $areaPath }}"
                                        fill="url(#purchaseTrendGradient)"
                                    />

                                    {{-- INTERACTIVE SVG TOOLTIP --}}

                                    @foreach($points as $point)

                                        @php
                                            $tooltipWidth = 220;
                                            $tooltipHeight = 78;

                                            // Keep tooltip inside SVG boundaries.
                                            $tooltipX = min(
                                                max($point['x'] - ($tooltipWidth / 2), $chartLeft),
                                                $chartRight - $tooltipWidth
                                            );

                                            // Position tooltip above the selected point.
                                            $tooltipY = max(
                                                $chartTop + 5,
                                                $point['y'] - $tooltipHeight - 18
                                            );
                                        @endphp

                                        <g
                                            class="purchase-trend-point"
                                            tabindex="0"
                                            role="group"
                                            aria-label="{{ $point['label'] }} {{ now()->year }}: {{ $formatChartValue($point['value']) }}"
                                        >

                                            {{-- VERTICAL CROSSHAIR --}}
                                            <line
                                                class="purchase-trend-guide"
                                                x1="{{ $point['x'] }}"
                                                y1="{{ $chartTop }}"
                                                x2="{{ $point['x'] }}"
                                                y2="{{ $chartBottom }}"
                                                stroke="#2563EB"
                                                stroke-width="1.5"
                                                stroke-dasharray="5 5"
                                                opacity="0"
                                            />

                                            {{-- HIGHLIGHT HALO --}}
                                            <circle
                                                class="purchase-trend-highlight"
                                                cx="{{ $point['x'] }}"
                                                cy="{{ $point['y'] }}"
                                                r="13"
                                                fill="#DBEAFE"
                                                opacity="0"
                                            />

                                            {{-- POINT BORDER --}}
                                            <circle
                                                cx="{{ $point['x'] }}"
                                                cy="{{ $point['y'] }}"
                                                r="8"
                                                fill="white"
                                                stroke="#2563EB"
                                                stroke-width="3"
                                            />

                                            {{-- TOOLTIP CARD --}}
                                            <g class="purchase-trend-tooltip">

                                                <rect
                                                    x="{{ $tooltipX }}"
                                                    y="{{ $tooltipY }}"
                                                    width="{{ $tooltipWidth }}"
                                                    height="{{ $tooltipHeight }}"
                                                    rx="11"
                                                    fill="#FFFFFF"
                                                    stroke="#DCE5F2"
                                                    stroke-width="1.5"
                                                    style="filter: drop-shadow(0 5px 12px rgba(15,23,42,.16))"
                                                />

                                                {{-- MONTH AND YEAR --}}
                                                <text
                                                    x="{{ $tooltipX + 15 }}"
                                                    y="{{ $tooltipY + 21 }}"
                                                    fill="#111827"
                                                    font-size="14"
                                                    font-weight="700"
                                                >
                                                    {{ $point['label'] }} {{ now()->year }}
                                                </text>

                                                {{-- ACTUAL DOT --}}
                                                <circle
                                                    cx="{{ $tooltipX + 20 }}"
                                                    cy="{{ $tooltipY + 49 }}"
                                                    r="5"
                                                    fill="#2563EB"
                                                />

                                                <text
                                                    x="{{ $tooltipX + 33 }}"
                                                    y="{{ $tooltipY + 53 }}"
                                                    fill="#475569"
                                                    font-size="12"
                                                >
                                                    Actual
                                                </text>

                                                {{-- ACTUAL VALUE --}}
                                                <text
                                                    x="{{ $tooltipX + $tooltipWidth - 14 }}"
                                                    y="{{ $tooltipY + 53 }}"
                                                    text-anchor="end"
                                                    fill="#111827"
                                                    font-size="13"
                                                    font-weight="700"
                                                >
                                                    {{ $formatChartValue($point['value']) }}
                                                </text>

                                            </g>

                                            {{-- LARGE INVISIBLE MOUSE TARGET --}}
                                            <circle
                                                cx="{{ $point['x'] }}"
                                                cy="{{ $point['y'] }}"
                                                r="18"
                                                fill="transparent"
                                                stroke="transparent"
                                                stroke-width="1"
                                                pointer-events="all"
                                            />

                                        </g>

                                    @endforeach

                                    {{-- MONTH LABELS --}}
                                    @foreach($points as $point)

                                        <text
                                            x="{{ $point['x'] }}"
                                            y="{{ $chartBottom + 30 }}"
                                            text-anchor="middle"
                                            class="fill-gray-500 text-[12px] font-medium"
                                        >
                                            {{ $point['label'] }}
                                        </text>

                                    @endforeach

                                </svg>

                            </div>

                        </div>

                    </div>

                </div>

                {{-- ========================================================= --}}
                {{-- TOP 5 CATEGORIES --}}
                {{-- ENTERPRISE DONUT + CATEGORY TABLE --}}
                {{-- UI ONLY — EXISTING DATA PRESERVED --}}
                {{-- ========================================================= --}}

                <div class="min-w-0">

                    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

                        {{-- HEADER --}}

                        <div class="flex items-center justify-between border-b border-purple-400/30 bg-gradient-to-r from-purple-700 via-violet-600 to-fuchsia-600 px-6 py-5">

                            <div class="flex min-w-0 items-center gap-3">

                                <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">

                                    <x-filament::icon
                                        icon="heroicon-o-chart-pie"
                                        class="h-5 w-5 text-white"
                                    />

                                </div>

                                <div class="min-w-0">

                                    <h3 class="text-lg font-semibold text-white">
                                        Top 5 Categories

                                        <span class="font-normal text-purple-100">
                                            (by Purchase Value)
                                        </span>
                                    </h3>

                                    <p class="mt-0.5 text-xs text-purple-100">
                                        Approved Purchase Orders by category
                                    </p>

                                </div>

                            </div>


                            {{-- PERIOD --}}

                            <div class="flex flex-shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white shadow-sm">

                                <span>This Month</span>

                                <x-filament::icon
                                    icon="heroicon-m-chevron-down"
                                    class="h-4 w-4 text-purple-100"
                                />

                            </div>

                        </div>


                        {{-- CATEGORY DATA --}}

                        <div class="px-5 py-6 sm:px-6">

                            @php

                                $categoryData = collect($this->topPurchaseCategories);

                                $categoryTotal = (float) $categoryData->sum('purchase_value');

                                $categoryColors = [
                                    '#1685F8',
                                    '#8747EA',
                                    '#F59E0B',
                                    '#10B981',
                                    '#E91E8F',
                                ];

                                $donutRadius = 82;
                                $donutStroke = 30;

                                $donutCircumference = 2 * pi() * $donutRadius;

                                $categoryOffset = 0;

                            @endphp


                            @if($categoryData->isNotEmpty() && $categoryTotal > 0)

                                <div class="grid grid-cols-1 items-center gap-7 lg:grid-cols-[0.95fr_1.4fr]">

                                    {{-- ================================================= --}}
                                    {{-- LEFT: DONUT CHART --}}
                                    {{-- ================================================= --}}

                                    <div class="flex items-center justify-center">

                                        <div class="w-full max-w-[300px]">

                                            <svg
                                                viewBox="0 0 220 220"
                                                class="h-auto w-full overflow-visible"
                                                role="img"
                                                aria-label="Top 5 Categories by Purchase Value"
                                            >

                                                <defs>

                                                    <filter
                                                        id="categoryDonutShadow"
                                                        x="-20%"
                                                        y="-20%"
                                                        width="140%"
                                                        height="140%"
                                                    >
                                                        <feDropShadow
                                                            dx="0"
                                                            dy="3"
                                                            stdDeviation="3"
                                                            flood-color="#64748B"
                                                            flood-opacity="0.12"
                                                        />
                                                    </filter>

                                                </defs>


                                                {{-- DONUT BACKGROUND --}}

                                                <circle
                                                    cx="110"
                                                    cy="110"
                                                    r="{{ $donutRadius }}"
                                                    fill="none"
                                                    stroke="#F1F5F9"
                                                    stroke-width="{{ $donutStroke }}"
                                                />


                                                {{-- CATEGORY SEGMENTS --}}

                                                @foreach($categoryData as $index => $category)

                                                    @php

                                                        $value = (float) $category['purchase_value'];

                                                        $percentage = ($value / $categoryTotal) * 100;

                                                        $segmentLength = (
                                                            $percentage / 100
                                                        ) * $donutCircumference;

                                                        $segmentStart = $categoryOffset;

                                                        $dashOffset = -(
                                                            $segmentStart / 100
                                                        ) * $donutCircumference;

                                                        $color = $categoryColors[
                                                            $index % count($categoryColors)
                                                        ];

                                                        // Position percentage label at segment midpoint.

                                                        $middleAngle = deg2rad(
                                                            -90 + (
                                                                ($segmentStart + ($percentage / 2))
                                                                * 3.6
                                                            )
                                                        );

                                                        $labelRadius = $donutRadius;

                                                        $labelX = 110 + (
                                                            $labelRadius * cos($middleAngle)
                                                        );

                                                        $labelY = 110 + (
                                                            $labelRadius * sin($middleAngle)
                                                        );

                                                        $categoryOffset += $percentage;

                                                    @endphp


                                                    <circle
                                                        cx="110"
                                                        cy="110"
                                                        r="{{ $donutRadius }}"
                                                        fill="none"
                                                        stroke="{{ $color }}"
                                                        stroke-width="{{ $donutStroke }}"
                                                        stroke-dasharray="{{ $segmentLength }} {{ $donutCircumference }}"
                                                        stroke-dashoffset="{{ $dashOffset }}"
                                                        transform="rotate(-90 110 110)"
                                                        stroke-linecap="butt"
                                                        filter="url(#categoryDonutShadow)"
                                                    >

                                                        <title>
                                                            {{ $category['category'] }}:
                                                            {{ $formatChartValue($value) }}
                                                            ({{ number_format($percentage, 1) }}%)
                                                        </title>

                                                    </circle>


                                                    {{-- PERCENTAGE LABEL ON SEGMENT --}}

                                                    @if($percentage >= 5)

                                                        <text
                                                            x="{{ $labelX }}"
                                                            y="{{ $labelY }}"
                                                            text-anchor="middle"
                                                            dominant-baseline="middle"
                                                            fill="#FFFFFF"
                                                            font-size="10"
                                                            font-weight="700"
                                                            style="pointer-events:none; paint-order:stroke; stroke:rgba(0,0,0,.12); stroke-width:1px;"
                                                        >
                                                            {{ number_format($percentage, 1) }}%
                                                        </text>

                                                    @endif

                                                @endforeach


                                                {{-- WHITE CENTER --}}

                                                <circle
                                                    cx="110"
                                                    cy="110"
                                                    r="58"
                                                    fill="#FFFFFF"
                                                />


                                                {{-- CENTER TOTAL LABEL --}}

                                                <text
                                                    x="110"
                                                    y="99"
                                                    text-anchor="middle"
                                                    fill="#64748B"
                                                    font-size="11"
                                                    font-weight="500"
                                                >
                                                    Total
                                                </text>


                                                <text
                                                    x="110"
                                                    y="122"
                                                    text-anchor="middle"
                                                    fill="#111827"
                                                    font-size="17"
                                                    font-weight="800"
                                                >
                                                    {{ $formatChartValue($categoryTotal) }}
                                                </text>

                                            </svg>

                                        </div>

                                    </div>


                                    {{-- ================================================= --}}
                                    {{-- RIGHT: CATEGORY TABLE --}}
                                    {{-- ================================================= --}}

                                    <div class="min-w-0">

                                        <div class="overflow-hidden rounded-xl border border-gray-100">

                                            {{-- TABLE HEADER --}}

                                            <div class="grid grid-cols-[minmax(0,1fr)_105px_65px] items-center gap-3 bg-slate-100 px-3 py-3 sm:px-4">

                                                <div class="text-xs font-bold text-slate-700">
                                                    Category
                                                </div>

                                                <div class="text-right text-xs font-bold text-slate-700">
                                                    Value (IDR)
                                                </div>

                                                <div class="text-right text-xs font-bold text-slate-700">
                                                    % Share
                                                </div>

                                            </div>


                                            {{-- TABLE BODY --}}

                                            <div class="divide-y divide-gray-100">

                                                @foreach($categoryData as $index => $category)

                                                    @php

                                                        $value = (float) $category['purchase_value'];

                                                        $percentage = $categoryTotal > 0
                                                            ? ($value / $categoryTotal) * 100
                                                            : 0;

                                                        $color = $categoryColors[
                                                            $index % count($categoryColors)
                                                        ];

                                                    @endphp


                                                    <div class="grid grid-cols-[minmax(0,1fr)_105px_65px] items-center gap-3 px-3 py-4 transition-colors hover:bg-purple-50/50 sm:px-4">

                                                        {{-- CATEGORY NAME --}}

                                                        <div class="flex min-w-0 items-center gap-2.5">

                                                            <span
                                                                class="h-3 w-3 flex-shrink-0 rounded-full"
                                                                style="background-color: {{ $color }}"
                                                            ></span>

                                                            <span
                                                                class="truncate text-xs font-medium text-gray-800 sm:text-sm"
                                                                title="{{ $category['category'] }}"
                                                            >
                                                                {{ $category['category'] }}
                                                            </span>

                                                        </div>


                                                        {{-- PURCHASE VALUE --}}

                                                        <div class="whitespace-nowrap text-right text-xs font-bold text-gray-900 sm:text-sm">

                                                            {{ $formatChartValue($value) }}

                                                        </div>


                                                        {{-- PERCENTAGE --}}

                                                        <div
                                                            class="text-right text-xs font-bold sm:text-sm"
                                                            style="color: {{ $color }}"
                                                        >

                                                            {{ number_format($percentage, 1) }}%

                                                        </div>

                                                    </div>

                                                @endforeach

                                            </div>


                                            {{-- TABLE FOOTER --}}

                                            <div class="grid grid-cols-[minmax(0,1fr)_105px_65px] items-center gap-3 border-t border-gray-200 bg-slate-50 px-3 py-4 sm:px-4">

                                                <div class="text-xs font-bold text-gray-900 sm:text-sm">
                                                    Total
                                                </div>

                                                <div class="whitespace-nowrap text-right text-xs font-extrabold text-gray-900 sm:text-sm">

                                                    {{ $formatChartValue($categoryTotal) }}

                                                </div>

                                                <div class="text-right text-xs font-bold text-gray-500 sm:text-sm">
                                                    100%
                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>


                            @else

                                {{-- EMPTY STATE --}}

                                <div class="flex min-h-[280px] items-center justify-center">

                                    <div class="text-center">

                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-purple-50">

                                            <x-filament::icon
                                                icon="heroicon-o-chart-pie"
                                                class="h-6 w-6 text-purple-500"
                                            />

                                        </div>

                                        <div class="mt-3 text-sm font-semibold text-gray-600">
                                            No category purchase data
                                        </div>

                                        <div class="mt-1 text-xs text-gray-400">
                                            No approved purchase orders found for the selected filters.
                                        </div>

                                    </div>

                                </div>

                            @endif

                        </div>

                    </div>

                </div>


                {{-- ===================================================== --}}
                {{-- TOP 5 SUPPLIERS --}}
                {{-- ENTERPRISE RANKING + HORIZONTAL BAR --}}
                {{-- UI ONLY — EXISTING DATA PRESERVED --}}
                {{-- ===================================================== --}}

                <div class="min-w-0">

                    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

                        {{-- HEADER --}}

                        <div class="flex items-center justify-between border-b border-teal-400/30 bg-gradient-to-r from-teal-700 via-teal-600 to-emerald-500 px-6 py-5">

                            <div class="flex min-w-0 items-center gap-3">

                                <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">

                                    <x-filament::icon
                                        icon="heroicon-o-truck"
                                        class="h-6 w-6 text-white"
                                    />

                                </div>

                                <div class="min-w-0">

                                    <h3 class="text-lg font-semibold text-white">
                                        Top 5 Suppliers

                                        <span class="font-normal text-teal-100">
                                            (by Purchase Value)
                                        </span>
                                    </h3>

                                    <p class="mt-0.5 text-xs text-teal-100">
                                        Approved Purchase Orders
                                    </p>

                                </div>

                            </div>


                            {{-- PERIOD --}}

                            <div class="flex flex-shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white shadow-sm">

                                <span>
                                    This Period
                                </span>

                                <x-filament::icon
                                    icon="heroicon-m-chevron-down"
                                    class="h-4 w-4 text-teal-100"
                                />

                            </div>

                        </div>


                        {{-- SUPPLIER DATA --}}

                        <div class="px-5 pb-6 pt-5 sm:px-6">

                            @php

                                $topSuppliers = collect($this->topPurchaseSuppliers);

                                // Total is calculated from the displayed Top 5 suppliers.
                                // This does not modify the original database query.

                                $supplierTotal = (float) $topSuppliers->sum('purchase_value');

                                $maxSupplierValue = (float) (
                                    $topSuppliers->max('purchase_value') ?? 0
                                );

                                $supplierBarColors = [
                                    [
                                        'from' => '#1685F8',
                                        'to' => '#0875E8',
                                        'rank' => 'border-blue-200 bg-blue-100 text-blue-700',
                                    ],
                                    [
                                        'from' => '#A855F7',
                                        'to' => '#7C3AED',
                                        'rank' => 'border-purple-200 bg-purple-100 text-purple-700',
                                    ],
                                    [
                                        'from' => '#FBBF24',
                                        'to' => '#F59E0B',
                                        'rank' => 'border-amber-200 bg-amber-100 text-amber-700',
                                    ],
                                    [
                                        'from' => '#34D399',
                                        'to' => '#059669',
                                        'rank' => 'border-emerald-200 bg-emerald-100 text-emerald-700',
                                    ],
                                    [
                                        'from' => '#F472B6',
                                        'to' => '#DB2777',
                                        'rank' => 'border-pink-200 bg-pink-100 text-pink-700',
                                    ],
                                ];

                            @endphp


                            @if($topSuppliers->isNotEmpty())

                                {{-- TABLE HEADER --}}

                                <div class="mb-2 hidden grid-cols-[38px_minmax(160px,1.15fr)_minmax(120px,1fr)_125px_75px] items-center gap-3 rounded-t-xl bg-slate-100 px-3 py-3 sm:grid">

                                    <div class="text-center text-xs font-bold text-slate-700">
                                        #
                                    </div>

                                    <div class="text-xs font-bold text-slate-700">
                                        Supplier
                                    </div>

                                    <div class="text-xs font-bold text-slate-700">
                                        Purchase Value
                                    </div>

                                    <div class="text-right text-xs font-bold text-slate-700">
                                        Value (IDR)
                                    </div>

                                    <div class="text-right text-xs font-bold text-slate-700">
                                        % Share
                                    </div>

                                </div>


                                {{-- SUPPLIER RANKING ROWS --}}

                                <div class="space-y-1">

                                    @foreach($topSuppliers as $index => $supplier)

                                        @php

                                            $supplierValue = (float) $supplier['purchase_value'];

                                            $supplierShare = $supplierTotal > 0
                                                ? ($supplierValue / $supplierTotal) * 100
                                                : 0;

                                            $supplierBarWidth = $maxSupplierValue > 0
                                                ? min(
                                                    max(($supplierValue / $maxSupplierValue) * 100, 0),
                                                    100
                                                )
                                                : 0;

                                            $rankStyle = $supplierBarColors[
                                                $index % count($supplierBarColors)
                                            ];

                                            $supplierBarColor = $rankStyle['from'];
                                            $supplierBarEnd = $rankStyle['to'];

                                        @endphp


                                        <div class="group rounded-xl border-b border-gray-100 px-2 py-3 transition-colors duration-200 hover:bg-teal-50/50 sm:grid sm:grid-cols-[38px_minmax(160px,1.15fr)_minmax(120px,1fr)_125px_75px] sm:items-center sm:gap-3 sm:border-b-0 sm:px-3">

                                            {{-- RANK --}}

                                            <div class="mb-2 flex items-center gap-2 sm:mb-0 sm:justify-center">

                                                <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full border text-sm font-extrabold shadow-sm {{ $rankStyle['rank'] }}">

                                                    {{ $index + 1 }}

                                                </div>

                                                <div class="min-w-0 sm:hidden">

                                                    <div
                                                        class="truncate text-sm font-bold text-gray-900"
                                                        title="{{ $supplier['supplier_name'] }}"
                                                    >
                                                        {{ $supplier['supplier_name'] }}
                                                    </div>

                                                </div>

                                            </div>


                                            {{-- SUPPLIER NAME --}}

                                            <div class="hidden min-w-0 sm:block">

                                                <div
                                                    class="truncate text-sm font-semibold text-gray-900"
                                                    title="{{ $supplier['supplier_name'] }}"
                                                >
                                                    {{ $supplier['supplier_name'] }}
                                                </div>

                                            </div>


                                            {{-- HORIZONTAL BAR --}}

                                            <div class="mb-2 sm:mb-0">

                                                <div class="h-4 overflow-hidden rounded-full bg-slate-200 shadow-inner">

                                                    <div
                                                        class="h-full rounded-full transition-all duration-700 ease-out group-hover:brightness-110"
                                                        style="width: {{ $supplierBarWidth }}%; background: linear-gradient(90deg, {{ $supplierBarColor }}, {{ $supplierBarEnd }});"
                                                        title="Purchase Value: Rp {{ number_format($supplierValue, 0, ',', '.') }}"
                                                    ></div>

                                                </div>

                                            </div>


                                            {{-- PURCHASE VALUE --}}

                                            <div class="flex items-center justify-between gap-2 sm:block sm:text-right">

                                                <span class="text-[11px] font-medium text-gray-400 sm:hidden">
                                                    Purchase Value
                                                </span>

                                                <span class="whitespace-nowrap text-xs font-extrabold text-gray-900 sm:text-sm">

                                                    Rp {{ number_format(
                                                        $supplierValue,
                                                        0,
                                                        ',',
                                                        '.'
                                                    ) }}

                                                </span>

                                            </div>


                                            {{-- SHARE --}}

                                            <div class="mt-1 flex items-center justify-between sm:mt-0 sm:block sm:text-right">

                                                <span class="text-[11px] font-medium text-gray-400 sm:hidden">
                                                    Share
                                                </span>

                                                <span class="text-xs font-bold text-gray-900 sm:text-sm">

                                                    {{ number_format($supplierShare, 1) }}%

                                                </span>

                                            </div>

                                        </div>

                                    @endforeach

                                </div>


                                {{-- TOTAL --}}

                                <div class="mt-3 flex items-center justify-between rounded-xl border border-teal-100 bg-teal-50/70 px-4 py-3">

                                    <div>

                                        <div class="text-xs font-bold text-gray-800">
                                            Total Top 5 Suppliers
                                        </div>

                                        <div class="mt-0.5 text-[10px] text-gray-500">
                                            Combined Purchase Value
                                        </div>

                                    </div>

                                    <div class="text-right">

                                        <div class="text-sm font-extrabold text-teal-800">

                                            Rp {{ number_format(
                                                $supplierTotal,
                                                0,
                                                ',',
                                                '.'
                                            ) }}

                                        </div>

                                        <div class="text-[10px] font-semibold text-teal-700">
                                            100% Share
                                        </div>

                                    </div>

                                </div>


                            @else

                                {{-- EMPTY STATE --}}

                                <div class="flex min-h-[280px] items-center justify-center">

                                    <div class="text-center">

                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-teal-50">

                                            <x-filament::icon
                                                icon="heroicon-o-truck"
                                                class="h-6 w-6 text-teal-500"
                                            />

                                        </div>

                                        <div class="mt-3 text-sm font-semibold text-gray-600">
                                            No supplier data
                                        </div>

                                        <div class="mt-1 text-xs text-gray-400">
                                            No approved purchase orders found.
                                        </div>

                                    </div>

                                </div>

                            @endif

                        </div>

                    </div>

                </div>


                {{-- ===================================================== --}}
                {{-- SPEND BY DEPARTMENT --}}
                {{-- ENTERPRISE COMBINED BAR + LINE CHART --}}
                {{-- UI ONLY — EXISTING DATA PRESERVED --}}
                {{-- ===================================================== --}}

                <div class="min-w-0">

                    <div class="h-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

                        {{-- HEADER --}}

                        <div class="flex items-center justify-between border-b border-amber-400/30 bg-gradient-to-r from-amber-600 via-orange-500 to-orange-600 px-6 py-5">

                            <div class="flex min-w-0 items-center gap-3">

                                <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">

                                    <x-filament::icon
                                        icon="heroicon-o-squares-2x2"
                                        class="h-6 w-6 text-white"
                                    />

                                </div>

                                <div class="min-w-0">

                                    <h3 class="text-lg font-semibold text-white">
                                        Spend by Department

                                        <span class="font-normal text-orange-100">
                                            (MTD)
                                        </span>
                                    </h3>

                                    <p class="mt-0.5 text-xs text-orange-100">
                                        Approved Purchase Value
                                    </p>

                                </div>

                            </div>


                            {{-- PERIOD --}}

                            <div class="flex flex-shrink-0 items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white shadow-sm">

                                <span>
                                    This Month
                                </span>

                                <x-filament::icon
                                    icon="heroicon-m-chevron-down"
                                    class="h-4 w-4 text-orange-100"
                                />

                            </div>

                        </div>


                        {{-- DEPARTMENT SPEND DATA --}}

                        <div class="px-4 pb-5 pt-4 sm:px-6">

                            @php

                                $departmentSpend = collect(
                                    $this->spendByDepartment
                                )->values();

                                $departmentCount = $departmentSpend->count();

                                $departmentMax = (float) (
                                    $departmentSpend->max('purchase_value') ?? 0
                                );

                                $departmentMax = max($departmentMax, 1);

                                $departmentMax = ceil($departmentMax / 5) * 5;

                                $maxPercentage = (float) (
                                    $departmentSpend->max('percentage') ?? 0
                                );

                                $percentageAxisMax = max(
                                    10,
                                    ceil($maxPercentage / 10) * 10
                                );

                                $chartLeft = 105;
                                $chartRight = 895;
                                $chartTop = 65;
                                $chartBottom = 385;

                                $chartWidth = $chartRight - $chartLeft;
                                $chartHeight = $chartBottom - $chartTop;

                                $slotWidth = $departmentCount > 0
                                    ? $chartWidth / $departmentCount
                                    : 0;

                                $barWidth = min(
                                    105,
                                    $slotWidth * 0.56
                                );

                                $departmentColors = [
                                    [
                                        'from' => '#1685F8',
                                        'to' => '#0875E8',
                                    ],
                                    [
                                        'from' => '#A855F7',
                                        'to' => '#7C3AED',
                                    ],
                                    [
                                        'from' => '#06B6D4',
                                        'to' => '#0891B2',
                                    ],
                                    [
                                        'from' => '#10B981',
                                        'to' => '#059669',
                                    ],
                                    [
                                        'from' => '#EC4899',
                                        'to' => '#DB2777',
                                    ],
                                    [
                                        'from' => '#F59E0B',
                                        'to' => '#D97706',
                                    ],
                                ];

                                // Decorative department symbols.
                                // These do not affect department data.

                                $departmentIcons = [
                                    '💻',
                                    '⚙',
                                    '🔧',
                                    '🚚',
                                    '👥',
                                    '🏢',
                                ];

                                $departmentPoints = [];

                                foreach ($departmentSpend as $index => $department) {

                                    $value = (float) $department['purchase_value'];

                                    $percentage = (float) $department['percentage'];

                                    $centerX = $chartLeft
                                        + ($slotWidth * $index)
                                        + ($slotWidth / 2);

                                    $barHeight = (
                                        $value / $departmentMax
                                    ) * $chartHeight;

                                    $barY = $chartBottom - $barHeight;

                                    $percentageY = $chartBottom - (
                                        ($percentage / $percentageAxisMax)
                                        * $chartHeight
                                    );

                                    $departmentPoints[] = [
                                        'index' => $index,
                                        'name' => $department['department_name'],
                                        'value' => $value,
                                        'percentage' => $percentage,
                                        'x' => $centerX,
                                        'bar_y' => $barY,
                                        'bar_height' => $barHeight,
                                        'percentage_y' => $percentageY,
                                        'color' => $departmentColors[
                                            $index % count($departmentColors)
                                        ],
                                        'icon' => $departmentIcons[
                                            $index % count($departmentIcons)
                                        ],
                                    ];

                                }

                                $departmentLinePath = collect($departmentPoints)
                                    ->map(function ($point, $index) {

                                        return (
                                            $index === 0 ? 'M ' : ' L '
                                        )
                                        . $point['x']
                                        . ' '
                                        . $point['percentage_y'];

                                    })
                                    ->implode('');

                                $departmentAreaPath = $departmentLinePath;

                                if (count($departmentPoints) > 0) {

                                    $departmentAreaPath .=
                                        ' L '
                                        . $departmentPoints[count($departmentPoints) - 1]['x']
                                        . ' '
                                        . $chartBottom;

                                    $departmentAreaPath .=
                                        ' L '
                                        . $departmentPoints[0]['x']
                                        . ' '
                                        . $chartBottom
                                        . ' Z';

                                }

                            @endphp


                            @if($departmentCount > 0)

                                {{-- CHART LEGEND --}}

                                <div class="mb-3 flex flex-wrap items-center justify-center gap-x-8 gap-y-2">

                                    <div class="flex items-center gap-2">

                                        <span class="h-3 w-3 rounded-sm bg-blue-500"></span>

                                        <span class="text-xs font-medium text-gray-700">
                                            Purchase Value (IDR)
                                        </span>

                                    </div>

                                    <div class="flex items-center gap-2">

                                        <span class="relative flex h-3 w-6 items-center">

                                            <span class="absolute h-0.5 w-6 bg-amber-400"></span>

                                            <span class="absolute left-2 h-3 w-3 rounded-full border-2 border-amber-500 bg-white"></span>

                                        </span>

                                        <span class="text-xs font-medium text-gray-700">
                                            % Share
                                        </span>

                                    </div>

                                </div>


                                {{-- COMBINED CHART --}}

                                <div class="w-full overflow-x-auto">

                                    <svg
                                        viewBox="0 0 1000 500"
                                        class="h-auto w-full min-w-[620px]"
                                        role="img"
                                        aria-label="Spend by Department combined purchase value and percentage chart"
                                    >

                                        <defs>

                                            {{-- BAR GRADIENTS --}}

                                            @foreach($departmentColors as $index => $color)

                                                <linearGradient
                                                    id="departmentBarGradient{{ $index }}"
                                                    x1="0"
                                                    y1="0"
                                                    x2="0"
                                                    y2="1"
                                                >

                                                    <stop
                                                        offset="0%"
                                                        stop-color="{{ $color['from'] }}"
                                                    />

                                                    <stop
                                                        offset="100%"
                                                        stop-color="{{ $color['to'] }}"
                                                    />

                                                </linearGradient>

                                            @endforeach


                                            {{-- AREA GRADIENT --}}

                                            <linearGradient
                                                id="departmentLineGradient"
                                                x1="0"
                                                y1="0"
                                                x2="0"
                                                y2="1"
                                            >

                                                <stop
                                                    offset="0%"
                                                    stop-color="#FBBF24"
                                                    stop-opacity="0.16"
                                                />

                                                <stop
                                                    offset="100%"
                                                    stop-color="#FBBF24"
                                                    stop-opacity="0"
                                                />

                                            </linearGradient>

                                        </defs>


                                        {{-- GRID LINES + LEFT AXIS --}}

                                        @for($i = 0; $i <= 5; $i++)

                                            @php

                                                $gridY = $chartBottom - (
                                                    ($i / 5) * $chartHeight
                                                );

                                                $gridValue = (
                                                    $departmentMax / 5
                                                ) * $i;

                                            @endphp


                                            <line
                                                x1="{{ $chartLeft }}"
                                                y1="{{ $gridY }}"
                                                x2="{{ $chartRight }}"
                                                y2="{{ $gridY }}"
                                                stroke="#E5E7EB"
                                                stroke-width="1"
                                                stroke-dasharray="4 4"
                                            />


                                            <text
                                                x="{{ $chartLeft - 12 }}"
                                                y="{{ $gridY + 4 }}"
                                                text-anchor="end"
                                                fill="#64748B"
                                                font-size="13"
                                                font-weight="500"
                                            >
                                                {{ $formatChartValue($gridValue) }}
                                            </text>


                                            {{-- RIGHT PERCENTAGE AXIS --}}

                                            <text
                                                x="{{ $chartRight + 14 }}"
                                                y="{{ $gridY + 4 }}"
                                                text-anchor="start"
                                                fill="#64748B"
                                                font-size="13"
                                                font-weight="500"
                                            >
                                                {{ number_format(
                                                    ($percentageAxisMax / 5) * $i,
                                                    0
                                                ) }}%
                                            </text>

                                        @endfor


                                        {{-- AXIS LINES --}}

                                        <line
                                            x1="{{ $chartLeft }}"
                                            y1="{{ $chartTop }}"
                                            x2="{{ $chartLeft }}"
                                            y2="{{ $chartBottom }}"
                                            stroke="#94A3B8"
                                            stroke-width="1.5"
                                        />

                                        <line
                                            x1="{{ $chartRight }}"
                                            y1="{{ $chartTop }}"
                                            x2="{{ $chartRight }}"
                                            y2="{{ $chartBottom }}"
                                            stroke="#94A3B8"
                                            stroke-width="1.5"
                                        />

                                        <line
                                            x1="{{ $chartLeft }}"
                                            y1="{{ $chartBottom }}"
                                            x2="{{ $chartRight }}"
                                            y2="{{ $chartBottom }}"
                                            stroke="#94A3B8"
                                            stroke-width="1.5"
                                        />


                                        {{-- AREA UNDER PERCENTAGE LINE --}}

                                        <path
                                            d="{{ $departmentAreaPath }}"
                                            fill="url(#departmentLineGradient)"
                                        />


                                        {{-- VERTICAL PURCHASE VALUE BARS --}}

                                        @foreach($departmentPoints as $point)

                                            @php

                                                $gradientIndex = (
                                                    $point['index']
                                                    % count($departmentColors)
                                                );

                                                $labelValueY = max(
                                                    $chartTop + 12,
                                                    $point['bar_y'] - 12
                                                );

                                            @endphp


                                            <g>

                                                <rect
                                                    x="{{ $point['x'] - ($barWidth / 2) }}"
                                                    y="{{ $point['bar_y'] }}"
                                                    width="{{ $barWidth }}"
                                                    height="{{ max($point['bar_height'], 0) }}"
                                                    rx="9"
                                                    fill="url(#departmentBarGradient{{ $gradientIndex }})"
                                                    stroke="{{ $point['color']['to'] }}"
                                                    stroke-opacity="0.15"
                                                    stroke-width="1"
                                                >

                                                    <title>
                                                        {{ $point['name'] }}:
                                                        {{ $formatChartValue($point['value']) }}
                                                    </title>

                                                </rect>


                                                {{-- PURCHASE VALUE LABEL --}}

                                                <text
                                                    x="{{ $point['x'] }}"
                                                    y="435"
                                                    text-anchor="middle"
                                                    fill="#0F172A"
                                                    font-size="13"
                                                    font-weight="700"
                                                >
                                                    {{ $formatChartValue($point['value']) }}
                                                </text>

                                            </g>

                                        @endforeach


                                        {{-- PERCENTAGE LINE --}}

                                        <path
                                            d="{{ $departmentLinePath }}"
                                            fill="none"
                                            stroke="#F5A900"
                                            stroke-width="4"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />


                                        {{-- PERCENTAGE POINTS + LABELS --}}

                                        @foreach($departmentPoints as $point)

                                            @php

                                                $percentageLabelY = $point['percentage'] >= 90
                                                    ? $point['percentage_y'] + 38
                                                    : max(
                                                        $chartTop + 28,
                                                        $point['percentage_y'] - 25
                                                    );

                                            @endphp


                                            <g>

                                                {{-- LINE POINT --}}

                                                <circle
                                                    cx="{{ $point['x'] }}"
                                                    cy="{{ $point['percentage_y'] }}"
                                                    r="5"
                                                    fill="#FFFFFF"
                                                    stroke="#F5A900"
                                                    stroke-width="3"
                                                >

                                                    <title>
                                                        {{ $point['name'] }}:
                                                        {{ number_format(
                                                            $point['percentage'],
                                                            1
                                                        ) }}% Share
                                                    </title>

                                                </circle>


                                                {{-- PERCENTAGE BADGE --}}

                                                <rect
                                                    x="{{ $point['x'] - 34 }}"
                                                    y="{{ $percentageLabelY - 14 }}"
                                                    width="68"
                                                    height="27"
                                                    rx="13.5"
                                                    fill="#FEF3C7"
                                                    stroke="#FDE68A"
                                                    stroke-width="1"
                                                />

                                                <text
                                                    x="{{ $point['x'] }}"
                                                    y="{{ $percentageLabelY + 4 }}"
                                                    text-anchor="middle"
                                                    fill="#92400E"
                                                    font-size="12"
                                                    font-weight="800"
                                                >
                                                    {{ number_format(
                                                        $point['percentage'],
                                                        1
                                                    ) }}%
                                                </text>

                                            </g>

                                        @endforeach


                                        {{-- DEPARTMENT ICONS --}}

                                        @foreach($departmentPoints as $point)

                                            <text
                                                x="{{ $point['x'] }}"
                                                y="{{ $chartBottom - 17 }}"
                                                text-anchor="middle"
                                                font-size="23"
                                            >
                                                {{ $point['icon'] }}
                                            </text>

                                        @endforeach


                                        {{-- DEPARTMENT LABELS --}}

                                        @foreach($departmentPoints as $point)

                                            @php

                                                $departmentWords = preg_split(
                                                    '/\s+/',
                                                    trim($point['name'])
                                                );

                                                $departmentLines = array_chunk(
                                                    $departmentWords,
                                                    2
                                                );

                                            @endphp


                                            <text
                                                x="{{ $point['x'] }}"
                                                y="315"
                                                text-anchor="middle"
                                                fill="#334155"
                                                font-size="12"
                                                font-weight="600"
                                            >

                                                @foreach($departmentLines as $lineIndex => $words)

                                                    <tspan
                                                        x="{{ $point['x'] }}"
                                                        dy="{{ $lineIndex === 0 ? 0 : 14 }}"
                                                    >
                                                        {{ implode(' ', $words) }}
                                                    </tspan>

                                                @endforeach

                                            </text>

                                        @endforeach

                                    </svg>

                                </div>


                            @else

                                {{-- EMPTY STATE --}}

                                <div class="flex min-h-[240px] items-center justify-center">

                                    <div class="text-center">

                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-orange-50">

                                            <x-filament::icon
                                                icon="heroicon-o-chart-bar"
                                                class="h-6 w-6 text-orange-500"
                                            />

                                        </div>

                                        <div class="mt-3 text-sm font-semibold text-gray-600">
                                            No department data
                                        </div>

                                        <div class="mt-1 text-xs text-gray-400">
                                            No approved purchase orders found.
                                        </div>

                                    </div>

                                </div>

                            @endif

                        </div>

                    </div>

                </div>


            </div>
            {{-- END ROW 2 --}}

        </div>
        {{-- END PURCHASING ANALYTICS --}}

        {{-- ============================================================= --}}
        {{-- PURCHASING APPROVAL CENTER --}}
        {{-- ============================================================= --}}
        {{-- 
            Approval detail intentionally lives at the bottom of the
            Purchasing Dashboard.

            Logic remains inside the existing approval widgets.
            No approval query / workflow logic is changed here.
        --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

            {{-- ========================================================= --}}
            {{-- MY PENDING APPROVALS --}}
            {{-- ========================================================= --}}
            <div class="min-w-0">

                @livewire(
                    \App\Filament\Widgets\Approval\MyPendingApprovalsWidget::class
                )

            </div>


            {{-- ========================================================= --}}
            {{-- RECENT APPROVAL ACTIVITY --}}
            {{-- ========================================================= --}}
            <div class="min-w-0">

                @livewire(
                    \App\Filament\Widgets\Approval\RecentApprovalActivityWidget::class
                )

            </div>

        </div>
        {{-- END PURCHASING APPROVAL CENTER --}}
        


    </div>    

</x-filament-panels::page>