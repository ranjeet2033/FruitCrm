<?php

namespace App\Filament\Resources;

use App\Enums\DrCr;
use App\Enums\PartyType;
use App\Enums\RiskRating;
use App\Enums\SalesmanType;
use App\Filament\Resources\PartyResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Area;
use App\Models\Party;
use App\Models\Salesman;
use App\Services\PartyService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PartyResource extends Resource
{
    protected static ?string $model = Party::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.parties');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('m03.party_basic_section'))
                ->columns(3)
                ->schema([
                    Select::make('type')
                        ->label(__('m03.party_type'))
                        ->options(collect(PartyType::cases())->mapWithKeys(fn (PartyType $t) => [$t->value => $t->label()])->all())
                        ->default(PartyType::CUSTOMER->value)
                        ->required()
                        ->live()
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.party_type')),
                    TextInput::make('code')
                        ->label(__('m03.party_code'))
                        ->placeholder('Auto (PTY-0001)')
                        ->maxLength(30)
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.party_code')),
                    Select::make('risk_rating')
                        ->label(__('m03.risk_rating'))
                        ->options(collect(RiskRating::cases())->mapWithKeys(fn (RiskRating $r) => [$r->value => $r->label()])->all())
                        ->default(RiskRating::A->value)
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.risk_rating')),
                    TextInput::make('name')
                        ->label(__('m03.party_name'))
                        ->required()
                        ->maxLength(160)
                        ->autofocus(),
                    TextInput::make('name_hindi')
                        ->label(__('m03.name_hindi'))
                        ->maxLength(160),
                    TextInput::make('shop_name')
                        ->label(__('m03.shop_name'))
                        ->maxLength(160),
                    TextInput::make('mobile')
                        ->label(__('m03.mobile'))
                        ->tel()
                        ->maxLength(20)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, ?Party $record): void {
                            if (blank($state)) {
                                return;
                            }
                            $dupes = app(PartyService::class)->findDuplicateMobileParties($state, $record?->id);
                            if ($dupes->isNotEmpty()) {
                                $names = $dupes->map(fn (Party $p) => "{$p->name} ({$p->code})")->implode(', ');
                                Notification::make()
                                    ->title(__('m03.duplicate_mobile_title'))
                                    ->body(__('m03.duplicate_mobile_warning', ['parties' => $names]))
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->helperText(function (?string $state, ?Party $record): ?string {
                            if (blank($state)) {
                                return null;
                            }
                            $dupes = app(PartyService::class)->findDuplicateMobileParties($state, $record?->id);
                            if ($dupes->isEmpty()) {
                                return null;
                            }

                            return '⚠ ' . __('m03.duplicate_mobile_warning', [
                                'parties' => $dupes->map(fn (Party $p) => "{$p->name} ({$p->code})")->implode(', '),
                            ]);
                        }),
                    TextInput::make('alt_mobile')
                        ->label(__('m03.alt_mobile'))
                        ->tel()
                        ->maxLength(20),
                    TextInput::make('whatsapp_no')
                        ->label(__('m03.whatsapp_no'))
                        ->tel()
                        ->maxLength(20),
                    Select::make('area_id')
                        ->label(__('m03.area'))
                        ->relationship('area', 'name')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')->label(__('m03.area_name'))->required()->maxLength(120),
                            TextInput::make('collection_day')->label(__('m03.collection_day'))->maxLength(30),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $data['company_id'] = MasterResourceActions::companyId();
                            $data['is_active'] = true;

                            return Area::create($data)->getKey();
                        }),
                    TextInput::make('village_city')
                        ->label(__('m03.village_city'))
                        ->maxLength(120),
                    Textarea::make('address')
                        ->label(__('m01.address'))
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make(__('m03.party_credit_section'))
                ->columns(3)
                ->schema([
                    TextInput::make('opening_balance')
                        ->label(__('m03.opening_balance'))
                        ->numeric()
                        ->default(0)
                        ->prefix('Rs.')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.opening_balance')),
                    Select::make('dr_cr')
                        ->label(__('m03.dr_cr'))
                        ->options(collect(DrCr::cases())->mapWithKeys(fn (DrCr $d) => [$d->value => $d->label()])->all())
                        ->default(DrCr::DR->value)
                        ->required()
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.dr_cr')),
                    TextInput::make('credit_limit')
                        ->label(__('m03.credit_limit'))
                        ->numeric()
                        ->default(0)
                        ->prefix('Rs.')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.credit_limit')),
                    TextInput::make('credit_days')
                        ->label(__('m03.credit_days'))
                        ->numeric()
                        ->default(0),
                    Select::make('collection_cycle_days')
                        ->label(__('m03.collection_cycle_days'))
                        ->options([
                            1 => '1 ' . __('m03.day_daily'),
                            4 => '4 ' . __('m03.days'),
                            7 => '7 ' . __('m03.days'),
                            10 => '10 ' . __('m03.days'),
                        ])
                        ->nullable()
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.collection_cycle')),
                    Select::make('default_salesman_id')
                        ->label(__('m03.default_salesman'))
                        ->relationship('defaultSalesman', 'name')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(150),
                            TextInput::make('mobile')->maxLength(20),
                            Select::make('type')
                                ->options(collect(SalesmanType::cases())->mapWithKeys(fn (SalesmanType $s) => [$s->value => $s->label()])->all())
                                ->default(SalesmanType::SALESMAN->value)
                                ->required(),
                            TextInput::make('commission_percent')->numeric()->default(0)->suffix('%'),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $data['company_id'] = MasterResourceActions::companyId();
                            $data['is_active'] = true;

                            return Salesman::create($data)->getKey();
                        }),
                    TextInput::make('default_commission_percent')
                        ->label(__('m03.default_commission_percent'))
                        ->numeric()
                        ->suffix('%')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.supplier_commission')),
                ]),

            Section::make(__('m03.party_kyc_bank_section'))
                ->columns(3)
                ->collapsible()
                ->schema([
                    TextInput::make('gstin')->label(__('m01.gstin'))->maxLength(20),
                    TextInput::make('pan')->label(__('m01.pan'))->maxLength(20),
                    TextInput::make('aadhaar')
                        ->label(__('m03.aadhaar'))
                        ->maxLength(16)
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->formatStateUsing(fn (): ?string => null)
                        ->helperText(fn (?Party $record): ?string => $record?->masked_aadhaar ? __('m03.stored_aadhaar', ['masked' => $record->masked_aadhaar]) : null)
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.aadhaar')),
                    FileUpload::make('photo')
                        ->label(__('m03.photo'))
                        ->disk('public')
                        ->directory('parties/photos')
                        ->image()
                        ->maxSize(2048)
                        ->extraInputAttributes(['capture' => 'environment']),
                    TextInput::make('bank_name')->label(__('m01.bank_name'))->maxLength(150),
                    TextInput::make('bank_account_no')->label(__('m01.bank_account_no'))->maxLength(50),
                    TextInput::make('bank_ifsc')->label(__('m01.bank_ifsc'))->maxLength(20),
                    TextInput::make('bank_branch')->label(__('m01.bank_branch'))->maxLength(150),
                    Textarea::make('notes')->label(__('m03.notes'))->rows(2)->columnSpanFull(),
                    Toggle::make('is_active')->label(__('app.active'))->default(true),
                    Toggle::make('is_blocked')->label(__('m03.is_blocked'))->default(false)->live(),
                    TextInput::make('blocked_reason')
                        ->label(__('m03.blocked_reason'))
                        ->visible(fn (Get $get): bool => (bool) $get('is_blocked'))
                        ->maxLength(255),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['area', 'defaultSalesman']))
            ->columns([
                ImageColumn::make('photo')->disk('public')->circular()->label(''),
                TextColumn::make('code')->label(__('m03.party_code'))->searchable()->sortable(),
                TextColumn::make('name')
                    ->label(__('m03.party_name'))
                    ->searchable(['name', 'name_hindi', 'shop_name', 'code', 'mobile', 'alt_mobile', 'whatsapp_no'])
                    ->sortable()
                    ->description(fn (Party $record): ?string => $record->name_hindi ?: $record->shop_name),
                TextColumn::make('type')
                    ->label(__('m03.party_type'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof PartyType ? $state->label() : (string) $state),
                TextColumn::make('mobile')->label(__('m03.mobile'))->searchable(),
                TextColumn::make('area.name')->label(__('m03.area'))->default('-')->sortable(),
                TextColumn::make('opening_balance')
                    ->label(__('m03.opening_balance'))
                    ->state(fn (Party $record): string => 'Rs. ' . money($record->opening_balance) . ' ' . strtoupper($record->dr_cr instanceof DrCr ? $record->dr_cr->value : (string) $record->dr_cr)),
                TextColumn::make('risk_rating')->label(__('m03.risk_rating'))->badge(),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('m03.party_type'))
                    ->options(collect(PartyType::cases())->mapWithKeys(fn (PartyType $t) => [$t->value => $t->label()])->all()),
                SelectFilter::make('area_id')
                    ->label(__('m03.area'))
                    ->relationship('area', 'name'),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([
                EditAction::make(),
                MasterResourceActions::toggleActiveAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListParties::route('/'),
            'create' => Pages\CreateParty::route('/create'),
            'edit' => Pages\EditParty::route('/{record}/edit'),
        ];
    }
}
