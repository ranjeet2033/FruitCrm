<?php

namespace App\Livewire\Pages;

use App\Exports\ArrayExport;
use App\Services\AccountingReportService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.app')]
class DayBookReportPage extends Component
{
    use WithPagination;

    protected string $view = 'livewire.pages.day-book-report';

    #[Url]
    public string $book = 'day'; // day | cash | bank

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public static function getNavigationGroup(): ?string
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

    public function updatedBook(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function getDataProperty(): array
    {
        $service = app(AccountingReportService::class);
        $needle = mb_strtolower(trim($this->search));

        if ($this->book === 'cash' || $this->book === 'bank') {
            $payload = $this->book === 'cash'
                ? $service->cashBook($this->fromDate, $this->toDate)
                : $service->bankBook($this->fromDate, $this->toDate);

            $entries = collect($payload['entries'] ?? []);
            if ($needle !== '') {
                $entries = $entries->filter(fn (array $e): bool => str_contains(mb_strtolower((string) ($e['voucher_no'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($e['narration'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($e['type'] ?? '')), $needle))->values();
            }

            $debitTotal = '0.00';
            $creditTotal = '0.00';
            foreach ($entries as $e) {
                $debitTotal = bcadd($debitTotal, number_format((float) ($e['debit'] ?? 0), 2, '.', ''), 2);
                $creditTotal = bcadd($creditTotal, number_format((float) ($e['credit'] ?? 0), 2, '.', ''), 2);
            }

            return [
                'kind' => 'ledger',
                'payload' => $payload,
                'rows' => $this->paginateCollection($entries, 25),
                'totals' => ['debit' => $debitTotal, 'credit' => $creditTotal],
            ];
        }

        $dayRows = collect($service->dayBook($this->fromDate, $this->toDate));
        if ($needle !== '') {
            $dayRows = $dayRows->filter(fn ($v): bool => str_contains(mb_strtolower((string) $v->voucher_no), $needle)
                || str_contains(mb_strtolower((string) ($v->narration ?? '')), $needle)
                || str_contains(mb_strtolower((string) ($v->type?->label() ?? '')), $needle))->values();
        }

        $debitTotal = '0.00';
        $creditTotal = '0.00';
        foreach ($dayRows as $v) {
            $debitTotal = bcadd($debitTotal, number_format((float) $v->total_debit, 2, '.', ''), 2);
            $creditTotal = bcadd($creditTotal, number_format((float) $v->total_credit, 2, '.', ''), 2);
        }

        return [
            'kind' => 'day',
            'payload' => $dayRows,
            'rows' => $this->paginateCollection($dayRows, 25),
            'totals' => ['debit' => $debitTotal, 'credit' => $creditTotal],
        ];
    }

    protected function paginateCollection(Collection $items, int $perPage = 25): LengthAwarePaginator
    {
        $page = $this->getPage();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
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
