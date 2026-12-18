<?php

namespace App\Livewire\Pages;

use App\Exports\ArrayExport;
use App\Services\AccountingReportService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
#[Layout('layouts.app')]
class DayBookReportPage extends Component
{
    protected string $view = 'livewire.pages.day-book-report';

            #[Url]
    public string $book = 'day'; // day | cash | bank

    public string $fromDate = '';

    public string $toDate = '';

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.day_cash_bank_book');
    }

    public function getTitle(): string
    {
        return __('m12.day_cash_bank_book');
    }

    public function boot(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.view') || $user->can('reports.view'));
    }

    public function mount(): void
    {
        $this->fromDate = now()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function getDataProperty(): array
    {
        $service = app(AccountingReportService::class);

        if ($this->book === 'cash') {
            return ['kind' => 'ledger', 'payload' => $service->cashBook($this->fromDate, $this->toDate)];
        }
        if ($this->book === 'bank') {
            return ['kind' => 'ledger', 'payload' => $service->bankBook($this->fromDate, $this->toDate)];
        }

        return ['kind' => 'day', 'payload' => $service->dayBook($this->fromDate, $this->toDate)];
    }

    public function exportExcel()
    {
        $data = $this->data;
        $rows = [];

        if ($data['kind'] === 'day') {
            foreach ($data['payload'] as $v) {
                $rows[] = [dmy($v->date), $v->voucher_no, $v->type?->label(), $v->narration, $v->total_debit, $v->total_credit, $v->status?->label()];
            }
            $headers = ['Date', 'Voucher No', 'Type', 'Narration', 'Debit', 'Credit', 'Status'];
        } else {
            foreach ($data['payload']['entries'] as $e) {
                $rows[] = [$e['date'], $e['voucher_no'], $e['type'], $e['narration'], $e['debit'], $e['credit'], $e['running_balance']];
            }
            $headers = ['Date', 'Voucher No', 'Type', 'Narration', 'Debit', 'Credit', 'Balance'];
        }

        return Excel::download(new ArrayExport($headers, $rows), $this->book . '_book_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.pages.day-book-report');
    }
}
