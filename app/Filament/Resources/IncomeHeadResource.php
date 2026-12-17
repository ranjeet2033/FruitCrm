<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncomeHeadResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\IncomeHead;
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

class IncomeHeadResource extends Resource
{
    protected static ?string $model = IncomeHead::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?int $navigationSort = 19;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.income_heads');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(150),
            TextInput::make('name_hindi')->label(__('m03.name_hindi'))->maxLength(150),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('name_hindi')->label(__('m03.name_hindi'))->searchable(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageIncomeHeads::route('/')];
    }
}
