<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.company');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('app.company'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('name_hi')->maxLength(255),
                    TextInput::make('code')->required()->maxLength(20)->unique(ignoreRecord: true),
                    TextInput::make('phone')->maxLength(20),
                    TextInput::make('gstin')->maxLength(20),
                    TextInput::make('mandi_license_no')->maxLength(50),
                    TextInput::make('default_commission_rate')->numeric()->default(0)->suffix('%'),
                    TextInput::make('default_mandi_fee_rate')->numeric()->default(0)->suffix('%'),
                    Textarea::make('address')->columnSpanFull(),
                    Toggle::make('is_active')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('name_hi')->searchable(),
                TextColumn::make('default_commission_rate')->suffix('%'),
                TextColumn::make('default_mandi_fee_rate')->suffix('%'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}
