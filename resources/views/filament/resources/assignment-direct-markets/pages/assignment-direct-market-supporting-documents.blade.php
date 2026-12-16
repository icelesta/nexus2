@php
    $documents = $record->documents ?? collect();
@endphp

<div style="
    overflow:hidden;
    width:100%;
    border:1px solid #DCE3ED;
    border-radius:12px;
    background:#FFFFFF;
    box-shadow:0 2px 6px rgba(15,42,85,.07);
">

    <style>
        .adm-documents-scroll {
            width:100%;
            overflow-x:auto;
            -webkit-overflow-scrolling:touch;
        }

        .adm-documents-table {
            width:100%;
            min-width:760px;
            border-collapse:separate;
            border-spacing:0;
        }

        .adm-documents-table thead th {
            padding:11px 14px;
            background:#173F7C;
            color:#FFFFFF;
            border-right:1px solid rgba(255,255,255,.12);
            font-size:11px;
            font-weight:800;
            text-align:left;
            white-space:nowrap;
        }

        .adm-documents-table thead th:last-child {
            border-right:0;
        }

        .adm-documents-table tbody td {
            padding:10px 14px;
            border-bottom:1px solid #E5EAF1;
            color:#263449;
            font-size:12px;
            vertical-align:middle;
        }

        .adm-documents-table tbody tr:nth-child(even) {
            background:#F8FAFC;
        }

        .adm-documents-table tbody tr:last-child td {
            border-bottom:0;
        }

        .adm-document-name {
            color:#173F7C;
            font-weight:800;
            overflow-wrap:anywhere;
        }

        .adm-document-type {
            display:inline-flex;
            align-items:center;
            padding:4px 8px;
            border:1px solid #D5E2F5;
            border-radius:5px;
            background:#E5EFFD;
            color:#173F7C;
            font-size:10px;
            font-weight:800;
            white-space:nowrap;
        }

        .adm-document-open {
            display:inline-flex;
            align-items:center;
            gap:6px;
            color:#B45309;
            font-size:12px;
            font-weight:700;
            text-decoration:none;
            white-space:nowrap;
        }

        .adm-document-open:hover {
            color:#92400E;
            text-decoration:underline;
        }

        .adm-document-empty {
            padding:25px 16px;
            color:#6B7280;
            font-size:12px;
            text-align:center;
        }
    </style>

    {{-- DOCUMENT HEADER --}}
    <div style="
        display:flex;
        align-items:center;
        gap:12px;
        min-height:58px;
        padding:10px 18px;
        background:linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    ">

        <div style="
            display:flex;
            align-items:center;
            justify-content:center;
            width:38px;
            height:38px;
            flex:0 0 38px;
            border:1px solid rgba(255,255,255,.25);
            border-radius:9px;
            background:rgba(255,255,255,.10);
        ">
            <x-heroicon-o-folder-open
                style="width:25px;height:25px;color:#FFFFFF;"
            />
        </div>

        <div>
            <div style="
                color:#FFFFFF;
                font-size:15px;
                font-weight:800;
                line-height:1.4;
            ">
                Supporting Documents
            </div>

            <div style="
                color:#DBEAFE;
                font-size:11px;
                line-height:1.4;
            ">
                Supplier quotations and other supporting documents for this Assignment Direct Market.
            </div>
        </div>

    </div>

    {{-- DOCUMENT TABLE --}}
    <div style="padding:12px;">

        <div class="adm-documents-scroll">
            <table class="adm-documents-table">

                <thead>
                    <tr>
                        <th style="width:25%;">Document</th>
                        <th style="width:18%;">Type</th>
                        <th style="width:20%;">Uploaded By</th>
                        <th style="width:19%;">Uploaded At</th>
                        <th style="width:18%;">Open</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($documents as $document)
                        <tr>

                            <td>
                                <div class="adm-document-name">
                                    {{ $document->file_name ?: '-' }}
                                </div>
                            </td>

                            <td>
                                @if (filled($document->document_type))
                                    <span class="adm-document-type">
                                        {{ $document->document_type }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                {{ data_get($document, 'uploader.name') ?: '-' }}
                            </td>

                            <td>
                                {{ $document->created_at
                                    ? $document->created_at->format('d/m/Y H:i')
                                    : '-' }}
                            </td>

                            <td>
                                @if (filled($document->file_path))
                                    <a
                                        href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="adm-document-open"
                                    >
                                        <x-heroicon-o-arrow-top-right-on-square
                                            style="width:14px;height:14px;"
                                        />
                                        Open Document
                                    </a>
                                @else
                                    <span style="color:#9CA3AF;">-</span>
                                @endif
                            </td>

                        </tr>

                    @empty
                        <tr>
                            <td colspan="5" class="adm-document-empty">
                                No supporting documents available.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

    </div>
</div>