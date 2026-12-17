<?php

namespace App\Filament\Resources;

use App\Enums\ChargeAppliesTo;
use App\Enums\ChargeBasis;
use App\Filament\Resources\ChargeMasterResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\ChargeMaster;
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

class ChargeMasterResource extends Resource
{
    protected static ?string $model = ChargeMaster::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-calculator';

    protected static ?int $navigationSort = 15;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.charge_masters');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(120),
            TextInput::make('name_hindi')->label(__('m03.name_hindi'))->maxLength(120),
            Select::make('applies_to')
                ->label(__('m03.applies_to'))
                ->options(collect(ChargeAppliesTo::cases())->mapWithKeys(fn (ChargeAppliesTo $a) => [$a->value => $a->label()])->all())
                ->default(ChargeAppliesTo::BOTH->value)
                ->required(),
            Select::make('basis')
                ->label(__('m03.charge_basis'))
                ->options(collect(ChargeBasis::cases())->mapWithKeys(fn (ChargeBasis $b) => [$b->value => $b->label()])->all())
                ->default(ChargeBasis::PERCENT_OF_AMOUNT->value)
                ->required()
                ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.charge_basis')),
            TextInput::make('value')->label(__('m03.charge_value'))->numeric()->default(0)->required(),
            Toggle::make('default_on')->label(__('m03.default_on'))->default(false),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (ChargeMaster $r) => $r->name_hindi),
                TextColumn::make('applies_to')->label(__('m03.applies_to'))->badge(),
                TextColumn::make('basis')->label(__('m03.charge_basis'))->badge(),
                TextColumn::make('value')->label(__('m03.charge_value'))->numeric(2),
                IconColumn::make('default_on')->label(__('m03.default_on'))->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('applies_to')->options(collect(ChargeAppliesTo::cases())->mapWithKeys(fn (ChargeAppliesTo $a) => [$a->value => $a->label()])->all()),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageChargeMasters::route('/')];
    }
}
