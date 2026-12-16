<?php

declare(strict_types=1);

namespace App\Filament\Resources\GoodsIssues;

use App\Filament\Resources\GoodsIssues\Pages\ListGoodsIssues;
use App\Filament\Resources\GoodsIssues\Tables\GoodsIssueTable;
use App\Models\GoodsIssue;

use App\Filament\Resources\GoodsIssues\Pages\CreateGoodsIssue;
use App\Filament\Resources\GoodsIssues\Schemas\GoodsIssueForm;
use Filament\Schemas\Schema;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

use App\Filament\Resources\GoodsIssues\Pages\ViewGoodsIssue;
use App\Filament\Resources\GoodsIssues\Schemas\GoodsIssueInfolist;
use App\Filament\Resources\GoodsIssues\Pages\EditGoodsIssue;

class GoodsIssueResource extends Resource
{
    protected static ?string $model = GoodsIssue::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel =
        'Goods Issue';

    protected static UnitEnum|string|null $navigationGroup =
        'Inventory Control';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute =
        'gi_no';

    public static function table(Table $table): Table
    {
        return GoodsIssueTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoodsIssues::route('/'),
            'create' => CreateGoodsIssue::route('/create'),
            'view' => ViewGoodsIssue::route('/{record}'),
            'edit' => EditGoodsIssue::route('/{record}/edit'),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return GoodsIssueForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return GoodsIssueInfolist::configure($schema);
    }

}