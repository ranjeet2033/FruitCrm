<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CrateTypeResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\CrateType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CrateTypeResource extends Resource
{
    protected static ?string $model = CrateType::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 17;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.crate_types');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(120),
            TextInput::make('size')->label(__('m03.crate_size'))->placeholder('20kg / Jumbo')->maxLength(60),
            TextInput::make('value_amount')->label(__('m03.crate_value'))->numeric()->default(0)->prefix('Rs.'),
            Toggle::make('is_own')->label(__('m03.is_own_crate'))->default(true),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('size')->label(__('m03.crate_size')),
                TextColumn::make('value_amount')->label(__('m03.crate_value'))->state(fn (CrateType $r) => 'Rs. ' . money($r->value_amount)),
                IconColumn::make('is_own')->label(__('m03.is_own_crate'))->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCrateTypes::route('/')];
    }
}
