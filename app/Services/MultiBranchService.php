<?php

namespace App\Services;

use App\Enums\VoucherType;
use App\Models\Account;
use App\Models\Branch;
use App\Models\InterBranchTransfer;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class MultiBranchService extends BaseService
{
    public function __construct(
        protected DateLockService $dateLockService,
        protected PostingService $postingService,
    ) {}

    /**
     * Return branch IDs a user is allowed to access.
     *
     * @return list<int>
     */
    public function allowedBranchIds(User $user): array
    {
        if ($user->hasRole('Owner')) {
            return Branch::withoutGlobalScope('company')
                ->where('company_id', $user->company_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        $assigned = $user->assignedBranches()->pluck('branches.id')->map(fn ($id) => (int) $id)->all();
        $fallback = $user->branch_id ?? $user->default_branch_id;
        if ($fallback && ! in_array((int) $fallback, $assigned, true)) {
            $assigned[] = (int) $fallback;
        }

        return $assigned;
    }

    public function canAccessBranch(User $user, int $branchId): bool
    {
        return in_array($branchId, $this->allowedBranchIds($user), true);
    }

    public function assertCanAccessBranch(User $user, int $branchId): void
    {
        if (! $this->canAccessBranch($user, $branchId)) {
            throw new AuthorizationException(__('m26_m28.branch_access_denied'));
        }
    }

    public function visibleBranchesForUser(User $user): Collection
    {
        return Branch::withoutGlobalScope('company')
            ->where('company_id', $user->company_id)
            ->whereIn('id', $this->allowedBranchIds($user))
            ->get();
    }

    public function transferBetweenBranches(array $data): InterBranchTransfer
    {
        $cid = (int) ($data['company_id'] ?? TenantContext::companyId());

        return $this->transaction(function () use ($data, $cid) {
            $this->dateLockService->assertPeriodOpen($data['date'], $cid);

            $transferNo = 'IBT-' . now()->format('YmdHis') . '-' . random_int(10, 99);
            $amount = number_format((float) ($data['settlement_amount'] ?? 0), 2, '.', '');

            $voucherId = null;
            if (bccomp($amount, '0.00', 2) > 0) {
                $salesAcc = Account::withoutGlobalScope('company')->where('company_id', $cid)->where('code', 'SALES')->first();
                $purchAcc = Account::withoutGlobalScope('company')->where('company_id', $cid)->where('code', 'PURCH')->first();
                if ($salesAcc && $purchAcc) {
                    $voucher = $this->postingService->post([
                        ['account_id' => $purchAcc->id, 'debit' => $amount, 'narration' => "Inter-branch In {$transferNo}"],
                        ['account_id' => $salesAcc->id, 'credit' => $amount, 'narration' => "Inter-branch Out {$transferNo}"],
                    ], VoucherType::JOURNAL, $data['date'], "Inter-branch Transfer {$transferNo}", null, (int) $data['from_branch_id'], $cid);
                    $voucherId = $voucher->id;
                }
            }

            return InterBranchTransfer::create([
                'company_id' => $cid,
                'branch_id' => (int) $data['from_branch_id'],
                'transfer_no' => $transferNo,
                'date' => $data['date'],
                'from_branch_id' => (int) $data['from_branch_id'],
                'to_branch_id' => (int) $data['to_branch_id'],
                'lot_id' => $data['lot_id'] ?? null,
                'item_id' => (int) $data['item_id'],
                'qty' => number_format((float) ($data['qty'] ?? 0), 3, '.', ''),
                'weight' => number_format((float) ($data['weight'] ?? 0), 3, '.', ''),
                'settlement_amount' => $amount,
                'status' => 'settled',
                'voucher_id' => $voucherId,
            ]);
        });
    }
}
