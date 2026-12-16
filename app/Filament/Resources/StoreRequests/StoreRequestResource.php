<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreRequests;

use App\Filament\Resources\StoreRequests\Pages\CreateStoreRequest;
use App\Filament\Resources\StoreRequests\Pages\EditStoreRequest;
use App\Filament\Resources\StoreRequests\Pages\ListStoreRequests;
use App\Filament\Resources\StoreRequests\Pages\ViewStoreRequest;
use App\Filament\Resources\StoreRequests\Schemas\StoreRequestForm;
use App\Filament\Resources\StoreRequests\Schemas\StoreRequestView;
use App\Filament\Resources\StoreRequests\Tables\StoreRequestTable;
use App\Filament\Resources\StoreRequests\Pages\PrintStoreRequest;
use App\Models\StoreRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;


class StoreRequestResource extends Resource
{
    protected static ?string $model = StoreRequest::class;

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel =
        'Store Request';

    protected static UnitEnum|string|null $navigationGroup =
        'Inventory Control';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute =
        'sr_no';

    public static function form(Schema $schema): Schema
    {
        return StoreRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StoreRequestView::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StoreRequestTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStoreRequests::route('/'),
            'create' => CreateStoreRequest::route('/create'),
            'view' => ViewStoreRequest::route('/{record}'),
            'edit' => EditStoreRequest::route('/{record}/edit'),
            'print' => PrintStoreRequest::route('/{record}/print'),
        ];
    }
}
