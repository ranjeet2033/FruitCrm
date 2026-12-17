<?php

namespace App\Filament\Resources;

use App\Enums\SettingGroup;
use App\Filament\Resources\CompanySettingResource\Pages;
use App\Models\CompanySetting;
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

class CompanySettingResource extends Resource
{
    protected static ?string $model = CompanySetting::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 99;

    protected static bool $shouldRegisterNavigation = false;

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
                        ])
                        ->required()
                        ->default(SettingGroup::GENERAL->value),
                    TextInput::make('key')->required()->maxLength(100),
                    TextInput::make('value')->required(),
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
                TextColumn::make('value')->searchable(),
                TextColumn::make('label'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanySettings::route('/'),
            'create' => Pages\CreateCompanySetting::route('/create'),
            'edit' => Pages\EditCompanySetting::route('/{record}/edit'),
        ];
    }
}
