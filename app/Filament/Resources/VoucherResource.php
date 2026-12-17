<?php

namespace App\Filament\Resources;

use App\Enums\VoucherStatus;
use App\Enums\VoucherType;
use App\Filament\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use App\Services\PostingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.vouchers');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lines.account', 'lines.party']))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('m12.date'))->date('d-m-Y')->sortable(),
                TextColumn::make('voucher_no')->label(__('m12.voucher_no'))->searchable()->sortable(),
                TextColumn::make('type')->label(__('m03.type'))->badge(),
                TextColumn::make('narration')->label(__('m12.narration'))->limit(45)->searchable(),
                TextColumn::make('total_debit')->label(__('m12.debit'))->state(fn (Voucher $r) => 'Rs. ' . money($r->total_debit)),
                TextColumn::make('total_credit')->label(__('m12.credit'))->state(fn (Voucher $r) => 'Rs. ' . money($r->total_credit)),
                TextColumn::make('status')
                    ->label(__('m02.status'))
                    ->badge()
                    ->color(fn ($state): string => $state === VoucherStatus::POSTED ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(VoucherType::cases())->mapWithKeys(fn (VoucherType $t) => [$t->value => $t->label()])->all()),
                SelectFilter::make('status')
                    ->options(collect(VoucherStatus::cases())->mapWithKeys(fn (VoucherStatus $s) => [$s->value => $s->label()])->all()),
                Filter::make('date')
                    ->schema([
                        DatePicker::make('from')->label(__('m02.from_date'))->displayFormat('d-m-Y'),
                        DatePicker::make('until')->label(__('m02.until_date'))->displayFormat('d-m-Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '>=', $d))
                            ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('date', '<=', $d));
                    }),
            ])
            ->recordActions([
                Action::make('viewLines')
                    ->label(__('m12.view_lines'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (Voucher $record): string => $record->voucher_no)
                    ->modalContent(fn (Voucher $record) => view('filament.voucher-detail', ['voucher' => $record]))
                    ->modalSubmitAction(false),
                Action::make('cancelVoucher')
                    ->label(__('m12.cancel_voucher'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Voucher $record): bool => $record->status === VoucherStatus::POSTED)
                    ->schema([
                        TextInput::make('reason')->label(__('m12.cancellation_reason'))->required()->maxLength(255),
                    ])
                    ->requiresConfirmation()
                    ->action(function (Voucher $record, array $data): void {
                        $reversal = app(PostingService::class)->cancel($record, (string) $data['reason']);
                        Notification::make()
                            ->title(__('m12.voucher_cancelled_msg', ['reversal' => $reversal->voucher_no]))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListVouchers::route('/')];
    }
}
