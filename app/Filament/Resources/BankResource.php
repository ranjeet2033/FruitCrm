<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BankResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Bank;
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

class BankResource extends Resource
{
    protected static ?string $model = Bank::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 12;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.banks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m01.bank_name'))->required()->maxLength(150),
            TextInput::make('account_no')->label(__('m01.bank_account_no'))->required()->maxLength(50),
            TextInput::make('ifsc')->label(__('m01.bank_ifsc'))->maxLength(20),
            TextInput::make('branch')->label(__('m01.bank_branch'))->maxLength(150),
            TextInput::make('opening_balance')->label(__('m03.opening_balance'))->numeric()->default(0)->prefix('Rs.'),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('m01.bank_name'))->searchable()->sortable(),
                TextColumn::make('account_no')->label(__('m01.bank_account_no'))->searchable(),
                TextColumn::make('ifsc')->label(__('m01.bank_ifsc')),
                TextColumn::make('opening_balance')->label(__('m03.opening_balance'))->state(fn (Bank $r) => 'Rs. ' . money($r->opening_balance)),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBanks::route('/')];
    }
}
