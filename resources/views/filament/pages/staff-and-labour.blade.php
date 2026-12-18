<x-filament-panels::page>
    <div class="space-y-4 text-[15px]">
        <div class="flex flex-wrap gap-2">
            @foreach(['payroll' => 'Payroll & Attendance', 'employees' => 'Employees & Advances', 'labour' => 'Hamal / Labour', 'incentives' => 'Incentives'] as $tab => $label)
                <button type="button" wire:click="$set('activeTab', '{{ $tab }}')" class="px-4 py-2 rounded-xl font-bold text-sm {{ $activeTab === $tab ? 'bg-primary-600 text-white' : 'bg-white dark:bg-gray-900 border' }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800 space-y-4 overflow-x-auto">
            @if($activeTab === 'payroll')
                <div class="flex flex-wrap gap-3 items-end">
                    <input type="number" wire:model="year" class="w-24 rounded-lg border-gray-300 dark:bg-gray-800">
                    <input type="number" wire:model="month" class="w-20 rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="generatePayroll" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Generate Payroll</button>
                    <input type="date" wire:model="attendanceDate" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="markAllPresent" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold">Mark All Present</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Emp</th><th class="p-2 text-right">Present / Absent</th><th class="p-2 text-right">Gross</th><th class="p-2 text-right">Adv Rec</th><th class="p-2 text-right">Net</th><th class="p-2">Status</th><th class="p-2"></th></tr></thead>
                    <tbody>
                        @foreach($runs as $r)
                            <tr class="border-t">
                                <td class="p-2 font-bold">{{ $r->employee?->name }}</td>
                                <td class="p-2 text-right">{{ $r->present_days }} / {{ $r->absent_days }}</td>
                                <td class="p-2 text-right">Rs. {{ money($r->gross_salary) }}</td>
                                <td class="p-2 text-right">Rs. {{ money($r->advance_recovery) }}</td>
                                <td class="p-2 text-right font-extrabold">Rs. {{ money($r->net_salary) }}</td>
                                <td class="p-2">{{ $r->status }}</td>
                                <td class="p-2 text-right space-x-2 text-xs">
                                    @if($r->status !== 'paid')<button type="button" wire:click="payPayroll({{ $r->id }})" class="text-emerald-600 font-bold underline">Pay</button>@endif
                                    <a href="{{ route('payroll.payslip.pdf', $r) }}" target="_blank" class="underline font-bold">Payslip PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($activeTab === 'employees')
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                    <input type="text" wire:model="empCode" placeholder="Code" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <input type="text" wire:model="empName" placeholder="Employee Name" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <select wire:model="empSalaryType" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="monthly">Monthly</option><option value="daily">Daily</option></select>
                    <input type="number" step="0.01" wire:model="empBasicSalary" placeholder="Salary / Rate" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="createEmployee" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Add Employee</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t">
                    <select wire:model="advEmpId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Staff Advance --</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" wire:model="advAmount" placeholder="Advance Rs." class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="giveAdvance" class="px-4 py-2 rounded-lg bg-amber-600 text-white font-bold">Give Advance</button>
                </div>
            @elseif($activeTab === 'labour')
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                    <select wire:model="labourId" class="rounded-lg border-gray-300 dark:bg-gray-800"><option value="">-- Hamal / Gang --</option>@foreach($labours as $lb)<option value="{{ $lb->id }}">{{ $lb->name }} (Rs. {{ $lb->rate_per_crate }}/cr)</option>@endforeach</select>
                    <input type="number" step="1" wire:model="labourCrates" placeholder="Crates" class="rounded-lg border-gray-300 dark:bg-gray-800 text-right">
                    <button type="button" wire:click="addLabourWork" class="px-4 py-2 rounded-lg bg-primary-600 text-white font-bold">Log Crates</button>
                    <input type="date" wire:model="labourFrom" class="rounded-lg border-gray-300 dark:bg-gray-800">
                    <button type="button" wire:click="settleLabour" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-bold">Settle Week</button>
                </div>
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Date</th><th class="p-2">Hamal</th><th class="p-2 text-right">Crates</th><th class="p-2 text-right">Amount</th><th class="p-2">Settled</th></tr></thead>
                    <tbody>@foreach($labourLogs as $ll)<tr class="border-t"><td class="p-2">{{ dmy($ll->date) }}</td><td class="p-2">{{ $ll->labour?->name }}</td><td class="p-2 text-right">{{ number_format((float)$ll->crates_count, 0) }}</td><td class="p-2 text-right">Rs. {{ money($ll->amount) }}</td><td class="p-2">{{ $ll->is_settled ? 'Yes' : 'No' }}</td></tr>@endforeach</tbody>
                </table>
            @else
                <table class="w-full text-sm">
                    <thead><tr class="bg-gray-50 dark:bg-gray-800 text-left text-xs uppercase"><th class="p-2">Agent</th><th class="p-2">Basis</th><th class="p-2 text-right">%</th><th class="p-2 text-right">Base Amount</th><th class="p-2 text-right">Incentive</th></tr></thead>
                    <tbody>@foreach($incentives as $inc)<tr class="border-t"><td class="p-2 font-bold">{{ $inc['agent'] }}</td><td class="p-2">{{ $inc['basis'] }}</td><td class="p-2 text-right">{{ $inc['percent'] }}%</td><td class="p-2 text-right">Rs. {{ money($inc['base_amount']) }}</td><td class="p-2 text-right font-bold">Rs. {{ money($inc['incentive_amount']) }}</td></tr>@endforeach</tbody>
                </table>
            @endif
        </div>
    </div>
</x-filament-panels::page>
