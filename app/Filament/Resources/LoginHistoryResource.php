<?php

namespace App\Filament\Resources;

use App\Enums\LoginEventType;
use App\Filament\Resources\LoginHistoryResource\Pages;
use App\Models\LoginHistory;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LoginHistoryResource extends Resource
{
    protected static ?string $model = LoginHistory::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m02.login_history');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('logged_in_at', 'desc')
            ->columns([
                TextColumn::make('logged_in_at')
                    ->label(__('m02.when'))
                    ->dateTime('d-m-Y H:i:s')
                    ->sortable(),
                TextColumn::make('user.name')->label(__('m02.who'))->default('-')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('event')
                    ->label(__('m02.action'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof LoginEventType ? $state->label() : (string) $state),
                TextColumn::make('ip_address')->label('IP'),
                IconColumn::make('is_successful')->label(__('m02.status'))->boolean(),
                TextColumn::make('failure_reason')->label(__('m02.reason'))->default('-'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label(__('m02.who'))
                    ->relationship('user', 'name'),
                SelectFilter::make('event')
                    ->label(__('m02.action'))
                    ->options(collect(LoginEventType::cases())->mapWithKeys(fn (LoginEventType $e) => [$e->value => $e->label()])->all()),
                Filter::make('logged_in_at')
                    ->schema([
                        DatePicker::make('from')->label(__('m02.from_date'))->displayFormat('d-m-Y'),
                        DatePicker::make('until')->label(__('m02.until_date'))->displayFormat('d-m-Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('logged_in_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('logged_in_at', '<=', $date));
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLoginHistories::route('/'),
        ];
    }
}
