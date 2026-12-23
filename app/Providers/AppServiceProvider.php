<?php

namespace App\Providers;

use App\Contracts\AiHelperInterface;
use App\Contracts\GspClientInterface;
use App\Contracts\MessageProviderInterface;
use App\Enums\LoginEventType;
use App\Models\Account;
use App\Models\AccountGroup;
use App\Models\AdjustmentRule;
use App\Models\Agency;
use App\Models\Area;
use App\Models\BadDebtWriteOff;
use App\Models\Bank;
use App\Models\Branch;
use App\Models\CashAccount;
use App\Models\Challan;
use App\Models\ChargeMaster;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\CrateTransaction;
use App\Models\CrateType;
use App\Models\DateLock;
use App\Models\DayClose;
use App\Models\ExpenseHead;
use App\Models\FinancialYear;
use App\Models\IncomeHead;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Labour;
use App\Models\LoginHistory;
use App\Models\Lot;
use App\Models\MandiRoute;
use App\Models\NumberSeries;
use App\Models\Party;
use App\Models\Patti;
use App\Models\PrintFormat;
use App\Models\RateList;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Salesman;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Models\Transporter;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Voucher;
use App\Policies\AccountGroupPolicy;
use App\Policies\AccountPolicy;
use App\Policies\AdjustmentRulePolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BadDebtWriteOffPolicy;
use App\Policies\BranchPolicy;
use App\Policies\ChallanPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CompanySettingPolicy;
use App\Policies\CrateTransactionPolicy;
use App\Policies\DateLockPolicy;
use App\Policies\DayClosePolicy;
use App\Policies\LotPolicy;
use App\Policies\FinancialYearPolicy;
use App\Policies\LoginHistoryPolicy;
use App\Policies\MasterDataPolicy;
use App\Policies\NumberSeriesPolicy;
use App\Policies\PattiPolicy;
use App\Policies\PrintFormatPolicy;
use App\Policies\ReceiptPolicy;
use App\Policies\RolePolicy;
use App\Policies\SalePolicy;
use App\Policies\SettingPolicy;
use App\Policies\StockAdjustmentPolicy;
use App\Policies\StockTransferPolicy;
use App\Policies\UserPolicy;
use App\Policies\VoucherPolicy;
use App\Services\UserSecurityService;
use App\Support\TenantContext;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GspClientInterface::class, \App\Services\Tax\FakeGspClient::class);
        $this->app->bind(AiHelperInterface::class, \App\Services\Ai\RuleBasedAiHelper::class);
        $this->app->bind(MessageProviderInterface::class, function () {
            return match (config('mandi.messaging_driver', 'log')) {
                'whatsapp_cloud' => new \App\Services\Messaging\WhatsAppBusinessCloudProvider,
                'sms_gateway' => new \App\Services\Messaging\SmsGatewayProvider,
                default => new \App\Services\Messaging\LogMessageProvider,
            };
        });
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        RateLimiter::for('messaging', fn () => Limit::perMinute(120));
        RateLimiter::for('api', fn ($request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('login', function (Request $request) {
            $id = mb_strtolower(trim((string) ($request->input('email') ?: $request->input('mobile') ?: 'guest')));

            return Limit::perMinute(5)->by($id . '|' . $request->ip());
        });
        RateLimiter::for('portal-otp', function (Request $request) {
            $mobile = mb_strtolower(trim((string) $request->input('mobile', 'guest')));

            return Limit::perMinute(5)->by($mobile . '|' . $request->ip());
        });

        Activity::creating(function (Activity $activity): void {
            if (empty($activity->company_id)) {
                $activity->company_id = TenantContext::companyId()
                    ?? $activity->causer?->company_id
                    ?? $activity->subject?->company_id;
            }
        });

        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            if ($ability === 'delete' && isset($arguments[0]) && is_object($arguments[0])) {
                $policy = Gate::getPolicyFor($arguments[0]);
                if ($policy instanceof MasterDataPolicy || $policy instanceof VoucherPolicy) {
                    return null;
                }
                if (($policy instanceof AccountPolicy || $policy instanceof AccountGroupPolicy) && $arguments[0]->getAttribute('is_system')) {
                    return null;
                }
            }

            return $user->hasAnyRole(['Super Admin', 'Owner']) ? true : null;
        });

        Gate::policy(AccountGroup::class, AccountGroupPolicy::class);
        Gate::policy(Account::class, AccountPolicy::class);
        Gate::policy(Voucher::class, VoucherPolicy::class);
        Gate::policy(DayClose::class, DayClosePolicy::class);

        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(FinancialYear::class, FinancialYearPolicy::class);
        Gate::policy(DateLock::class, DateLockPolicy::class);
        Gate::policy(NumberSeries::class, NumberSeriesPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(CompanySetting::class, CompanySettingPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(LoginHistory::class, LoginHistoryPolicy::class);
        Gate::policy(Activity::class, AuditLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Challan::class, ChallanPolicy::class);
        Gate::policy(Lot::class, LotPolicy::class);
        Gate::policy(StockTransfer::class, StockTransferPolicy::class);
        Gate::policy(StockAdjustment::class, StockAdjustmentPolicy::class);
        Gate::policy(Sale::class, SalePolicy::class);
        Gate::policy(CrateTransaction::class, CrateTransactionPolicy::class);
        Gate::policy(AdjustmentRule::class, AdjustmentRulePolicy::class);
        Gate::policy(Patti::class, PattiPolicy::class);
        Gate::policy(PrintFormat::class, PrintFormatPolicy::class);
        Gate::policy(Receipt::class, ReceiptPolicy::class);
        Gate::policy(BadDebtWriteOff::class, BadDebtWriteOffPolicy::class);

        foreach ([
            ItemGroup::class,
            Unit::class,
            Item::class,
            MandiRoute::class,
            Area::class,
            Party::class,
            Salesman::class,
            Agency::class,
            Transporter::class,
            Vehicle::class,
            Labour::class,
            Bank::class,
            CashAccount::class,
            Store::class,
            ChargeMaster::class,
            RateList::class,
            CrateType::class,
            ExpenseHead::class,
            IncomeHead::class,
        ] as $masterModel) {
            Gate::policy($masterModel, MasterDataPolicy::class);
        }

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $user = $event->user;
            TenantContext::setCompanyId($user->company_id);
            TenantContext::setBranchId($user->branch_id ?? $user->default_branch_id);

            if ($user->company_id) {
                $currentFy = FinancialYear::withoutGlobalScope('company')
                    ->where('company_id', $user->company_id)
                    ->orderByDesc('is_current')
                    ->orderByDesc('start_date')
                    ->first();

                TenantContext::setFinancialYearId($currentFy?->id);
            }

            if (app()->bound('session') && session()->isStarted()) {
                session([
                    'locale' => $user->preferredLocale(),
                    'last_activity_at' => now()->timestamp,
                ]);
            }

            if (! app()->runningInConsole() || app()->runningUnitTests()) {
                app(UserSecurityService::class)->recordLoginSuccess(
                    $user,
                    request()?->ip(),
                    request()?->userAgent()
                );
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $email = (string) ($event->credentials['email'] ?? '');
            if ($email === '') {
                return;
            }

            app(UserSecurityService::class)->recordLoginFailure(
                $email,
                __('auth.failed'),
                request()?->ip(),
                request()?->userAgent()
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            if (app()->bound('session') && session()->isStarted() && session()->pull('logout_recorded_by_timeout')) {
                return;
            }

            app(UserSecurityService::class)->recordLogout(
                $event->user,
                LoginEventType::LOGOUT,
                request()?->ip(),
                request()?->userAgent()
            );
        });
    }
}
