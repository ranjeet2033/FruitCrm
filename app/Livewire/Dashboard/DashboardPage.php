<?php

namespace App\Livewire\Dashboard;

use App\Support\TenantContext;
use Livewire\Attributes\On;
use Livewire\Component;

class DashboardPage extends Component
{
    public int|string|null $partyId = null;

    public string $voucherDate = '';

    public string $amount = '123456.50';

    public string $weightKg = '250.500';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sampleParties = [
        [
            'id' => 1,
            'code' => 'FRM-0001',
            'name' => 'Rameshwar Patel (Farmer)',
            'name_hi' => 'रामेश्वर पटेल (किसान)',
            'mobile' => '9826011223',
            'outstanding' => '45250.00',
            'credit_limit' => '100000.00',
        ],
        [
            'id' => 2,
            'code' => 'BUY-0001',
            'name' => 'Mahadev Fruit Mart',
            'name_hi' => 'महादेव फ्रूट मार्ट',
            'mobile' => '9826099887',
            'outstanding' => '123456.50',
            'credit_limit' => '250000.00',
            'last_rate' => '68.00',
        ],
        [
            'id' => 3,
            'code' => 'BUY-0002',
            'name' => 'Kisan Sabzi Bhandar',
            'name_hi' => 'किसान सब्जी भंडार',
            'mobile' => '9425012345',
            'outstanding' => '18500.00',
            'credit_limit' => '150000.00',
            'last_rate' => '42.50',
        ],
    ];

    public function mount(): void
    {
        $this->voucherDate = now()->format('Y-m-d');
    }

    public function savePreview(): void
    {
        $this->validate([
            'voucherDate' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'weightKg' => ['required', 'numeric', 'min:0'],
        ]);

        $this->dispatch(
            'mandi-toast',
            type: 'success',
            message: __('messages.sample_saved', [
                'amount' => money($this->amount, true),
                'weight' => weight($this->weightKg, 3, true),
                'date' => dmy($this->voucherDate),
            ])
        );
    }

    public function resetPreview(): void
    {
        $this->partyId = null;
        $this->voucherDate = now()->format('Y-m-d');
        $this->amount = '0.00';
        $this->weightKg = '0.000';
    }

    #[On('preview-confirmed')]
    public function handleConfirmed(): void
    {
        $this->dispatch('mandi-toast', type: 'info', message: __('messages.sample_confirmed'));
    }

    public function render()
    {
        return view('livewire.dashboard.dashboard-page', [
            'company' => TenantContext::company(),
            'branch' => TenantContext::branch(),
            'financialYear' => TenantContext::financialYear(),
        ]);
    }
}
