<?php

namespace App\Http\Controllers\Crates;

use App\Http\Controllers\Controller;
use App\Models\CrateTransaction;
use App\Models\Party;
use App\Services\CrateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CrateStatementPdfController extends Controller
{
    public function show(Party $party): Response
    {
        Gate::authorize('viewAny', CrateTransaction::class);
        abort_unless((int) $party->company_id === (int) \App\Support\TenantContext::companyId(), 403);

        $crateService = app(CrateService::class);
        $ledger = $crateService->getPartyCrateLedger($party->id);
        $balance = $crateService->getPartyCrateBalance($party->id);

        $pdf = Pdf::loadView('crates.statement-pdf', [
            'party' => $party,
            'ledger' => $ledger,
            'balance' => $balance,
        ]);

        return $pdf->stream('crate-statement-' . $party->code . '.pdf');
    }
}
