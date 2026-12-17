<?php

namespace App\Filament\Pages;

use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Party;
use App\Services\PostingService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class VoucherEntryPage extends Page
{
    protected string $view = 'filament.pages.voucher-entry';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?int $navigationSort = 3;

    public string $type = 'receipt';

    public string $date = '';

    public string $narration = '';

    /**
     * @var list<array<string, mixed>>
     */
    public array $lines = [];

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.voucher_entry');
    }

    public function getTitle(): string
    {
        return __('m12.voucher_entry');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('accounts.create') || $user->can('accounts.manage'));
    }

    public function mount(): void
    {
        $this->date = now()->format('Y-m-d');
        $this->resetLines();
    }

    public function resetLines(): void
    {
        $this->lines = [
            ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
            ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
        ];
    }

    public function addLine(): void
    {
        $this->lines[] = ['account_id' => '', 'party_id' => '', 'bill_no' => '', 'debit' => '', 'credit' => '', 'narration' => ''];
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) <= 2) {
            return;
        }
        array_splice($this->lines, $index, 1);
    }

    public function getTotalDebitProperty(): string
    {
        $sum = '0.00';
        foreach ($this->lines as $line) {
            $sum = bcadd($sum, number_format((float) ($line['debit'] ?: 0), 2, '.', ''), 2);
        }

        return $sum;
    }

    public function getTotalCreditProperty(): string
    {
        $sum = '0.00';
        foreach ($this->lines as $line) {
            $sum = bcadd($sum, number_format((float) ($line['credit'] ?: 0), 2, '.', ''), 2);
        }

        return $sum;
    }

    public function saveVoucher(PostingService $postingService): void
    {
        try {
            $payloadLines = [];
            foreach ($this->lines as $line) {
                if (empty($line['account_id'])) {
                    continue;
                }
                $payloadLines[] = [
                    'account_id' => (int) $line['account_id'],
                    'party_id' => ! empty($line['party_id']) ? (int) $line['party_id'] : null,
                    'bill_no' => ! empty($line['bill_no']) ? trim((string) $line['bill_no']) : null,
                    'debit' => (float) ($line['debit'] ?: 0),
                    'credit' => (float) ($line['credit'] ?: 0),
                    'narration' => $line['narration'] ?: null,
                ];
            }

            $voucher = $postingService->post(
                $payloadLines,
                VoucherType::from($this->type),
                $this->date,
                $this->narration ?: null
            );

            Notification::make()
                ->title(__('m12.voucher_posted_msg', ['no' => $voucher->voucher_no]))
                ->success()
                ->send();

            $this->narration = '';
            $this->resetLines();
        } catch (ValidationException|\Throwable $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getAccountsProperty()
    {
        return Account::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getPartiesProperty()
    {
        return Party::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']);
    }

    public function getManualTypesProperty(): array
    {
        return VoucherType::manualTypes();
    }
}
