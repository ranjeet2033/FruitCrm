<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ __('m17_m18.staff_and_labour') }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Attendance, monthly payroll, staff advances, hamal/labour work logs, and agent incentives.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('masters.simple', ['type' => 'labours']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-sm font-semibold transition">
                <span>Hamal / Labour Master</span>
            </a>
        </div>
    </div>

    {{-- Error Banner --}}
    @if ($errors->any())
        <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-xl p-4 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
        @foreach(['payroll' => 'Payroll & Attendance', 'employees' => 'Employees & Advances', 'labour' => 'Hamal / Labour', 'incentives' => 'Incentives'] as $k => $lbl)
            <button type="button" wire:click="$set('activeTab', '{{ $k }}')"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeTab === $k ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                {{ $lbl }}
            </button>
        @endforeach
    </div>

    {{-- Tab 1: Payroll & Attendance --}}
    @if($activeTab === 'payroll')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Year</label>
                    <input type="number" wire:model.live="year" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="Year" />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Month (1-12)</label>
                    <input type="number" min="1" max="12" wire:model.live="month" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="Month" />
                </div>
                <div>
                    <button type="button" wire:click="generatePayroll" wire:loading.attr="disabled"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                        Generate Payroll
                    </button>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Attendance Date</label>
                    <input type="date" wire:model="attendanceDate" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div class="sm:col-span-2 lg:col-span-2">
                    <button type="button" wire:click="markAllPresent" wire:loading.attr="disabled"
                            class="w-full px-4 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                        Mark All Present Today
                    </button>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Employee</th>
                            <th class="px-4 py-3 font-semibold text-right">Present</th>
                            <th class="px-4 py-3 font-semibold text-right">Absent</th>
                            <th class="px-4 py-3 font-semibold text-right">Gross</th>
                            <th class="px-4 py-3 font-semibold text-right">Advance Ded.</th>
                            <th class="px-4 py-3 font-semibold text-right">Net Payable</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($runs as $r)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $r->employee?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">{{ $r->present_days }}</td>
                                <td class="px-4 py-3 text-right">{{ $r->absent_days }}</td>
                                <td class="px-4 py-3 text-right">Rs. {{ number_format((float) $r->gross_salary, 2) }}</td>
                                <td class="px-4 py-3 text-right text-amber-600 dark:text-amber-400">Rs. {{ number_format((float) $r->advance_recovery, 2) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-slate-100">Rs. {{ number_format((float) $r->net_salary, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $r->status === 'paid' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                        {{ ucfirst($r->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($r->status !== 'paid')
                                            <button type="button"
                                                    wire:click="payPayroll({{ $r->id }})"
                                                    wire:confirm="Pay salary of Rs. {{ number_format((float) $r->net_salary, 2) }} to {{ $r->employee?->name }}?"
                                                    wire:loading.attr="disabled"
                                                    class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition">
                                                Pay
                                            </button>
                                        @endif
                                        <a href="{{ route('payroll.payslip.pdf', $r) }}" target="_blank"
                                           class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition">
                                            Payslip PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No payroll runs found for {{ $month }}/{{ $year }}. Click <strong>Generate Payroll</strong> to compute monthly salaries.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($runs->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $runs->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Tab 2: Employees & Advances --}}
    @if($activeTab === 'employees')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Add Employee --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Add Employee</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Emp Code (Optional)</label>
                        <input type="text" wire:model="empCode" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="e.g. EMP-101" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Full Name *</label>
                        <input type="text" wire:model="empName" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="Employee Name" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Salary Type</label>
                        <select wire:model="empSalaryType" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                            <option value="monthly">Monthly Salary</option>
                            <option value="daily">Daily Wage</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Basic Salary / Daily Rate (Rs.)</label>
                        <input type="number" step="0.01" wire:model="empBasicSalary" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="15000.00" />
                    </div>
                </div>
                <button type="button" wire:click="createEmployee" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                    Save Employee
                </button>
            </div>

            {{-- Give Staff Advance --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Give Staff Advance</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Select Employee *</label>
                        <select wire:model="advEmpId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                            <option value="">-- Select Employee --</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}">{{ $e->emp_code }} - {{ $e->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Advance Amount (Rs.) *</label>
                        <input type="number" step="0.01" wire:model="advAmount" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="0.00" />
                    </div>
                </div>
                <button type="button" wire:click="giveAdvance" wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                    Pay Advance
                </button>
            </div>
        </div>

        {{-- Employees List --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Active Employees ({{ $employees->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Code</th>
                            <th class="px-4 py-3 font-semibold">Name</th>
                            <th class="px-4 py-3 font-semibold">Salary Type</th>
                            <th class="px-4 py-3 font-semibold text-right">Basic / Daily Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($employees as $emp)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">{{ $emp->emp_code }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $emp->name }}</td>
                                <td class="px-4 py-3 capitalize">{{ $emp->salary_type }}</td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    Rs. {{ number_format((float) ($emp->salary_type === 'daily' ? $emp->daily_rate : $emp->basic_salary), 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No active employees added yet. Use the form above to add your first employee.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tab 3: Hamal / Labour --}}
    @if($activeTab === 'labour')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Hamal / Labour *</label>
                    <select wire:model="labourId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm">
                        <option value="">-- Select Labour --</option>
                        @foreach($labours as $l)
                            <option value="{{ $l->id }}">{{ $l->name }} (Rs. {{ number_format((float) $l->rate_per_crate, 2) }}/crate)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Crates Count</label>
                    <input type="number" step="0.01" wire:model="labourCrates" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" placeholder="Crates" />
                </div>
                <div>
                    <button type="button" wire:click="addLabourWork" wire:loading.attr="disabled"
                            class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                        Log Work
                    </button>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Settle From</label>
                    <input type="date" wire:model="labourFrom" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Settle To</label>
                    <input type="date" wire:model="labourTo" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2.5 text-sm" />
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="button"
                        wire:click="settleLabour"
                        wire:confirm="Settle all unsettled labour work between {{ $labourFrom }} and {{ $labourTo }}?"
                        wire:loading.attr="disabled"
                        class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded-xl text-sm font-semibold transition">
                    Settle Weekly Labour
                </button>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Date</th>
                            <th class="px-4 py-3 font-semibold">Labour</th>
                            <th class="px-4 py-3 font-semibold text-right">Crates</th>
                            <th class="px-4 py-3 font-semibold text-right">Amount</th>
                            <th class="px-4 py-3 font-semibold">Settled</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($labourLogs as $log)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3">{{ \Carbon\Carbon::parse($log->date)->format('d-m-Y') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $log->labour?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">{{ $log->crates_count }}</td>
                                <td class="px-4 py-3 text-right font-semibold">Rs. {{ number_format((float) $log->amount, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $log->is_settled ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' }}">
                                        {{ $log->is_settled ? 'Yes' : 'No' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No labour work logs recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($labourLogs->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $labourLogs->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Tab 4: Incentives --}}
    @if($activeTab === 'incentives')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Monthly Agent Incentives ({{ $month }}/{{ $year }})</h3>
                <div class="flex items-center gap-2">
                    <input type="number" wire:model.live="year" class="w-24 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-sm" />
                    <input type="number" min="1" max="12" wire:model.live="month" class="w-20 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-sm" />
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Agent / Salesman</th>
                            <th class="px-4 py-3 font-semibold">Basis</th>
                            <th class="px-4 py-3 font-semibold text-right">%</th>
                            <th class="px-4 py-3 font-semibold text-right">Base Amount</th>
                            <th class="px-4 py-3 font-semibold text-right">Incentive Earned</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-200">
                        @forelse($incentives as $inc)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $inc['agent']->name }}</td>
                                <td class="px-4 py-3 capitalize">{{ $inc['basis'] }}</td>
                                <td class="px-4 py-3 text-right">{{ $inc['percent'] }}%</td>
                                <td class="px-4 py-3 text-right">Rs. {{ number_format((float) $inc['base_amount'], 2) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400">Rs. {{ number_format((float) $inc['incentive_amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No agent incentives recorded for {{ $month }}/{{ $year }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
