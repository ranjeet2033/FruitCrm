<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RateListResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Item;
use App\Models\RateList;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RateListResource extends Resource
{
    protected static ?string $model = RateList::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-currency-rupee';

    protected static ?int $navigationSort = 16;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.rate_lists');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('m03.rate_lists'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label(__('m03.name'))->required()->maxLength(120),
                    TextInput::make('description')->label(__('m03.description'))->maxLength(255),
                    Toggle::make('is_active')->label(__('app.active'))->default(true),
                ]),
            Section::make(__('m03.rate_list_items'))
                ->schema([
                    Repeater::make('items')
                        ->relationship('items')
                        ->columns(2)
                        ->defaultItems(0)
                        ->schema([
                            Select::make('item_id')
                                ->label(__('m03.items'))
                                ->options(fn () => Item::query()->where('is_active', true)->pluck('name', 'id')->all())
                                ->searchable()
                                ->required(),
                            TextInput::make('rate')
                                ->label(__('m03.rate'))
                                ->numeric()
                                ->prefix('Rs.')
                                ->required(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('description')->limit(40),
                TextColumn::make('items_count')->counts('items')->label(__('m03.items')),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRateLists::route('/'),
            'create' => Pages\CreateRateList::route('/create'),
            'edit' => Pages\EditRateList::route('/{record}/edit'),
        ];
    }
}
