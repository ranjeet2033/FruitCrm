<?php

namespace App\Filament\Resources;

use App\Enums\UnitType;
use App\Filament\Resources\UnitResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Unit;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-scale';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.units');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(80),
            TextInput::make('short_name')->label(__('m03.short_name'))->required()->maxLength(20),
            Select::make('type')
                ->label(__('m03.unit_type'))
                ->options(collect(UnitType::cases())->mapWithKeys(fn (UnitType $u) => [$u->value => $u->label()])->all())
                ->required()
                ->default(UnitType::WEIGHT->value),
            TextInput::make('kg_conversion')
                ->label(__('m03.kg_conversion'))
                ->numeric()
                ->suffix('kg')
                ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.kg_conversion')),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('m03.name'))->searchable()->sortable(),
                TextColumn::make('short_name')->label(__('m03.short_name'))->searchable(),
                TextColumn::make('type')->label(__('m03.unit_type'))->badge(),
                TextColumn::make('kg_conversion')->label(__('m03.kg_conversion'))->suffix(' kg'),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(collect(UnitType::cases())->mapWithKeys(fn (UnitType $u) => [$u->value => $u->label()])->all()),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUnits::route('/')];
    }
}
