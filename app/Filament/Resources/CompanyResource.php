<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 2;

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
            Section::make(__('m01.company_basic_info'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label(__('m01.company_name'))->required()->maxLength(255),
                    TextInput::make('name_hi')->label(__('m01.company_name_hi'))->maxLength(255),
                    TextInput::make('owner_name')->label(__('m01.owner_name'))->maxLength(255),
                    TextInput::make('code')->label(__('m01.company_code'))->required()->maxLength(20)->unique(ignoreRecord: true),
                    TextInput::make('mobile')->label(__('m01.mobile'))->maxLength(20),
                    TextInput::make('email')->label(__('auth.email'))->email()->maxLength(255),
                    TextInput::make('gstin')->label(__('m01.gstin'))->maxLength(20),
                    TextInput::make('pan')->label(__('m01.pan'))->maxLength(20),
                    TextInput::make('mandi_licence_no')->label(__('m01.mandi_licence_no'))->maxLength(50),
                    DatePicker::make('mandi_licence_expiry')->label(__('m01.mandi_licence_expiry'))->displayFormat('d-m-Y'),
                    TextInput::make('currency')->label(__('m01.currency'))->default('INR')->maxLength(10),
                    Toggle::make('is_active')->label(__('app.active'))->default(true),
                ]),
            Section::make(__('m01.address_details'))
                ->columns(3)
                ->schema([
                    Textarea::make('address')->label(__('m01.address'))->columnSpanFull(),
                    TextInput::make('city')->label(__('m01.city'))->maxLength(100),
                    TextInput::make('state')->label(__('m01.state'))->maxLength(100),
                    TextInput::make('pincode')->label(__('m01.pincode'))->maxLength(12),
                ]),
            Section::make(__('m01.bank_and_rates'))
                ->columns(2)
                ->schema([
                    TextInput::make('bank_name')->label(__('m01.bank_name'))->maxLength(150),
                    TextInput::make('bank_account_no')->label(__('m01.bank_account_no'))->maxLength(50),
                    TextInput::make('bank_ifsc')->label(__('m01.bank_ifsc'))->maxLength(20),
                    TextInput::make('bank_branch')->label(__('m01.bank_branch'))->maxLength(150),
                    TextInput::make('default_commission_rate')->numeric()->default(0)->suffix('%'),
                    TextInput::make('default_mandi_fee_rate')->numeric()->default(0)->suffix('%'),
                ]),
            Section::make(__('m01.branding_uploads'))
                ->columns(2)
                ->schema([
                    FileUpload::make('logo')
                        ->label(__('m01.logo'))
                        ->disk('public')
                        ->directory('company/logos')
                        ->image()
                        ->maxSize(2048),
                    FileUpload::make('signature')
                        ->label(__('m01.signature'))
                        ->disk('public')
                        ->directory('company/signatures')
                        ->image()
                        ->maxSize(2048),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo')->disk('public')->circular()->label(__('m01.logo')),
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('owner_name')->label(__('m01.owner_name'))->searchable(),
                TextColumn::make('mobile')->label(__('m01.mobile')),
                TextColumn::make('mandi_licence_expiry')->label(__('m01.mandi_licence_expiry'))->date('d-m-Y'),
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
