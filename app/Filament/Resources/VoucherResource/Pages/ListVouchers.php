<?php

namespace App\Filament\Resources\VoucherResource\Pages;

use App\Filament\Pages\VoucherEntryPage;
use App\Filament\Resources\VoucherResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListVouchers extends ListRecords
{
    protected static string $resource = VoucherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newVoucher')
                ->label(__('m12.new_voucher'))
                ->icon('heroicon-o-plus-circle')
                ->url(fn (): string => VoucherEntryPage::getUrl()),
        ];
    }
}
