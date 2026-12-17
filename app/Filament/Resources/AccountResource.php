<?php

namespace App\Filament\Resources;

use App\Enums\DrCr;
use App\Filament\Resources\AccountResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Account;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-book-open';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.chart_of_accounts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(180),
            TextInput::make('name_hindi')->label(__('m03.name_hindi'))->maxLength(180),
            TextInput::make('code')->label(__('m01.company_code'))->maxLength(40),
            Select::make('group_id')
                ->label(__('m12.account_group'))
                ->relationship('group', 'name')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('opening_balance')->label(__('m03.opening_balance'))->numeric()->default(0)->prefix('Rs.'),
            Select::make('dr_cr')
                ->label(__('m03.dr_cr'))
                ->options(collect(DrCr::cases())->mapWithKeys(fn (DrCr $d) => [$d->value => $d->label()])->all())
                ->default(DrCr::DR->value)
                ->required(),
            Toggle::make('is_bank')->label(__('m12.is_bank'))->default(false),
            Toggle::make('is_cash')->label(__('m12.is_cash'))->default(false),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['group', 'party']))
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable(['name', 'name_hindi', 'code'])->sortable()->description(fn (Account $r) => $r->name_hindi),
                TextColumn::make('group.name')->label(__('m12.account_group'))->sortable(),
                TextColumn::make('opening_balance')
                    ->label(__('m03.opening_balance'))
                    ->state(fn (Account $r): string => 'Rs. ' . money($r->opening_balance) . ' ' . strtoupper($r->dr_cr instanceof DrCr ? $r->dr_cr->value : (string) $r->dr_cr)),
                IconColumn::make('is_system')->label(__('m12.system'))->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('group_id')->label(__('m12.account_group'))->relationship('group', 'name'),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Account $record): bool => ! $record->is_system),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAccounts::route('/')];
    }
}
