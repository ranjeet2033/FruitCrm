<?php

namespace App\Filament\Resources;

use App\Enums\UserLocale;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('menu.staff');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('menu.staff'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                    TextInput::make('mobile')->maxLength(20),
                    Select::make('locale')
                        ->label(__('app.language'))
                        ->options([
                            UserLocale::EN->value => UserLocale::EN->label(),
                            UserLocale::HI->value => UserLocale::HI->label(),
                        ])
                        ->default(UserLocale::EN->value)
                        ->required(),
                    Select::make('company_id')
                        ->label(__('app.company'))
                        ->relationship('company', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('default_branch_id')
                        ->label(__('app.branch'))
                        ->relationship('defaultBranch', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('roles')
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    TextInput::make('password')
                        ->password()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create'),
                    Toggle::make('is_active')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('roles.name')->badge(),
                TextColumn::make('locale')->label(__('app.language')),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
