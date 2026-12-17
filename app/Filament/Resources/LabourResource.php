<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LabourResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Labour;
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

class LabourResource extends Resource
{
    protected static ?string $model = Labour::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.labours');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(150),
            TextInput::make('gang_name')->label(__('m03.gang_name'))->maxLength(120),
            TextInput::make('mobile')->label(__('m03.mobile'))->tel()->maxLength(20),
            TextInput::make('rate_per_crate')->label(__('m03.rate_per_crate'))->numeric()->default(0)->prefix('Rs.'),
            TextInput::make('rate_per_kg')->label(__('m03.rate_per_kg'))->numeric()->default(0)->prefix('Rs.'),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('gang_name')->label(__('m03.gang_name'))->searchable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('rate_per_crate')->label(__('m03.rate_per_crate'))->state(fn (Labour $r) => 'Rs. ' . money($r->rate_per_crate)),
                TextColumn::make('rate_per_kg')->label(__('m03.rate_per_kg'))->state(fn (Labour $r) => 'Rs. ' . money($r->rate_per_kg)),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLabours::route('/')];
    }
}
