@php
    $documents = $record->documents ?? collect();
@endphp

<style>
    .amr-documents-wrapper {
        overflow: hidden;
        border: 1px solid #DCE3ED;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 2px 6px rgba(15,42,85,.07);
    }

    .amr-documents-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 18px;
        min-height: 58px;
        background: linear-gradient(105deg,#102B55 0%,#173F7C 55%,#302F91 100%);
    }

    .amr-documents-header-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border: 1px solid rgba(255,255,255,.25);
        border-radius: 9px;
        background: rgba(255,255,255,.10);
    }

    .amr-documents-title {
        color: #FFFFFF;
        font-size: 15px;
        font-weight: 800;
        line-height: 1.4;
    }

    .amr-documents-description {
        color: #DBEAFE;
        font-size: 11px;
        line-height: 1.4;
    }

    .amr-documents-content {
        padding: 14px;
    }

    .amr-documents-table-wrapper {
        overflow-x: auto;
        border: 1px solid #DCE3ED;
        border-radius: 8px;
    }

    .amr-documents-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .amr-documents-table thead {
        background: #E5EFFD;
        color: #17345F;
    }

    .amr-documents-table th {
        padding: 11px 12px;
        text-align: left;
        font-weight: 800;
        white-space: nowrap;
        border-bottom: 1px solid #D5E2F5;
    }

    .amr-documents-table td {
        padding: 11px 12px;
        color: #263449;
        border-bottom: 1px solid #E5EAF1;
        vertical-align: middle;
    }

    .amr-documents-table tbody tr:last-child td {
        border-bottom: none;
    }

    .amr-documents-table tbody tr:hover {
        background: #F8FAFD;
    }

    .amr-document-type {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 5px;
        background: #DBEAFE;
        color: #1D4ED8;
        font-size: 11px;
        font-weight: 700;
    }

    .amr-document-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-right: 10px;
        color: #1D4ED8;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .amr-document-action:hover {
        color: #102B55;
        text-decoration: underline;
    }

    .amr-documents-empty {
        padding: 28px 16px;
        text-align: center;
        color: #64748B;
        font-size: 12px;
    }

    @media (max-width: 767px) {
        .amr-documents-content {
            padding: 8px;
        }
    }
</style>

<div class="amr-documents-wrapper">

    {{-- DOCUMENT HEADER --}}
    <div class="amr-documents-header">
        <div class="amr-documents-header-icon">
            <x-heroicon-o-information-circle
                style="width:25px;height:25px;color:#FFFFFF;"
            />
        </div>

        <div>
            <div class="amr-documents-title">
                Supporting Documents
            </div>

            <div class="amr-documents-description">
                Supplier quotations and other supporting documents for this Assignment Material Requisition.
            </div>
        </div>
    </div>

    {{-- DOCUMENT CONTENT --}}
    <div class="amr-documents-content">

        @if ($documents->isNotEmpty())

            <div class="amr-documents-table-wrapper">
                <table class="amr-documents-table">
                    <thead>
                        <tr>
                            <th style="width:35%;">Document</th>
                            <th>Type</th>
                            <th>Uploaded By</th>
                            <th>Uploaded At</th>
                            <th style="min-width:150px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($documents as $document)
                            <tr>
                                <td style="font-weight:700;">
                                    {{ $document->file_name ?: '-' }}
                                </td>

                                <td>
                                    @if (filled($document->document_type))
                                        <span class="amr-document-type">
                                            {{ $document->document_type }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td>
                                    {{ data_get($document, 'uploader.name') ?: '-' }}
                                </td>

                                <td style="white-space:nowrap;">
                                    {{ $document->created_at
                                        ? \App\Support\Timezone\UserTimezone::format(
                                            $document->created_at,
                                            'd M Y H:i:s'
                                        )
                                        : '-' }}
                                </td>

                                <td>
                                    @if (filled($document->file_path))
                                        <a
                                            href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($document->file_path) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="amr-document-action"
                                        >
                                            <x-heroicon-o-eye
                                                style="width:15px;height:15px;"
                                            />
                                            View
                                        </a>
                                    @endif

                                    @if (filled($document->file_path))
                                        <a
                                            href="{{ route('purchasing.amr.documents.download', ['document' => $document->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="amr-document-action"
                                        >
                                            <x-heroicon-o-arrow-down-tray
                                                style="width:15px;height:15px;"
                                            />
                                            Download
                                        </a>
                                    @endif

                                    @if (! filled($document->file_path))
                                        <span style="color:#94A3B8;">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @else

            <div class="amr-documents-empty">
                <x-heroicon-o-document-text
                    style="width:30px;height:30px;margin:0 auto 8px;color:#94A3B8;"
                />

                No supporting documents available.
            </div>

        @endif

    </div>
</div>