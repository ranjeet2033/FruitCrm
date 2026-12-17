<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AreaResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Area;
use App\Models\MandiRoute;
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

class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.areas');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.area_name'))->required()->maxLength(120),
            Select::make('route_id')
                ->label(__('m03.route'))
                ->relationship('route', 'name')
                ->searchable()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')->label(__('m03.route_name'))->required()->maxLength(120),
                ])
                ->createOptionUsing(function (array $data): int {
                    $data['company_id'] = MasterResourceActions::companyId();
                    $data['is_active'] = true;

                    return MandiRoute::create($data)->getKey();
                }),
            Select::make('collection_day')
                ->label(__('m03.collection_day'))
                ->options([
                    'Daily' => 'Daily',
                    'Monday' => 'Monday',
                    'Tuesday' => 'Tuesday',
                    'Wednesday' => 'Wednesday',
                    'Thursday' => 'Thursday',
                    'Friday' => 'Friday',
                    'Saturday' => 'Saturday',
                    'Sunday' => 'Sunday',
                ])
                ->nullable(),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('route'))
            ->columns([
                TextColumn::make('name')->label(__('m03.area_name'))->searchable()->sortable(),
                TextColumn::make('route.name')->label(__('m03.route'))->default('-')->sortable(),
                TextColumn::make('collection_day')->label(__('m03.collection_day'))->default('-'),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('route_id')->label(__('m03.route'))->relationship('route', 'name'),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAreas::route('/')];
    }
}
