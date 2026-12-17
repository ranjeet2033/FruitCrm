<?php

namespace App\Filament\Resources;

use App\Enums\FinancialYearStatus;
use App\Filament\Resources\FinancialYearResource\Pages;
use App\Models\FinancialYear;
use App\Services\FinancialYearService;
use BackedEnum;
use Filament\Actions\Action;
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

class FinancialYearResource extends Resource
{
    protected static ?string $model = FinancialYear::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.financial_year');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('app.financial_year'))
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->relationship('company', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    TextInput::make('name')->required()->maxLength(30)->placeholder('2026-27'),
                    DatePicker::make('start_date')->required()->displayFormat('d-m-Y'),
                    DatePicker::make('end_date')->required()->displayFormat('d-m-Y'),
                    Select::make('status')
                        ->options([
                            FinancialYearStatus::OPEN->value => __('app.status_open'),
                            FinancialYearStatus::CLOSED->value => __('app.status_closed'),
                        ])
                        ->required()
                        ->default(FinancialYearStatus::OPEN->value),
                    DatePicker::make('locked_before_date')->displayFormat('d-m-Y'),
                    Toggle::make('is_current')->default(false),
                    Toggle::make('is_locked')->label(__('app.locked'))->default(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label(__('app.company'))->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('start_date')->date('d-m-Y')->sortable(),
                TextColumn::make('end_date')->date('d-m-Y')->sortable(),
                TextColumn::make('locked_before_date')->date('d-m-Y'),
                IconColumn::make('is_current')->boolean(),
                IconColumn::make('is_locked')->label(__('app.locked'))->boolean(),
            ])
            ->recordActions([
                Action::make('switchCurrent')
                    ->label(__('m01.set_current_fy'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (FinancialYear $record): bool => ! $record->is_current)
                    ->requiresConfirmation()
                    ->action(function (FinancialYear $record): void {
                        app(FinancialYearService::class)->switchCurrentYear($record);
                        Notification::make()->title(__('messages.financial_year_switched', ['year' => $record->name]))->success()->send();
                    }),
                Action::make('toggleLock')
                    ->label(fn (FinancialYear $record): string => $record->is_locked ? __('m01.unlock_fy') : __('m01.lock_fy'))
                    ->icon('heroicon-o-lock-closed')
                    ->color(fn (FinancialYear $record): string => $record->is_locked ? 'warning' : 'danger')
                    ->requiresConfirmation()
                    ->action(function (FinancialYear $record): void {
                        $service = app(FinancialYearService::class);
                        if ($record->is_locked) {
                            $service->unlockYear($record);
                        } else {
                            $service->lockYear($record);
                        }
                        Notification::make()->title(__('m01.fy_status_updated'))->success()->send();
                    }),
                Action::make('carryForward')
                    ->label(__('m01.carry_forward'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->schema([
                        Select::make('to_year_id')
                            ->label(__('m01.target_fy'))
                            ->options(fn (FinancialYear $record) => FinancialYear::withoutGlobalScope('company')
                                ->where('company_id', $record->company_id)
                                ->where('id', '!=', $record->id)
                                ->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (FinancialYear $record, array $data): void {
                        $target = FinancialYear::withoutGlobalScope('company')->findOrFail($data['to_year_id']);
                        $result = app(FinancialYearService::class)->carryForwardPlaceholder($record, $target);
                        Notification::make()->title($result['message'])->info()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFinancialYears::route('/'),
            'create' => Pages\CreateFinancialYear::route('/create'),
            'edit' => Pages\EditFinancialYear::route('/{record}/edit'),
        ];
    }
}
