<?php

namespace App\Filament\Resources;

use App\Enums\SalesmanType;
use App\Filament\Resources\SalesmanResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Salesman;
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

class SalesmanResource extends Resource
{
    protected static ?string $model = Salesman::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.salesmen_brokers');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(150),
            TextInput::make('mobile')->label(__('m03.mobile'))->tel()->maxLength(20),
            Select::make('type')
                ->label(__('m03.type'))
                ->options(collect(SalesmanType::cases())->mapWithKeys(fn (SalesmanType $s) => [$s->value => $s->label()])->all())
                ->default(SalesmanType::SALESMAN->value)
                ->required(),
            TextInput::make('commission_percent')->label(__('m03.commission_percent'))->numeric()->default(0)->suffix('%'),
            Select::make('user_id')->label(__('m03.linked_user'))->relationship('user', 'name')->searchable()->preload()->nullable(),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('commission_percent')->suffix('%'),
                TextColumn::make('user.name')->label(__('m03.linked_user'))->default('-'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSalesmen::route('/')];
    }
}
