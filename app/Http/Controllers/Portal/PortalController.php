<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PartyType;
use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Patti;
use App\Models\PortalOtp;
use App\Models\Sale;
use App\Models\SupplierAdvance;
use App\Services\CrateService;
use App\Services\SaleService;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function showLogin()
    {
        return view('portal.login');
    }

    public function requestOtp(Request $request)
    {
        $data = $request->validate(['mobile' => ['required', 'string']]);

        $party = Party::withoutGlobalScope('company')
            ->where('mobile', $data['mobile'])
            ->where('is_active', true)
            ->first();

        if (! $party) {
            return back()->withErrors(['mobile' => 'Party mobile not found.']);
        }

        $otpCode = app()->environment('local', 'testing') ? '123456' : (string) random_int(100000, 999999);

        PortalOtp::create([
            'company_id' => $party->company_id,
            'party_id' => $party->id,
            'mobile' => $party->mobile,
            'otp_code' => $otpCode,
            'expires_at' => now()->addMinutes(10),
        ]);

        return back()->with('otp_sent', 'OTP sent to ' . $party->mobile);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'mobile' => ['required', 'string'],
            'otp_code' => ['required', 'string'],
        ]);

        $otp = PortalOtp::where('mobile', $data['mobile'])
            ->where('otp_code', $data['otp_code'])
            ->whereNull('verified_at')
            ->where('expires_at', '>=', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            return back()->withErrors(['otp_code' => 'Invalid or expired OTP.']);
        }

        $otp->update(['verified_at' => now()]);
        PortalOtp::where('party_id', $otp->party_id)
            ->where('id', '!=', $otp->id)
            ->whereNull('verified_at')
            ->update(['verified_at' => now()]);

        $party = Party::withoutGlobalScope('company')->findOrFail($otp->party_id);

        $portalType = ($party->type === PartyType::SUPPLIER || $party->type === PartyType::SUPPLIER->value)
            ? 'supplier'
            : 'customer';

        $request->session()->regenerate();
        session([
            'portal_party_id' => $party->id,
            'portal_company_id' => $party->company_id,
            'portal_type' => $portalType,
        ]);

        return $portalType === 'supplier'
            ? redirect()->route('portal.supplier', ['party' => $party->id])
            : redirect()->route('portal.customer', ['party' => $party->id]);
    }

    public function supplierDashboard(int $party, Request $request)
    {
        $sessionPartyId = (int) session('portal_party_id');
        $sessionCompanyId = (int) session('portal_company_id');
        abort_unless($sessionPartyId > 0 && $sessionPartyId === $party, 403);

        $supplier = Party::withoutGlobalScope('company')->findOrFail($party);
        abort_unless($sessionCompanyId > 0 && (int) $supplier->company_id === $sessionCompanyId, 403);
        $pattis = Patti::withoutGlobalScope('company')
            ->where('company_id', $supplier->company_id)
            ->where('supplier_id', $supplier->id)
            ->latest('to_date')
            ->limit(30)
            ->get();

        $advances = SupplierAdvance::withoutGlobalScope('company')
            ->where('company_id', $supplier->company_id)
            ->where('supplier_id', $supplier->id)
            ->latest('date')
            ->limit(30)
            ->get();

        return view('portal.supplier', compact('supplier', 'pattis', 'advances'));
    }

    public function customerDashboard(int $party, SaleService $saleService, CrateService $crateService)
    {
        $sessionPartyId = (int) session('portal_party_id');
        $sessionCompanyId = (int) session('portal_company_id');
        abort_unless($sessionPartyId > 0 && $sessionPartyId === $party, 403);

        $customer = Party::withoutGlobalScope('company')->findOrFail($party);
        abort_unless($sessionCompanyId > 0 && (int) $customer->company_id === $sessionCompanyId, 403);
        $snapshot = $saleService->getCustomerSnapshot($customer->id, $customer->company_id);
        $crateBalance = $crateService->getPartyCrateBalance($customer->id, $customer->company_id);

        $bills = Sale::withoutGlobalScope('company')
            ->where('company_id', $customer->company_id)
            ->where('customer_id', $customer->id)
            ->latest('date')
            ->limit(30)
            ->get();

        return view('portal.customer', compact('customer', 'snapshot', 'crateBalance', 'bills'));
    }

    public function logout()
    {
        session()->forget(['portal_party_id', 'portal_company_id', 'portal_type']);

        return redirect()->route('portal.login');
    }
}
