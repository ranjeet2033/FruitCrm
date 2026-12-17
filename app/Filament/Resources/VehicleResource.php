<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Transporter;
use App\Models\Vehicle;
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

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.vehicles');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->label(__('m03.vehicle_number'))->required()->maxLength(30),
            TextInput::make('type')->label(__('m03.vehicle_type'))->placeholder('Pickup / Truck / Tempo')->maxLength(60),
            Select::make('transporter_id')
                ->label(__('m03.transporter'))
                ->relationship('transporter', 'name')
                ->searchable()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(160),
                    TextInput::make('mobile')->maxLength(20),
                ])
                ->createOptionUsing(function (array $data): int {
                    $data['company_id'] = MasterResourceActions::companyId();
                    $data['is_active'] = true;

                    return Transporter::create($data)->getKey();
                }),
            TextInput::make('driver_name')->label(__('m03.driver_name'))->maxLength(120),
            TextInput::make('driver_mobile')->label(__('m03.driver_mobile'))->tel()->maxLength(20),
            TextInput::make('owner')->label(__('m03.vehicle_owner'))->maxLength(120),
            TextInput::make('default_freight')->label(__('m03.default_freight'))->numeric()->default(0)->prefix('Rs.'),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('transporter'))
            ->columns([
                TextColumn::make('number')->label(__('m03.vehicle_number'))->searchable()->sortable(),
                TextColumn::make('type')->label(__('m03.vehicle_type')),
                TextColumn::make('transporter.name')->label(__('m03.transporter'))->default('-'),
                TextColumn::make('driver_name')->label(__('m03.driver_name'))->searchable(),
                TextColumn::make('driver_mobile')->label(__('m03.driver_mobile')),
                TextColumn::make('default_freight')->label(__('m03.default_freight'))->state(fn (Vehicle $r) => 'Rs. ' . money($r->default_freight)),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVehicles::route('/')];
    }
}
