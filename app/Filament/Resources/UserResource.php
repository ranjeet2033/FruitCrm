<?php

namespace App\Filament\Resources;

use App\Enums\UserLocale;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\UserSecurityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 8;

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
                        ->preload()
                        ->required(),
                    Select::make('branch_id')
                        ->label(__('app.branch'))
                        ->relationship('branch', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('roles')
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->preload()
                        ->searchable(),
                    TextInput::make('session_timeout_minutes')
                        ->label(__('m02.session_timeout_minutes'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(1440)
                        ->placeholder('60'),
                    TextInput::make('password')
                        ->password()
                        ->minLength(6)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create'),
                    Toggle::make('must_change_password')
                        ->label(__('m02.must_change_password'))
                        ->default(true),
                    Toggle::make('is_active')
                        ->label(__('app.active'))
                        ->default(true),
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
                TextColumn::make('branch.name')->label(__('app.branch'))->default('-'),
                TextColumn::make('roles.name')->badge(),
                TextColumn::make('locale')->label(__('app.language')),
                TextColumn::make('last_login_at')->label(__('m02.last_login'))->dateTime('d-m-Y H:i')->sortable(),
                IconColumn::make('must_change_password')->label(__('m02.must_change_short'))->boolean(),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('roles')->relationship('roles', 'name'),
                TernaryFilter::make('is_active')->label(__('app.active')),
            ])
            ->recordActions([
                Action::make('resetPassword')
                    ->label(__('m02.reset_password'))
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->schema([
                        TextInput::make('new_password')
                            ->label(__('m02.new_password'))
                            ->password()
                            ->required()
                            ->minLength(6),
                        Toggle::make('force_change')
                            ->label(__('m02.must_change_password'))
                            ->default(true),
                    ])
                    ->action(function (User $record, array $data): void {
                        app(UserSecurityService::class)->resetPassword(
                            $record,
                            (string) $data['new_password'],
                            (bool) ($data['force_change'] ?? true)
                        );
                        Notification::make()->title(__('m02.password_reset_done'))->success()->send();
                    }),
                Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? __('m02.deactivate') : __('m02.activate'))
                    ->icon('heroicon-o-power')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        app(UserSecurityService::class)->toggleActive($record);
                        Notification::make()->title(__('m02.user_status_updated'))->success()->send();
                    }),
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
