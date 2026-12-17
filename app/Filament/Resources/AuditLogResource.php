<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m02.audit_logs');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('m02.when'))
                    ->dateTime('d-m-Y H:i:s')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label(__('m02.who'))
                    ->default('System')
                    ->searchable(),
                TextColumn::make('log_name')
                    ->label(__('m02.module'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('event')
                    ->label(__('m02.action'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('old_values_preview')
                    ->label(__('m02.old_value'))
                    ->state(function (Activity $record): string {
                        $old = $record->properties->get('old', []);

                        return empty($old) ? '-' : json_encode($old, JSON_UNESCAPED_UNICODE);
                    })
                    ->limit(50)
                    ->wrap(),
                TextColumn::make('new_values_preview')
                    ->label(__('m02.new_value'))
                    ->state(function (Activity $record): string {
                        $new = $record->properties->get('attributes', []);

                        return empty($new) ? ($record->description ?: '-') : json_encode($new, JSON_UNESCAPED_UNICODE);
                    })
                    ->limit(50)
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('causer_id')
                    ->label(__('m02.who'))
                    ->options(fn () => User::query()->pluck('name', 'id')->all()),
                SelectFilter::make('log_name')
                    ->label(__('m02.module'))
                    ->options(fn () => Activity::query()->distinct()->pluck('log_name', 'log_name')->filter()->all()),
                SelectFilter::make('event')
                    ->label(__('m02.action'))
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                        'locked' => 'Locked',
                        'unlocked' => 'Unlocked',
                        'password_reset' => 'Password Reset',
                    ]),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label(__('m02.from_date'))->displayFormat('d-m-Y'),
                        DatePicker::make('until')->label(__('m02.until_date'))->displayFormat('d-m-Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('inspect')
                    ->label(__('m02.view_diff'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(__('m02.audit_log_details'))
                    ->modalContent(fn (Activity $record) => view('filament.audit-log-detail', ['record' => $record]))
                    ->modalSubmitAction(false),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }
}
