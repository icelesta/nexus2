<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseRequisitions\Schemas;

use App\Models\ApprovalTransaction;
use Filament\Forms\Components\Placeholder;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use App\Services\Purchasing\DocumentTimelineService;

class PurchaseRequisitionView
{
    public static function configure(
        Schema $schema,
    ): Schema {

        return $schema
            ->components([

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT HEADER
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-header'
                )
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | DOCUMENT TIMELINE - MR
                |--------------------------------------------------------------------------
                */

                View::make('components.purchasing.document-timeline-mr')
                    ->viewData(fn ($record) => [
                        'timeline' => app(DocumentTimelineService::class)
                            ->forPurchaseRequisition($record),
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | GENERAL INFORMATION
                |--------------------------------------------------------------------------
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-general-information'
                )
                    ->viewData(fn ($record) => [
                        'record' => $record,
                    ])
                    ->columnSpanFull(),

                /*
                |--------------------------------------------------------------------------
                | MATERIAL REQUISITION ITEMS
                |--------------------------------------------------------------------------
                |
                | GOLDEN READ-ONLY
                |
                | Commercial information is synchronized from AMR.
                |
                */

                /*
                |--------------------------------------------------------------------------
                | MATERIAL REQUISITION ITEMS
                |--------------------------------------------------------------------------
                |
                | The dedicated Blade view renders its own single visual header.
                | Keep it directly in the schema to remove the extra Filament
                | Section title, border and padding around the table.
                |
                | GOLDEN READ-ONLY: commercial information remains synchronized
                | from Assignment Material Requisition.
                |
                */

                View::make(
                    'filament.resources.purchase-requisitions.pages.purchase-requisition-items-table-view'
                )
                    ->columnSpanFull(),


                /*
                |--------------------------------------------------------------------------
                | APPROVAL HISTORY
                |--------------------------------------------------------------------------
                | Visual-only update.
                | Approval transaction and snapshot logic remain unchanged.
                |--------------------------------------------------------------------------
                */

                Placeholder::make('approval_history')
                    ->hiddenLabel()
                    ->content(
                        function ($record): \Illuminate\Support\HtmlString {

                            if (! $record) {
                                return new \Illuminate\Support\HtmlString(
                                    '<div style="padding:16px;color:#6B7280;">'
                                    . 'No approval information available.'
                                    . '</div>'
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | APPROVAL TRANSACTION
                            |--------------------------------------------------------------------------
                            */

                            $transaction = ApprovalTransaction::query()
                                ->where('document_type', 'MATERIAL_REQUISITION')
                                ->where('document_id', $record->getKey())
                                ->latest('id')
                                ->with('steps')
                                ->first();

                            $header = '
                                <div style="
                                    display:flex;
                                    align-items:center;
                                    gap:12px;
                                    padding:11px 18px;
                                    min-height:58px;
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
                                        <svg xmlns="http://www.w3.org/2000/svg"
                                             viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="white"
                                             stroke-width="1.8"
                                             style="width:25px;height:25px;">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M9 12.75 11.25 15 15 9.75"/>
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M12 3.75 19.5 6v5.25c0 4.5-3.15 7.5-7.5 9-4.35-1.5-7.5-4.5-7.5-9V6L12 3.75Z"/>
                                        </svg>
                                    </div>

                                    <div>
                                        <div style="
                                            color:#FFFFFF;
                                            font-size:15px;
                                            font-weight:800;
                                            line-height:1.4;
                                        ">
                                            Approval History
                                        </div>

                                        <div style="
                                            margin-top:2px;
                                            color:#DBEAFE;
                                            font-size:11px;
                                            line-height:1.4;
                                        ">
                                            Approval activity and decision history for this Material Requisition.
                                        </div>
                                    </div>
                                </div>
                            ';

                            $containerStart = '
                                <div style="
                                    overflow:hidden;
                                    width:100%;
                                    border:1px solid #DCE3ED;
                                    border-radius:12px;
                                    background:#FFFFFF;
                                    box-shadow:0 2px 6px rgba(15,42,85,.07);
                                ">
                            ';

                            if (! $transaction) {
                                return new \Illuminate\Support\HtmlString(
                                    $containerStart
                                    . $header
                                    . '<div style="padding:24px 16px;background:#FFFFFF;color:#6B7280;font-size:12px;text-align:center;">'
                                    . 'Approval has not been submitted yet.'
                                    . '</div></div>'
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | SNAPSHOT STEPS
                            |--------------------------------------------------------------------------
                            */

                            $steps = $transaction->steps
                                ->sortBy('approval_level')
                                ->values();

                            if ($steps->isEmpty()) {
                                return new \Illuminate\Support\HtmlString(
                                    $containerStart
                                    . $header
                                    . '<div style="padding:24px 16px;background:#FFFFFF;color:#6B7280;font-size:12px;text-align:center;">'
                                    . 'No approval steps available.'
                                    . '</div></div>'
                                );
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | BUILD APPROVAL HISTORY
                            |--------------------------------------------------------------------------
                            */

                            $html = $containerStart . $header;

                            foreach ($steps as $step) {

                                $level = (int) $step->approval_level;

                                $roleName = filled($step->role_name)
                                    ? e($step->role_name)
                                    : 'Approver';

                                $status = strtoupper(
                                    (string) ($step->status ?? 'PENDING')
                                );

                                /*
                                |--------------------------------------------------------------------------
                                | APPROVER SNAPSHOT
                                |--------------------------------------------------------------------------
                                */

                                $approverName = '-';

                                if ($step->approved_by) {

                                    $approverName = e(
                                        \App\Models\User::query()
                                            ->where('id', $step->approved_by)
                                            ->value('name') ?? '-'
                                    );

                                } elseif ($status === 'PENDING') {

                                    $approverName = 'Waiting for approval';
                                }

                                /*
                                |--------------------------------------------------------------------------
                                | DATE SNAPSHOT
                                |--------------------------------------------------------------------------
                                */

                                $dateDisplay = '-';

                                if ($step->acted_at) {

                                    $dateDisplay = e(
                                        $step->acted_at
                                            ->timezone(
                                                config('app.timezone', 'Asia/Jakarta')
                                            )
                                            ->format('d M Y H:i')
                                    );
                                }

                                /*
                                |--------------------------------------------------------------------------
                                | REMARKS SNAPSHOT
                                |--------------------------------------------------------------------------
                                */

                                $remarks = filled($step->remarks)
                                    ? e($step->remarks)
                                    : '-';

                                /*
                                |--------------------------------------------------------------------------
                                | STATUS COLORS AND ICONS
                                |--------------------------------------------------------------------------
                                */

                                [$statusLabel, $statusBackground, $statusColor, $statusBorder, $statusIcon] =
                                    match ($status) {

                                        'APPROVED' => [
                                            'APPROVED',
                                            '#DCFCE7',
                                            '#15803D',
                                            '#86EFAC',
                                            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;"><path fill-rule="evenodd" d="M16.704 5.29a.75.75 0 0 1 .006 1.06l-7.25 7.25a.75.75 0 0 1-1.06 0l-3.25-3.25a.75.75 0 1 1 1.06-1.06l2.72 2.72 6.72-6.72a.75.75 0 0 1 1.054 0Z" clip-rule="evenodd"/></svg>',
                                        ],

                                        'REJECTED' => [
                                            'REJECTED',
                                            '#FEE2E2',
                                            '#B91C1C',
                                            '#FCA5A5',
                                            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;"><path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 0 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/></svg>',
                                        ],

                                        default => [
                                            'PENDING',
                                            '#FEF3C7',
                                            '#B45309',
                                            '#FCD34D',
                                            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:14px;height:14px;"><path fill-rule="evenodd" d="M10 5.25a.75.75 0 0 1 .75.75v3.69l2.47 1.426a.75.75 0 1 1-.75 1.299l-2.844-1.642A.75.75 0 0 1 9.25 10V6a.75.75 0 0 1 .75-.75ZM10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z" clip-rule="evenodd"/></svg>',
                                        ],
                                    };

                                /*
                                |--------------------------------------------------------------------------
                                | APPROVAL ROW
                                |--------------------------------------------------------------------------
                                */

                                $html .= <<<HTML
                                    <div style="
                                        display:flex;
                                        align-items:center;
                                        gap:14px;
                                        flex-wrap:wrap;
                                        padding:13px 16px;
                                        border-bottom:1px solid #E5EAF1;
                                        background:#FFFFFF;
                                    ">

                                        <div style="
                                            display:flex;
                                            align-items:center;
                                            justify-content:center;
                                            width:30px;
                                            height:30px;
                                            flex:0 0 30px;
                                            border-radius:50%;
                                            background:{$statusBackground};
                                            color:{$statusColor};
                                        ">
                                            {$statusIcon}
                                        </div>

                                        <div style="width:135px;flex:0 0 135px;">
                                            <div style="font-size:12px;font-weight:800;color:#173F7C;">
                                                Approval Level {$level}
                                            </div>
                                            <div style="margin-top:3px;font-size:11px;color:#6B7280;">
                                                {$roleName}
                                            </div>
                                        </div>

                                        <div style="width:145px;flex:0 0 145px;padding-left:12px;border-left:1px solid #E5E7EB;">
                                            <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                                                DATE
                                            </div>
                                            <div style="margin-top:4px;font-size:11px;color:#374151;">
                                                {$dateDisplay}
                                            </div>
                                        </div>

                                        <div style="width:145px;flex:0 0 145px;padding-left:12px;border-left:1px solid #E5E7EB;">
                                            <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                                                BY
                                            </div>
                                            <div style="margin-top:4px;font-size:11px;color:#374151;overflow-wrap:anywhere;">
                                                {$approverName}
                                            </div>
                                        </div>

                                        <div style="min-width:120px;flex:1;padding-left:12px;border-left:1px solid #E5E7EB;">
                                            <div style="font-size:10px;color:#9CA3AF;font-weight:700;">
                                                REMARKS
                                            </div>
                                            <div style="margin-top:4px;font-size:11px;color:#374151;overflow-wrap:anywhere;">
                                                {$remarks}
                                            </div>
                                        </div>

                                        <div style="flex:0 0 auto;">
                                            <span style="
                                                display:inline-flex;
                                                align-items:center;
                                                padding:5px 10px;
                                                border:1px solid {$statusBorder};
                                                border-radius:999px;
                                                background:{$statusBackground};
                                                color:{$statusColor};
                                                font-size:10px;
                                                font-weight:800;
                                                letter-spacing:.04em;
                                                white-space:nowrap;
                                            ">
                                                {$statusLabel}
                                            </span>
                                        </div>

                                    </div>
                                HTML;
                            }

                            $html .= '</div>';

                            return new \Illuminate\Support\HtmlString($html);
                        }
                    )
                    ->columnSpanFull(),



            ]);
    }
}