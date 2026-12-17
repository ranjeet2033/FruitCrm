<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AgencyResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Agency;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AgencyResource extends Resource
{
    protected static ?string $model = Agency::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.agencies');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(160),
            TextInput::make('mobile')->label(__('m03.mobile'))->tel()->maxLength(20),
            Textarea::make('address')->label(__('m01.address'))->rows(2),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('address')->limit(40),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAgencies::route('/')];
    }
}
