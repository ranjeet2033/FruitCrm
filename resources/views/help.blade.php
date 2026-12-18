<x-app-layout :title="__('ui_polish.help_title')">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('ui_polish.help_title') }}</h1>
            <p class="text-slate-600 dark:text-slate-400 mt-1">Simple step-by-step guides for Mandi Owners, Munims, Sale Operators, and Collection Agents.</p>
        </div>

        {{-- Keyboard Shortcuts Cheat Sheet --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-3">{{ __('ui_polish.shortcuts_title') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Enter</kbd> — Next field / Add row</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F2</kbd> — Save &amp; Print</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F3</kbd> — New Entry / Bill</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F4</kbd> — Search Party / Customer</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">F5</kbd> — Hold Bill</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Esc</kbd> — Cancel / Close modal</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">Ctrl + K</kbd> — Global Search</div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800"><kbd class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold">?</kbd> — Open Shortcuts Help</div>
            </div>
        </div>

        {{-- 10 How-To Guides --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @php
                $guides = [
                    ['1. Company & Financial Year Setup', 'Open Admin → Company & Financial Years to set your Mandi Licence, GSTIN, UPI ID, and active financial year.'],
                    ['2. Adding Items & Parties (Farmers/Buyers)', 'Go to Admin → Items / Parties. Use mobile numbers to avoid duplicates and set opening balances.'],
                    ['3. Gate Inward / Vehicle Challan', 'Open Inward → Create Challan. Pick vehicle, add supplier + item + crates + gross weight. Saving auto-creates Lots.'],
                    ['4. Fast Keyboard Sale Entry & Auction', 'Open Sales → Quick Sale. Press F4 to pick customer, select lot/item, enter weight & rate, press F2 to Save & Print.'],
                    ['5. Supplier Patti & Adjustments', 'Open Admin → Patti Manager. Choose supplier & date/lot range, review commission & charges, then Finalise & Pay.'],
                    ['6. Ugrahi (Collection) & Bill Settlement', 'Open Collection → Fast Receipt. Pick customer, enter received cash/UPI/cheque; oldest bills settle automatically.'],
                    ['7. Crate Ledger & Lost Crate Recovery', 'Crates issued in Sales and received in Challans update each party’s crate balance automatically.'],
                    ['8. Retail Counter POS & Daily Rate Board', 'Set today’s prices in Admin → Retail Shop & Rates, then use /pos for touch/barcode counter billing and X/Z shift reports.'],
                    ['9. GST, Mandi Fee & CA Exports', 'Open Admin → GST, Mandi Fee & Compliance for GSTR-1/3B JSON, e-NAM CSV, Tally XML, and CA Excel Pack.'],
                    ['10. Daily Backup, Offline PWA & Portals', 'Use /pwa on Android Chrome for offline collection/sales, and /admin/settings-centre-page for one-click ZIP backups.'],
                ];
            @endphp

            @foreach ($guides as [$title, $desc])
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
                    <h3 class="font-bold text-base text-emerald-800 dark:text-emerald-400">{{ $title }}</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
