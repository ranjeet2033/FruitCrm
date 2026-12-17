<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Services\CompanyService;
use App\Support\TenantContext;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class CompanyProfilePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.company-profile';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-identification';

    protected static ?int $navigationSort = 1;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m01.company_profile');
    }

    public function getTitle(): string
    {
        return __('m01.company_profile');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('companies.view') || $user->can('settings.view'));
    }

    public function mount(): void
    {
        $company = $this->resolveCompany();
        if ($company) {
            $this->form->fill($company->attributesToArray());
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('m01.company_basic_info'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('m01.company_name'))->required()->maxLength(255),
                        TextInput::make('name_hi')->label(__('m01.company_name_hi'))->maxLength(255),
                        TextInput::make('owner_name')->label(__('m01.owner_name'))->maxLength(255),
                        TextInput::make('mobile')->label(__('m01.mobile'))->maxLength(20),
                        TextInput::make('email')->label(__('auth.email'))->email()->maxLength(255),
                        TextInput::make('gstin')->label(__('m01.gstin'))->maxLength(20),
                        TextInput::make('pan')->label(__('m01.pan'))->maxLength(20),
                        TextInput::make('mandi_licence_no')->label(__('m01.mandi_licence_no'))->maxLength(50),
                        DatePicker::make('mandi_licence_expiry')->label(__('m01.mandi_licence_expiry'))->displayFormat('d-m-Y'),
                        TextInput::make('currency')->label(__('m01.currency'))->default('INR')->maxLength(10),
                    ]),
                Section::make(__('m01.address_details'))
                    ->columns(3)
                    ->schema([
                        Textarea::make('address')->label(__('m01.address'))->columnSpanFull(),
                        TextInput::make('city')->label(__('m01.city'))->maxLength(100),
                        TextInput::make('state')->label(__('m01.state'))->maxLength(100),
                        TextInput::make('pincode')->label(__('m01.pincode'))->maxLength(12),
                    ]),
                Section::make(__('m01.bank_and_rates'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('bank_name')->label(__('m01.bank_name'))->maxLength(150),
                        TextInput::make('bank_account_no')->label(__('m01.bank_account_no'))->maxLength(50),
                        TextInput::make('bank_ifsc')->label(__('m01.bank_ifsc'))->maxLength(20),
                        TextInput::make('bank_branch')->label(__('m01.bank_branch'))->maxLength(150),
                    ]),
                Section::make(__('m01.branding_uploads'))
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo')
                            ->label(__('m01.logo'))
                            ->disk('public')
                            ->directory('company/logos')
                            ->image()
                            ->maxSize(2048),
                        FileUpload::make('signature')
                            ->label(__('m01.signature'))
                            ->disk('public')
                            ->directory('company/signatures')
                            ->image()
                            ->maxSize(2048),
                    ]),
            ]);
    }

    public function save(CompanyService $companyService): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasAnyRole(['Super Admin', 'Owner']) || $user->can('companies.update') || $user->can('settings.manage')), 403);

        $company = $this->resolveCompany();
        if (! $company) {
            return;
        }

        $state = $this->form->getState();
        $companyService->updateProfile($company, $state);

        Notification::make()
            ->title(__('m01.company_profile_saved'))
            ->success()
            ->send();
    }

    private function resolveCompany(): ?Company
    {
        return TenantContext::company() ?? Company::query()->first();
    }
}
