<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <title>NEXUS 2.0 | Purchase Tracking Monitor</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #172033;
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        button,
        input,
        select,
        textarea,
        table {
            font-family: 'Poppins', sans-serif;
        }

        .monitor {
            min-height: 100vh;
            padding: 22px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            min-height: 145px;
            padding: 24px 30px;
            border-radius: 15px;
            color: white;
            background:
                linear-gradient(90deg, rgba(5, 15, 39, .97), rgba(20, 49, 88, .88)),
                url('/images/nexus/purchase-order-oilgas-banner.png') center/cover;
            box-shadow: 0 8px 25px rgba(15, 23, 42, .16);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .header-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 66px;
            min-width: 66px;
            height: 66px;
            color: white;
        }

        .header-divider {
            width: 3px;
            height: 76px;
            background: rgba(255, 255, 255, .9);
        }

        .eyebrow {
            color: #67e8f9;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 4px;
        }

        .header h1 {
            margin: 5px 0;
            font-size: clamp(26px, 3vw, 42px);
            font-weight: 900;
            line-height: 1.1;
        }

        .subtitle {
            color: #cbd5e1;
            font-size: 15px;
        }

        .monitor-date {
            min-width: 245px;
            text-align: right;
        }

        .monitor-date small {
            display: block;
            color: #cbd5e1;
            font-size: 15px;
            font-weight: 700;
        }

        .monitor-date strong {
            display: block;
            margin-top: 5px;
            font-size: clamp(22px, 2vw, 30px);
            font-weight: 800;
        }

        .monitor-date .clock {
            display: block;
            margin-top: 2px;
            color: white;
            font-size: clamp(36px, 3.5vw, 52px);
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: 1px;
            font-variant-numeric: tabular-nums;
        }

        .live {
            margin-top: 5px;
            color: #67e8f9;
            font-size: 11px;
            font-weight: bold;
        }

        @media (max-width: 800px) {
            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .header-left {
                gap: 12px;
            }

            .header-icon {
                width: 45px;
                min-width: 45px;
            }

            .header-divider {
                height: 60px;
            }

            .monitor-date {
                text-align: left;
            }
        }


        .live {
            margin-top: 6px;
            color: #67e8f9;
            font-size: 12px;
            font-weight: bold;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 14px 0;
        }

        .toolbar-info {
            color: #64748b;
            font-size: 12px;
        }

        .toolbar-actions {
            display: flex;
            gap: 8px;
        }

        .toolbar button,
        .toolbar a {
            border: 0;
            border-radius: 7px;
            padding: 10px 15px;
            color: white;
            background: #172d58;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar button:hover,
        .toolbar a:hover {
            background: #2563eb;
        }


        /* =========================================================
           PREMIUM INDUSTRIAL KPI - MONITOR DISPLAY
        ========================================================= */

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 16px;
        }

        .kpi {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            min-height: 124px;
            padding: 18px 20px;
            border: 1px solid rgba(255,255,255,.20);
            border-radius: 15px;
            color: #fff;
            box-shadow: 0 5px 12px rgba(15,23,42,.16);
            transition: transform .3s ease, box-shadow .3s ease;
        }

        .kpi:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(15,23,42,.22);
        }

        .kpi-content {
            position: relative;
            z-index: 2;
        }

        .kpi-label {
            color: rgba(255,255,255,.95);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        .kpi-value {
            margin-top: 9px;
            color: #fff;
            font-size: 34px;
            font-weight: 900;
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }

        .kpi-description {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 13px;
            color: rgba(255,255,255,.88);
            font-size: 11px;
            font-weight: 700;
        }

        .kpi-description .dot {
            width: 8px;
            height: 8px;
            flex-shrink: 0;
            border-radius: 50%;
            background: rgba(255,255,255,.8);
        }

        .kpi-icon {
            position: absolute;
            z-index: 1;
            top: -8px;
            right: -5px;
            width: 115px;
            height: 115px;
            color: white;
            opacity: .15;
            transition: transform .3s ease, opacity .3s ease;
            pointer-events: none;
        }

        .kpi:hover .kpi-icon {
            transform: scale(1.1);
            opacity: .23;
        }

        .kpi-accent {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 5px;
        }

        /* Outstanding - Navy / Blue */
        .kpi-outstanding {
            background: linear-gradient(125deg, #142d55 0%, #1e40af 65%, #172554 100%);
            border-color: rgba(147,197,253,.4);
        }

        .kpi-outstanding .kpi-accent {
            background: #60a5fa;
        }

        /* Overdue - Red */
        .kpi-overdue {
            background: linear-gradient(125deg, #b91c1c 0%, #dc111f 55%, #7f111b 100%);
            border-color: rgba(252,165,165,.4);
        }

        .kpi-overdue .kpi-accent {
            background: #fca5a5;
        }

        /* Partial - Amber / Orange */
        .kpi-partial {
            background: linear-gradient(125deg, #d97706 0%, #ea580c 60%, #92400e 100%);
            border-color: rgba(253,186,116,.45);
        }

        .kpi-partial .kpi-accent {
            background: #fcd34d;
        }

        /* On Track - Green */
        .kpi-on-track {
            background: linear-gradient(125deg, #059669 0%, #047857 60%, #064e3b 100%);
            border-color: rgba(110,231,183,.4);
        }

        .kpi-on-track .kpi-accent {
            background: #6ee7b7;
        }

        @media (max-width: 800px) {
            .kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 480px) {
            .kpis {
                grid-template-columns: 1fr;
            }
        }


        .table-card {
            overflow: hidden;
            border: 1px solid #dbe2ea;
            border-radius: 12px;
            background: white;
            box-shadow: 0 5px 18px rgba(15, 23, 42, .08);
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 17px 20px;
            color: white;
            background: #101a32;
        }

        .table-heading h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 900;
        }

        .table-heading p {
            margin: 5px 0 0;
            color: #cbd5e1;
            font-size: 11px;
        }

        #pageIndicator {
            color: #67e8f9;
            font-size: 13px;
            font-weight: bold;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
            text-align: left;
        }

        thead {
            color: white;
            background: #1e293b;
        }

        th {
            padding: 14px 12px;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: .7px;
            white-space: nowrap;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr.overdue {
            background: #fff1f2;
        }

        tbody tr.partial {
            background: #fffbeb;
        }

        tbody tr.on-track {
            background: white;
        }

        .source {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            color: white;
            background: #1e293b;
            font-size: 10px;
            font-weight: 900;
        }

        .document {
            font-weight: 900;
            white-space: nowrap;
        }

        .supplier {
            color: #475569;
            font-weight: 600;
        }

        .item-name {
            font-weight: 800;
        }

        .item-code {
            margin-top: 4px;
            color: #64748b;
            font-size: 10px;
        }

        .number {
            text-align: right;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .outstanding {
            font-size: 16px;
            font-weight: 900;
        }

        .status {
            display: inline-block;
            min-width: 90px;
            padding: 8px 10px;
            border-radius: 30px;
            text-align: center;
            color: white;
            font-size: 10px;
            font-weight: 900;
        }

        .status.overdue {
            background: #dc2626;
        }

        .status.partial {
            color: #422006;
            background: #facc15;
        }

        .status.on-track {
            background: #059669;
        }

        .empty {
            padding: 60px 20px;
            text-align: center;
            color: #64748b;
            font-size: 18px;
            font-weight: bold;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 14px;
            padding: 16px 20px;
            border-radius: 10px;
            color: white;
            background: #101a32;
            font-size: 11px;
        }

        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 22px;
            font-weight: bold;
        }

        .legend span {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .refresh-info {
            color: #cbd5e1;
            text-align: right;
        }

        .error-message {
            display: none;
            margin-top: 12px;
            padding: 12px;
            border-radius: 8px;
            color: #991b1b;
            background: #fee2e2;
            font-size: 12px;
        }

        body.fullscreen .monitor {
            padding: 14px;
        }

        body.fullscreen .header {
            padding: 20px 28px;
        }

        body.fullscreen td {
            padding-top: 17px;
            padding-bottom: 17px;
        }

        * {
            font-family: 'Poppins', sans-serif;
        }        

        @media (min-width: 1600px) {
            .monitor {
                padding: 26px;
            }

            .kpi-value {
                font-size: 38px;
            }

            td {
                font-size: 14px;
                padding: 18px 14px;
            }

            th {
                font-size: 11px;
                padding: 17px 14px;
            }
        }

        @media (max-width: 800px) {
            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .monitor-date {
                text-align: left;
            }

            .kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .toolbar,
            .footer {
                align-items: flex-start;
                flex-direction: column;
            }
        }


        /* =========================================================
           NEXUS 2.0 - LARGE SCREEN PROCUREMENT CONTROL TABLE
           Industrial Control Room Display
        ========================================================= */

        /* Main table */
        table {
            width: 100%;
            min-width: 1450px;
            border-collapse: separate;
            border-spacing: 0 3px;
            table-layout: auto;
            font-family: 'Poppins', sans-serif;
        }

        /* Table header */
        thead {
            color: #ffffff;
            background: linear-gradient(
                110deg,
                #123b70 0%,
                #164b88 55%,
                #102b50 100%
            );
        }

        thead th {
            padding: 19px 15px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .6px;
            white-space: nowrap;
            border-top: 1px solid rgba(147, 197, 253, .25);
            border-bottom: 2px solid #38bdf8;
        }

        /* General row */
        tbody tr {
            min-height: 66px;
            transition: filter .2s ease;
        }

        tbody tr:hover {
            filter: brightness(1.15);
        }

        tbody td {
            padding: 19px 15px;
            border-bottom: 1px solid rgba(148, 163, 184, .2);
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.5;
            vertical-align: middle;
        }

        /* OVERDUE - Red industrial warning */
        tbody tr.overdue {
            background: linear-gradient(
                100deg,
                #991b1b 0%,
                #7f1d1d 55%,
                #450a0a 100%
            );
        }

        tbody tr.overdue td:first-child {
            border-left: 8px solid #ef4444;
        }

        /* PARTIAL - Amber industrial warning */
        tbody tr.partial {
            background: linear-gradient(
                100deg,
                #92400e 0%,
                #78350f 55%,
                #451a03 100%
            );
        }

        tbody tr.partial td:first-child {
            border-left: 8px solid #f59e0b;
        }

        /* ON TRACK - Navy industrial */
        tbody tr.on-track {
            background: linear-gradient(
                100deg,
                #102b48 0%,
                #0c2038 55%,
                #071426 100%
            );
        }

        tbody tr.on-track td:first-child {
            border-left: 8px solid #94a3b8;
        }

        /* Row number */
        tbody td:first-child {
            padding-left: 17px;
            font-size: 15px;
            font-weight: 800;
            color: #ffffff;
        }

        /* Source label */
        .source {
            display: inline-block;
            min-width: 48px;
            padding: 6px 10px;
            border: 1px solid rgba(255,255,255,.75);
            border-radius: 7px;
            color: #ffffff;
            background: rgba(255,255,255,.10);
            font-size: 13px;
            font-weight: 900;
            text-align: center;
        }

        /* Document number */
        .document {
            color: #ffffff;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: .1px;
            white-space: nowrap;
        }

        /* Supplier */
        .supplier {
            color: #f8fafc;
            font-size: 15px;
            font-weight: 600;
        }

        /* Item description */
        .item-name {
            color: #ffffff;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.5;
        }

        .item-code {
            margin-top: 5px;
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 500;
        }

        /* Quantities */
        .number {
            color: #ffffff;
            font-size: 17px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            text-align: right;
        }

        .outstanding {
            color: #ffffff;
            font-size: 21px;
            font-weight: 900;
            font-variant-numeric: tabular-nums;
        }

        /* Delivery date */
        tbody td:nth-child(9) {
            color: #ffffff;
            font-size: 15px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Status badge */
        .status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 112px;
            padding: 10px 14px;
            border: 1px solid rgba(255,255,255,.35);
            border-radius: 30px;
            color: #ffffff;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .4px;
            white-space: nowrap;
        }

        .status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-width: 110px;
            padding: 9px 13px;
            border-radius: 30px;
            color: white;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }        

        .status.overdue {
            background: #dc2626;
            box-shadow: 0 0 12px rgba(220,38,38,.25);
        }

        .status.partial {
            color: #fff;
            background: #d97706;
            box-shadow: 0 0 12px rgba(217,119,6,.25);
        }

        .status.on-track {
            background: #047857;
            box-shadow: 0 0 12px rgba(4,120,87,.25);
        }

        /* Large TV / monitor */
        @media (min-width: 1600px) {
            thead th {
                padding: 22px 18px;
                font-size: 15px;
            }

            tbody td {
                padding: 23px 18px;
                font-size: 16px;
            }

            .document,
            .item-name {
                font-size: 18px;
            }

            .supplier {
                font-size: 16px;
            }

            .number {
                font-size: 19px;
            }

            .outstanding {
                font-size: 23px;
            }

            .status {
                min-width: 125px;
                padding: 12px 16px;
                font-size: 13px;
            }
        }

        /* =========================================================
           NEXUS 2.0 - FULLSCREEN FIT-TO-SCREEN LAYOUT
           Keep all 10 rows and footer visible
        ========================================================= */

        body.fullscreen {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #071426;
        }

        body.fullscreen .monitor {
            width: 100%;
            height: 100vh;
            height: 100dvh;
            min-height: 0;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            gap: 9px;
            overflow: hidden;
        }

        /* Header */
        body.fullscreen .header {
            flex: 0 0 auto;
            min-height: 105px;
            padding: 15px 24px;
        }

        /* Toolbar */
        body.fullscreen .toolbar {
            flex: 0 0 auto;
            margin: 0;
            min-height: 30px;
        }

        /* KPI */
        body.fullscreen .kpis {
            flex: 0 0 auto;
            margin: 0;
            gap: 10px;
        }

        body.fullscreen .kpi {
            min-height: 100px;
            padding: 13px 16px;
        }

        body.fullscreen .kpi-value {
            font-size: 32px;
            margin-top: 6px;
        }

        body.fullscreen .kpi-description {
            margin-top: 8px;
        }

        /* Table card takes remaining screen height */
        body.fullscreen .table-card {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Table heading */
        body.fullscreen .table-heading {
            flex: 0 0 auto;
            padding: 11px 16px;
        }

        body.fullscreen .table-heading h2 {
            font-size: 16px;
        }

        body.fullscreen .table-heading p {
            font-size: 10px;
        }

        /* Dynamic table container */
        body.fullscreen #tableContent {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Scroll only if absolutely necessary */
        body.fullscreen .table-wrap {
            flex: 1 1 auto;
            min-height: 0;
            overflow: auto;
        }

        /* Table header */
        body.fullscreen th {
            padding: 11px 12px;
            font-size: 12px;
        }

        /* Table rows */
        body.fullscreen td {
            padding: 10px 12px;
            font-size: 13px;
            line-height: 1.35;
        }

        body.fullscreen .document,
        body.fullscreen .item-name {
            font-size: 14px;
        }

        body.fullscreen .supplier {
            font-size: 13px;
        }

        body.fullscreen .item-code {
            font-size: 10px;
        }

        body.fullscreen .number {
            font-size: 14px;
        }

        body.fullscreen .outstanding {
            font-size: 17px;
        }

        body.fullscreen .status {
            min-width: 105px;
            padding: 8px 11px;
            font-size: 11px;
        }

        /* Footer always stays at bottom */
        body.fullscreen .footer {
            flex: 0 0 auto;
            margin-top: 0;
            min-height: 48px;
            padding: 10px 16px;
            font-size: 10px;
        }

        /* Error message should not push the footer */
        body.fullscreen .error-message {
            position: absolute;
            z-index: 20;
            top: 12px;
            right: 15px;
            max-width: 360px;
        }

        /* Larger monitor */
        @media (min-width: 1600px) {
            body.fullscreen .monitor {
                padding: 12px 18px;
                gap: 10px;
            }

            body.fullscreen .header {
                min-height: 115px;
            }

            body.fullscreen .kpi {
                min-height: 105px;
            }

            body.fullscreen td {
                padding-top: 11px;
                padding-bottom: 11px;
            }
        }

        /* =========================================================
           NEXUS 2.0 - PREMIUM INDUSTRIAL FOOTER LEGEND
        ========================================================= */

        body.fullscreen .footer,
        .footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;

            min-height: 62px;
            padding: 10px 20px;

            color: #ffffff;

            background:
                linear-gradient(
                    100deg,
                    #07172d 0%,
                    #0d2948 48%,
                    #07172d 100%
                );

            border: 1px solid rgba(96, 165, 250, .55);
            border-radius: 9px;

            box-shadow:
                inset 0 1px 0 rgba(255,255,255,.12),
                0 0 12px rgba(30, 100, 180, .18);

            font-family: 'Poppins', sans-serif;
        }

        /* Legend title */
        .legend-title {
            flex: 0 0 auto;
            color: #f8fafc;
            font-size: 14px;
            font-weight: 900;
            letter-spacing: .4px;
            white-space: nowrap;
        }

        /* Legend container */
        .legend {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            flex: 1 1 auto;
            gap: 17px;
            min-width: 0;
        }

        /* Individual legend */
        .legend-item {
            display: flex;
            align-items: center;
            gap: 9px;
            white-space: nowrap;
        }

        /* Color blocks */
        .legend-color {
            display: inline-block;
            width: 27px;
            height: 22px;
            flex: 0 0 27px;
            border-radius: 6px;
            border: 1px solid rgba(255,255,255,.35);
            box-shadow: 0 0 8px rgba(255,255,255,.10);
        }

        .overdue-color {
            background: #ef202e;
        }

        .partial-color {
            background: #f59e0b;
        }

        .ontrack-color {
            background: #059669;
            border: 1px solid rgba(255,255,255,.45);
            box-shadow: 0 0 8px rgba(5,150,105,.35);
        }

        /* Legend text */
        .legend-name {
            color: #ffffff;
            font-size: 13px;
            font-weight: 800;
        }

        .legend-description {
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 500;
        }

        /* Vertical divider */
        .legend-divider {
            width: 1px;
            height: 27px;
            flex: 0 0 1px;
            background: rgba(203,213,225,.55);
        }

        /* Monitoring information */
        .refresh-info {
            flex: 0 0 auto;
            color: #cbd5e1;
            text-align: right;
            font-size: 10px;
            font-weight: 600;
            line-height: 1.7;
            white-space: nowrap;
        }

        /* Fullscreen footer */
        body.fullscreen .footer {
            flex: 0 0 auto;
            min-height: 62px;
            margin-top: 0;
            padding: 10px 20px;
        }

        /* Smaller displays */
        @media (max-width: 1100px) {
            .footer {
                flex-wrap: wrap;
            }

            .legend {
                flex-wrap: wrap;
                gap: 10px;
            }

            .refresh-info {
                text-align: left;
            }
        }

        @media (max-width: 700px) {
            .legend-divider {
                display: none;
            }

            .legend-description {
                white-space: normal;
            }
        }


    </style>
</head>

<body>

<div
    class="monitor"
    id="monitor"
    data-data-url="{{ route('purchase-tracking.monitor.data') }}"
    data-normal-url="{{ url('/admin/purchasing-control/purchase-tracking') }}"
>

    <header class="header">

        <div class="header-left">

            <!-- CUBE ICON -->
            <div class="header-icon">
                <svg
                    width="58"
                    height="58"
                    viewBox="0 0 64 64"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <path
                        d="M32 4L56 17V46L32 60L8 46V17L32 4Z"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linejoin="round"
                    />
                    <path
                        d="M8 17L32 31L56 17"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linejoin="round"
                    />
                    <path
                        d="M32 31V60"
                        stroke="currentColor"
                        stroke-width="3"
                        stroke-linejoin="round"
                    />
                    <path
                        d="M32 4V31"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linejoin="round"
                        opacity=".45"
                    />
                </svg>
            </div>

            <!-- VERTICAL DIVIDER -->
            <div class="header-divider"></div>

            <!-- TITLE -->
            <div>
                <div class="eyebrow">
                    NEXUS 2.0 | PURCHASING CONTROL
                </div>

                <h1>PURCHASE TRACKING</h1>

                <div class="subtitle">
                    Outstanding Order
                    <strong style="color:#facc15;">(PO & DM)</strong>
                </div>
            </div>

        </div>

        <!-- DATE AND TIME -->
        <div class="monitor-date">

            <small id="monitorDate">
                {{ now()->format('D, d M Y') }}
            </small>

            <strong class="clock" id="monitorTime">
                {{ now()->format('H:i:s') }}
            </strong>

            <div class="live">
                LIVE MONITORING
            </div>

        </div>

    </header>

    <div class="toolbar">
        <div class="toolbar-info">
            PURCHASING DELIVERY CONTROL · READ ONLY
        </div>

        <div class="toolbar-actions">
            <button type="button" id="fullscreenButton">
                ENTER FULLSCREEN
            </button>

            <a href="{{ url('/admin/purchasing-control/purchase-tracking') }}">
                EXIT MONITOR
            </a>
        </div>
    </div>

    <section class="kpis">

        <!-- OUTSTANDING ITEMS -->
        <div class="kpi kpi-outstanding">

            <svg class="kpi-icon" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="3" width="16" height="18" rx="2"/>
                <path d="M8 7h8M8 11h8M8 15h5"/>
                <path d="M7 1v4M17 1v4"/>
            </svg>

            <div class="kpi-content">
                <div class="kpi-label">Outstanding Items</div>

                <div class="kpi-value" id="totalCount">
                    {{ $summary['total'] ?? 0 }}
                </div>

                <div class="kpi-description">
                    <span class="dot"></span>
                    Total open purchasing items
                </div>
            </div>

            <div class="kpi-accent"></div>
        </div>


        <!-- OVERDUE -->
        <div class="kpi kpi-overdue">

            <svg class="kpi-icon" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.3 3.9 2.5 17.4A2 2 0 0 0 4.2 20h15.6a2 2 0 0 0 1.7-2.6L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                <path d="M12 9v4M12 17h.01"/>
            </svg>

            <div class="kpi-content">
                <div class="kpi-label">Overdue</div>

                <div class="kpi-value" id="overdueCount">
                    {{ $summary['overdue'] ?? 0 }}
                </div>

                <div class="kpi-description">
                    <span class="dot"></span>
                    Delivery past due date
                </div>
            </div>

            <div class="kpi-accent"></div>
        </div>


        <!-- PARTIAL -->
        <div class="kpi kpi-partial">

            <svg class="kpi-icon" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 7h11v11H3z"/>
                <path d="M14 10h4l3 4v4h-7z"/>
                <circle cx="7.5" cy="18.5" r="1.5"/>
                <circle cx="17.5" cy="18.5" r="1.5"/>
                <path d="M3 10h8"/>
            </svg>

            <div class="kpi-content">
                <div class="kpi-label">Partial</div>

                <div class="kpi-value" id="partialCount">
                    {{ $summary['partial'] ?? 0 }}
                </div>

                <div class="kpi-description">
                    <span class="dot"></span>
                    Partially received items
                </div>
            </div>

            <div class="kpi-accent"></div>
        </div>


        <!-- ON TRACK -->
        <div class="kpi kpi-on-track">

            <svg class="kpi-icon" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="1.5"
                 stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <path d="m8 12 2.5 2.5L16 9"/>
            </svg>

            <div class="kpi-content">
                <div class="kpi-label">On Track</div>

                <div class="kpi-value" id="onTrackCount">
                    {{ $summary['on_track'] ?? 0 }}
                </div>

                <div class="kpi-description">
                    <span class="dot"></span>
                    Within delivery schedule
                </div>
            </div>

            <div class="kpi-accent"></div>
        </div>

    </section>

    <section class="table-card">
        <div class="table-heading">
            <div>
                <h2>PROCUREMENT DELIVERY STATUS</h2>
                <p>Outstanding item monitoring</p>
            </div>

            <div id="pageIndicator">Page 1 / 1</div>
        </div>

        <div id="tableContent"></div>
    </section>

    <div id="errorMessage" class="error-message">
        Unable to refresh monitoring data. Retrying automatically.
    </div>

    <footer class="footer">

        <div class="legend-title">
            LEGEND :
        </div>

        <div class="legend">

            <div class="legend-item">
                <span class="legend-color overdue-color"></span>
                <span class="legend-name">Overdue</span>
                <span class="legend-description">
                    (Melebihi Expected Delivery Date)
                </span>
            </div>

            <span class="legend-divider"></span>

            <div class="legend-item">
                <span class="legend-color partial-color"></span>
                <span class="legend-name">Partial</span>
                <span class="legend-description">
                    (Sudah diterima sebagian)
                </span>
            </div>

            <span class="legend-divider"></span>

            <div class="legend-item">
                <span class="legend-color ontrack-color"></span>
                <span class="legend-name">On Track</span>
                <span class="legend-description">
                    (Sesuai jadwal)
                </span>
            </div>

        </div>

        <div class="refresh-info">
            <div>AUTO SLIDE: 15s · DATA REFRESH: 30s</div>
            <div>
                LAST UPDATE: <span id="lastUpdate">--:--:--</span>
                · NEXUS 2.0
            </div>
        </div>

    </footer>

</div>

<script>
(() => {
    const root = document.getElementById('monitor');

    const dataUrl = root.dataset.dataUrl;

    let trackingItems = @json($trackingItems);
    let currentSlide = 0;
    let totalPages = 1;

    const pageSize = 10;

    const formatNumber = value => {
        return Number(value ?? 0).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 4
        });
    };

    const escapeHtml = value => {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    };

    const getStatusClass = status => {
        if (status === 'OVERDUE') return 'overdue';
        if (status === 'PARTIAL') return 'partial';

        return 'on-track';
    };

    const renderTable = () => {
        totalPages = Math.max(
            1,
            Math.ceil(trackingItems.length / pageSize)
        );

        if (currentSlide >= totalPages) {
            currentSlide = 0;
        }

        document.getElementById('pageIndicator').textContent =
            `Page ${currentSlide + 1} / ${totalPages}`;

        const start = currentSlide * pageSize;

        const rows = trackingItems.slice(
            start,
            start + pageSize
        );

        const content = document.getElementById('tableContent');

        if (rows.length === 0) {
            content.innerHTML = `
                <div class="empty">
                    No Outstanding Purchase Items
                    <div style="font-size:12px;font-weight:normal;margin-top:8px">
                        All monitored purchasing items have been completed.
                    </div>
                </div>
            `;

            return;
        }

        content.innerHTML = `
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>NO.</th>
                            <th>SOURCE</th>
                            <th>DOCUMENT NO.</th>
                            <th>SUPPLIER</th>
                            <th>ITEM DESCRIPTION</th>
                            <th style="text-align:right">ORDERED</th>
                            <th style="text-align:right">RECEIVED</th>
                            <th style="text-align:right">OUTSTANDING</th>
                            <th>DELIVERY DATE</th>
                            <th style="text-align:center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map((item, index) => {
                            const status = item.tracking_status;
                            const statusClass = getStatusClass(status);

                            return `
                                <tr class="${statusClass}">
                                    <td>${start + index + 1}</td>
                                    <td>
                                        <span class="source">
                                            ${escapeHtml(item.source_type)}
                                        </span>
                                    </td>
                                    <td class="document">
                                        ${escapeHtml(
                                            item.source_type === 'DM'
                                                ? item.document_no.replace('/ADM/', '/DM/')
                                                : item.document_no
                                        )}
                                    </td>
                                    <td class="supplier">
                                        ${escapeHtml(item.supplier)}
                                    </td>
                                    <td>
                                        <div class="item-name">
                                            ${escapeHtml(item.item_name)}
                                        </div>
                                        <div class="item-code">
                                            ${escapeHtml(item.item_code)}
                                            · ${escapeHtml(item.uom)}
                                        </div>
                                    </td>
                                    <td class="number">
                                        ${formatNumber(item.ordered_qty)}
                                    </td>
                                    <td class="number">
                                        ${formatNumber(item.received_qty)}
                                    </td>
                                    <td class="number outstanding">
                                        ${formatNumber(item.outstanding_qty)}
                                    </td>
                                    <td style="white-space:nowrap;font-weight:700">
                                        ${escapeHtml(item.expected_delivery_date
                                            ? new Date(item.expected_delivery_date + 'T00:00:00')
                                                .toLocaleDateString('en-GB', {
                                                    day: '2-digit',
                                                    month: 'short',
                                                    year: 'numeric'
                                                })
                                            : '—')}
                                    </td>
                                    <td style="text-align:center">
                                        const statusIcon = {
                                            OVERDUE: `
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9"></circle>
                                                    <path d="M12 7v5l3 2"></path>
                                                </svg>
                                            `,
                                            PARTIAL: `
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z"></path>
                                                    <path d="m3.5 7 8.5 5 8.5-5M12 12v10"></path>
                                                </svg>
                                            `,
                                            ON_TRACK: `
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="m5 12 5 5L20 7"></path>
                                                </svg>
                                            `
                                        };

                                        const icon = statusIcon[status] ?? '';
                                    </td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;
    };

    const updateSummary = summary => {
        document.getElementById('totalCount').textContent =
            summary.total ?? 0;

        document.getElementById('overdueCount').textContent =
            summary.overdue ?? 0;

        document.getElementById('partialCount').textContent =
            summary.partial ?? 0;

        document.getElementById('onTrackCount').textContent =
            summary.on_track ?? 0;
    };

    const refreshData = async () => {
        try {
            const response = await fetch(dataUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            trackingItems = data.items ?? [];

            updateSummary(data.summary ?? {});

            if (data.monitoring_date) {
                document.getElementById('monitorDate').textContent =
                    data.monitoring_date;
            }

            renderTable();

            document.getElementById('lastUpdate').textContent =
                new Date().toLocaleTimeString('en-GB');

            document.getElementById('errorMessage').style.display = 'none';

        } catch (error) {
            console.error('Purchase Tracking refresh error:', error);

            document.getElementById('errorMessage').style.display = 'block';
        }
    };

    const updateClock = () => {
        const now = new Date();

        document.getElementById('monitorDate').textContent =
            now.toLocaleDateString('en-GB', {
                weekday: 'short',
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });

        document.getElementById('monitorTime').textContent =
            new Date().toLocaleTimeString('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });
    };


    const fullscreenButton = document.getElementById('fullscreenButton');
    const monitorElement = document.getElementById('monitor');

    const isFullscreen = () => {
        return Boolean(
            document.fullscreenElement ||
            document.webkitFullscreenElement
        );
    };

    const syncFullscreenState = () => {
        const active = isFullscreen();

        document.body.classList.toggle('fullscreen', active);

        fullscreenButton.textContent = active
            ? 'EXIT FULLSCREEN'
            : 'ENTER FULLSCREEN';
    };

    fullscreenButton.addEventListener('click', async () => {
        try {
            if (isFullscreen()) {
                if (document.exitFullscreen) {
                    await document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                }

                return;
            }

            if (monitorElement.requestFullscreen) {
                await monitorElement.requestFullscreen();
            } else if (monitorElement.webkitRequestFullscreen) {
                monitorElement.webkitRequestFullscreen();
            } else {
                throw new Error('Fullscreen API is not supported.');
            }
        } catch (error) {
            console.error('Monitor fullscreen error:', error);
        }
    });

    document.addEventListener('fullscreenchange', syncFullscreenState);
    document.addEventListener('webkitfullscreenchange', syncFullscreenState);

    renderTable();

    updateClock();

    document.getElementById('lastUpdate').textContent =
        new Date().toLocaleTimeString('en-GB');

    // Automatic slide every 15 seconds.
    setInterval(() => {
        if (totalPages > 1) {
            currentSlide = (currentSlide + 1) % totalPages;
            renderTable();
        }
    }, 15000);

    // Automatic data refresh every 30 seconds.
    setInterval(refreshData, 30000);

    // Live clock.
    setInterval(updateClock, 1000);
})();
</script>

</body>
</html>