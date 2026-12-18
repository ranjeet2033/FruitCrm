<x-app-layout title="Changelog">
    <div class="max-w-3xl mx-auto bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
        <h1 class="text-2xl font-bold">Mandi ERP — Changelog (v{{ config('mandi.version', '1.0.0') }})</h1>
        <div class="space-y-3 text-sm text-slate-700 dark:text-slate-300">
            <div>
                <div class="font-bold text-emerald-700 dark:text-emerald-400">v1.0.0 (2026-12-18)</div>
                <ul class="list-disc pl-5 mt-1 space-y-1">
                    <li>Core Mandi Foundation (M01–M03): Multi-company, FY, Roles/Permissions, Master Data.</li>
                    <li>Operations (M04–M11): Inward Challan, Lot Stock, Quick Sale &amp; Auction, Rate/Weight Adjustment, Supplier Patti, Bilingual Printing, Crates, Ugrahi Collection.</li>
                    <li>Finance &amp; Retail (M12–M18): Double-entry Accounts, Cheques/BRS, Advances/Loans, Retail POS, Expenses, Staff &amp; Hamal Payroll.</li>
                    <li>Compliance, MIS, Mobile &amp; Completion (M19–M28): GST/GSTR/e-Invoice, Mandi Fee/e-NAM, 60+ MIS Reports, Queued Messaging, Offline PWA + Portals, Backup/Restore, Multi-Branch, Settings &amp; AI Draft Helpers.</li>
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
