<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DateLockResource\Pages;
use App\Models\DateLock;
use App\Services\DateLockService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DateLockResource extends Resource
{
    protected static ?string $model = DateLock::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m01.date_lock');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('m01.date_lock'))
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
                    Select::make('financial_year_id')
                        ->relationship('financialYear', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    DatePicker::make('locked_till_date')
                        ->label(__('m01.locked_till_date'))
                        ->helperText(__('m01.locked_till_help'))
                        ->required()
                        ->displayFormat('d-m-Y'),
                    DatePicker::make('lock_date')
                        ->label(__('m01.exact_lock_date'))
                        ->displayFormat('d-m-Y'),
                    TextInput::make('reason')->maxLength(255),
                    Toggle::make('is_locked')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label(__('app.company')),
                TextColumn::make('branch.name')->label(__('app.branch'))->default('-'),
                TextColumn::make('locked_till_date')->label(__('m01.locked_till_date'))->date('d-m-Y')->sortable(),
                TextColumn::make('lock_date')->label(__('m01.exact_lock_date'))->date('d-m-Y')->sortable(),
                TextColumn::make('reason')->searchable(),
                IconColumn::make('is_locked')->boolean(),
            ])
            ->recordActions([
                Action::make('unlock')
                    ->label(__('m01.unlock'))
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->visible(fn (DateLock $record): bool => $record->is_locked)
                    ->requiresConfirmation()
                    ->action(function (DateLock $record): void {
                        app(DateLockService::class)->unlock($record);
                        Notification::make()->title(__('m01.date_unlocked'))->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDateLocks::route('/'),
            'create' => Pages\CreateDateLock::route('/create'),
            'edit' => Pages\EditDateLock::route('/{record}/edit'),
        ];
    }
}
