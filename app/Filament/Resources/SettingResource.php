<?php

namespace App\Filament\Resources;

use App\Enums\SettingGroup;
use App\Filament\Resources\SettingResource\Pages;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('menu.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('menu.settings'))
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->relationship('company', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Select::make('branch_id')
                        ->relationship('branch', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('group')
                        ->options([
                            SettingGroup::GENERAL->value => 'General',
                            SettingGroup::COMMISSION->value => 'Commission',
                            SettingGroup::MANDI_FEE->value => 'Mandi Fee',
                            SettingGroup::TAX->value => 'Tax',
                            SettingGroup::SECURITY->value => 'Security',
                        ])
                        ->required()
                        ->default(SettingGroup::GENERAL->value),
                    TextInput::make('key')->required()->maxLength(120),
                    TextInput::make('value')
                        ->label('Value')
                        ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state) : (string) $state)
                        ->dehydrateStateUsing(function ($state): mixed {
                            if (is_string($state)) {
                                $decoded = json_decode($state, true);
                                if (json_last_error() === JSON_ERROR_NONE) {
                                    return $decoded;
                                }
                            }

                            return $state;
                        })
                        ->required(),
                    TextInput::make('label')->maxLength(150),
                    TextInput::make('label_hi')->maxLength(150),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label(__('app.company')),
                TextColumn::make('group')->badge(),
                TextColumn::make('key')->searchable()->sortable(),
                TextColumn::make('value')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state) : (string) $state)
                    ->searchable(),
                TextColumn::make('label'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'create' => Pages\CreateSetting::route('/create'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }
}
