<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues\Pages;

use App\Filament\Resources\GoodsIssues\GoodsIssueResource;
use App\Models\GoodsIssue;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;

class ViewGoodsIssue extends ViewRecord
{
    protected static string $resource = GoodsIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('Edit Goods Issue')
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->url(
                    fn (): string =>
                        static::getResource()::getUrl('edit', [
                            'record' => $this->getRecord(),
                        ])
                )
                ->visible(
                    fn (): bool =>
                        $this->getRecord()->status === GoodsIssue::STATUS_DRAFT
                        && (auth()->user()?->can(
                            'update',
                            $this->getRecord()
                        ) ?? false)
                ),

            Action::make('backToList')
                ->label('Back to Goods Issues')
                ->icon('heroicon-o-arrow-left')
                ->url(
                    fn (): string =>
                        static::getResource()::getUrl('index')
                ),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                $this->getInfolistContentComponent(),
            ]);
    }
}