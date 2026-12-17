<?php

namespace App\Filament\Resources;

use App\Enums\StoreType;
use App\Filament\Resources\StoreResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Store;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StoreResource extends Resource
{
    protected static ?string $model = Store::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-home-modern';

    protected static ?int $navigationSort = 14;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.stores');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(150),
            Select::make('type')
                ->label(__('m03.type'))
                ->options(collect(StoreType::cases())->mapWithKeys(fn (StoreType $t) => [$t->value => $t->label()])->all())
                ->default(StoreType::MANDI->value)
                ->required(),
            Select::make('branch_id')->label(__('app.branch'))->relationship('branch', 'name')->searchable()->preload()->nullable(),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('branch'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('branch.name')->label(__('app.branch'))->default('-'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStores::route('/')];
    }
}
