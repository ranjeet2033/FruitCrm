<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MandiRouteResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\MandiRoute;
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

class MandiRouteResource extends Resource
{
    protected static ?string $model = MandiRoute::class;

    protected static ?string $slug = 'routes';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-map';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.routes');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.route_name'))->required()->maxLength(120),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('m03.route_name'))->searchable()->sortable(),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([MasterResourceActions::activeFilter()])
            ->recordActions([EditAction::make(), MasterResourceActions::toggleActiveAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMandiRoutes::route('/')];
    }
}
