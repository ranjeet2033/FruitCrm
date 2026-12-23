<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ReceiptMode;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ItemResource;
use App\Http\Resources\Api\PartyResource;
use App\Models\Area;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Party;
use App\Models\Patti;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Services\ChallanService;
use App\Services\CollectionService;
use App\Services\CrateService;
use App\Services\SaleService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SyncController extends Controller
{
    protected function authorizeApi(Request $request, string $ability, string $permission): void
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);
        abort_unless($user->tokenCan($ability), 403, 'Missing required API token ability.');
        abort_unless(
            $user->hasAnyRole(['Super Admin', 'Owner']) || $user->can($permission),
            403,
            'Forbidden.'
        );
    }

    public function masters(Request $request, string $type): JsonResponse
    {
        $this->authorizeApi($request, 'masters:read', 'masters.view');
        $cid = TenantContext::companyId();
        $since = $request->query('updated_since');

        return match ($type) {
            'items' => response()->json([
                'status' => 'ok',
                'server_time' => now()->toIso8601String(),
                'data' => ItemResource::collection(
                    Item::withoutGlobalScope('company')->where('company_id', $cid)
                        ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
                        ->orderBy('id')->limit(500)->get()
                ),
            ]),
            'parties' => response()->json([
                'status' => 'ok',
                'server_time' => now()->toIso8601String(),
                'data' => PartyResource::collection(
                    Party::withoutGlobalScope('company')->where('company_id', $cid)
                        ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
                        ->orderBy('id')->limit(500)->get()
                ),
            ]),
            'areas' => response()->json([
                'status' => 'ok',
                'server_time' => now()->toIso8601String(),
                'data' => Area::withoutGlobalScope('company')->where('company_id', $cid)
                    ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
                    ->orderBy('id')->get(),
            ]),
            'vehicles' => response()->json([
                'status' => 'ok',
                'server_time' => now()->toIso8601String(),
                'data' => Vehicle::withoutGlobalScope('company')->where('company_id', $cid)
                    ->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
                    ->orderBy('id')->get(),
            ]),
            default => response()->json(['status' => 'error', 'message' => 'Unknown master type'], 404),
        };
    }

    public function dashboardSummary(Request $request): JsonResponse
    {
        $this->authorizeApi($request, 'dashboard:read', 'dashboard.view');
        $cid = TenantContext::companyId();
        $today = now()->toDateString();

        return response()->json([
            'status' => 'ok',
            'data' => [
                'date' => $today,
                'today_sales' => (float) Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->sum('total'),
                'today_bills' => Sale::withoutGlobalScope('company')->where('company_id', $cid)->where('status', 'active')->whereDate('date', $today)->count(),
                'today_collections' => (float) Receipt::withoutGlobalScope('company')->where('company_id', $cid)->whereDate('date', $today)->sum('amount'),
                'open_lots' => Lot::withoutGlobalScope('company')->where('company_id', $cid)->where('balance_weight', '>', 0)->count(),
            ],
        ]);
    }

    public function stockLots(Request $request): JsonResponse
    {
        $this->authorizeApi($request, 'stock:read', 'stock.view');
        $cid = TenantContext::companyId();
        $lots = Lot::withoutGlobalScope('company')
            ->where('company_id', $cid)
            ->where('balance_weight', '>', 0)
            ->with(['item:id,name', 'supplier:id,name'])
            ->orderBy('lot_date')
            ->limit(200)
            ->get();

        return response()->json(['status' => 'ok', 'data' => $lots]);
    }

    public function customerLedger(Request $request, Party $party, SaleService $saleService, CrateService $crateService): JsonResponse
    {
        $this->authorizeApi($request, 'masters:read', 'masters.view');
        abort_unless((int) $party->company_id === (int) TenantContext::companyId(), 403);

        $snapshot = $saleService->getCustomerSnapshot($party->id, $party->company_id);
        $crates = $crateService->getPartyCrateBalance($party->id, $party->company_id);

        return response()->json([
            'status' => 'ok',
            'data' => [
                'party' => new PartyResource($party),
                'outstanding' => $snapshot['outstanding'] ?? 0,
                'crate_balance' => $crates,
            ],
        ]);
    }

    public function pattiShow(Request $request, Patti $patti): JsonResponse
    {
        $this->authorizeApi($request, 'patti:read', 'patti.view');
        abort_unless((int) $patti->company_id === (int) TenantContext::companyId(), 403);
        $patti->load(['supplier:id,name', 'lines', 'charges']);

        return response()->json(['status' => 'ok', 'data' => $patti]);
    }

    public function createChallan(Request $request, ChallanService $challanService): JsonResponse
    {
        $this->authorizeApi($request, 'challans:create', 'inward.create');
        $cid = TenantContext::companyId();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('company_id', $cid)],
            'driver_name' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.supplier_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('company_id', $cid)],
            'lines.*.item_id' => ['required', 'integer', Rule::exists('items', 'id')->where('company_id', $cid)],
            'lines.*.store_id' => ['required', 'integer', Rule::exists('stores', 'id')->where('company_id', $cid)],
        ]);

        $challan = $challanService->saveChallan([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'date' => $data['date'],
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'driver_name' => $data['driver_name'] ?? null,
        ], $request->input('lines', []));

        return response()->json(['status' => 'ok', 'data' => ['id' => $challan->id, 'challan_no' => $challan->challan_no]], 201);
    }

    public function createSale(Request $request, SaleService $saleService): JsonResponse
    {
        $this->authorizeApi($request, 'sales:create', 'sales.create');
        $cid = TenantContext::companyId();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('company_id', $cid)],
            'payment_mode' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
        ]);

        $sale = $saleService->saveSale([
            'date' => $data['date'],
            'customer_id' => $data['customer_id'] ?? null,
            'payment_mode' => $data['payment_mode'] ?? 'cash',
        ], $data['lines']);

        return response()->json(['status' => 'ok', 'data' => ['id' => $sale->id, 'bill_no' => $sale->bill_no, 'total' => $sale->total]], 201);
    }

    public function createReceipt(Request $request, CollectionService $collectionService): JsonResponse
    {
        $this->authorizeApi($request, 'receipts:create', 'collection.create');
        $cid = TenantContext::companyId();
        $data = $request->validate([
            'date' => ['required', 'date'],
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('company_id', $cid)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'mode' => ['nullable', 'string'],
            'gps_lat' => ['nullable', 'numeric'],
            'gps_lng' => ['nullable', 'numeric'],
            'remarks' => ['nullable', 'string'],
        ]);

        $receipt = $collectionService->createReceipt([
            'company_id' => TenantContext::companyId(),
            'branch_id' => TenantContext::branchId(),
            'date' => $data['date'],
            'party_id' => (int) $data['party_id'],
            'amount' => $data['amount'],
            'mode' => $data['mode'] ?? ReceiptMode::CASH->value,
            'gps_lat' => $data['gps_lat'] ?? null,
            'gps_lng' => $data['gps_lng'] ?? null,
            'remarks' => $data['remarks'] ?? null,
        ]);

        return response()->json(['status' => 'ok', 'data' => ['id' => $receipt->id, 'receipt_no' => $receipt->receipt_no]], 201);
    }

    public function openApi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Mandi ERP Mobile & PWA API',
                'version' => '1.0.0',
            ],
            'paths' => [
                '/api/v1/openapi.json' => ['get' => ['summary' => 'OpenAPI 3.0.3 specification']],
                '/api/v1/auth/login' => ['post' => ['summary' => 'Login with mobile/email + password']],
                '/api/v1/auth/logout' => ['post' => ['summary' => 'Logout and revoke current Sanctum token']],
                '/api/v1/devices' => ['get' => ['summary' => 'List registered devices for authenticated user']],
                '/api/v1/devices/{id}' => ['delete' => ['summary' => 'Revoke a device and its Sanctum token']],
                '/api/v1/push/register' => ['post' => ['summary' => 'Register FCM/WebPush token']],
                '/api/v1/masters/{type}' => ['get' => ['summary' => 'Incremental master sync (items, parties, areas, vehicles) (?updated_since=)']],
                '/api/v1/dashboard/summary' => ['get' => ['summary' => 'Owner dashboard KPIs']],
                '/api/v1/stock/lots' => ['get' => ['summary' => 'Open lots stock']],
                '/api/v1/customers/{party}/ledger' => ['get' => ['summary' => 'Customer ledger & crate balance']],
                '/api/v1/pattis/{patti}' => ['get' => ['summary' => 'Patti details']],
                '/api/v1/challans' => ['post' => ['summary' => 'Create challan (Idempotent)']],
                '/api/v1/sales' => ['post' => ['summary' => 'Create sale (Idempotent)']],
                '/api/v1/receipts' => ['post' => ['summary' => 'Create receipt (Idempotent)']],
            ],
        ]);
    }
}
