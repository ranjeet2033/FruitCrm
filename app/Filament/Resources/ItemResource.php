<?php

namespace App\Filament\Resources;

use App\Enums\UnitType;
use App\Filament\Resources\ItemResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Unit;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.masters');
    }

    public static function getNavigationLabel(): string
    {
        return __('m03.items');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('m03.item_basic_section'))
                ->columns(3)
                ->schema([
                    TextInput::make('name')->label(__('m03.item_name'))->required()->maxLength(150),
                    TextInput::make('name_hindi')->label(__('m03.name_hindi'))->maxLength(150),
                    TextInput::make('code')->label(__('m03.item_code'))->required()->maxLength(30),
                    Select::make('group_id')
                        ->label(__('m03.item_group'))
                        ->relationship('group', 'name')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(120),
                            TextInput::make('name_hindi')->maxLength(120),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $data['company_id'] = MasterResourceActions::companyId();
                            $data['is_active'] = true;

                            return ItemGroup::create($data)->getKey();
                        }),
                    Select::make('base_unit_id')
                        ->label(__('m03.base_unit'))
                        ->relationship('baseUnit', 'name')
                        ->searchable()
                        ->preload()
                        ->createOptionForm([
                            TextInput::make('name')->required()->maxLength(80),
                            TextInput::make('short_name')->required()->maxLength(20),
                            Select::make('type')
                                ->options(collect(UnitType::cases())->mapWithKeys(fn (UnitType $u) => [$u->value => $u->label()])->all())
                                ->default(UnitType::WEIGHT->value)
                                ->required(),
                            TextInput::make('kg_conversion')->numeric()->default(1),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $data['company_id'] = MasterResourceActions::companyId();
                            $data['is_active'] = true;

                            return Unit::create($data)->getKey();
                        }),
                    TextInput::make('hsn_code')->label(__('m03.hsn_code'))->maxLength(20),
                    TextInput::make('gst_percent')->label(__('m03.gst_percent'))->numeric()->default(0)->suffix('%'),
                    TextInput::make('default_commission_percent')->label(__('m03.commission_percent'))->numeric()->default(0)->suffix('%'),
                    TextInput::make('default_commission_per_crate')->label(__('m03.commission_per_crate'))->numeric()->default(0)->prefix('Rs.'),
                    TextInput::make('default_pack_kg')
                        ->label(__('m03.default_pack_kg'))
                        ->numeric()
                        ->default(0)
                        ->suffix('kg')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.pack_kg')),
                    TextInput::make('default_tare_kg')
                        ->label(__('m03.default_tare_kg'))
                        ->numeric()
                        ->default(0)
                        ->suffix('kg')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.tare_kg')),
                    Toggle::make('mandi_fee_applicable')->label(__('m03.mandi_fee_applicable'))->default(true),
                    Toggle::make('is_fruit')
                        ->label(__('m03.is_fruit'))
                        ->default(false)
                        ->live()
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('m03.tooltips.is_fruit')),
                    Toggle::make('ripening_required')
                        ->label(__('m03.ripening_required'))
                        ->visible(fn (Get $get): bool => (bool) $get('is_fruit'))
                        ->default(false),
                    TextInput::make('default_ripening_days')
                        ->label(__('m03.default_ripening_days'))
                        ->numeric()
                        ->visible(fn (Get $get): bool => (bool) $get('is_fruit')),
                    Toggle::make('is_active')->label(__('app.active'))->default(true),
                ]),

            Section::make(__('m03.item_grades'))
                ->visible(fn (Get $get): bool => (bool) $get('is_fruit'))
                ->schema([
                    Repeater::make('grades')
                        ->relationship('grades')
                        ->columns(3)
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('name')->label(__('m03.grade_name'))->required()->placeholder('A / B / C / Mix'),
                            TextInput::make('name_hindi')->label(__('m03.name_hindi')),
                            Toggle::make('is_active')->default(true),
                        ]),
                ]),

            Section::make(__('m03.item_packings'))
                ->collapsible()
                ->schema([
                    Repeater::make('packings')
                        ->relationship('packings')
                        ->columns(4)
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('name')->label(__('m03.packing_name'))->required()->placeholder('Crate / Bori / Box'),
                            TextInput::make('kg_per_pack')->label(__('m03.kg_per_pack'))->numeric()->default(0)->suffix('kg'),
                            TextInput::make('tare_kg')->label(__('m03.default_tare_kg'))->numeric()->default(0)->suffix('kg'),
                            Toggle::make('is_default')->label(__('m01.is_default'))->default(false),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['group', 'baseUnit']))
            ->columns([
                TextColumn::make('code')->label(__('m03.item_code'))->searchable()->sortable(),
                TextColumn::make('name')
                    ->label(__('m03.item_name'))
                    ->searchable(['name', 'name_hindi', 'code'])
                    ->sortable()
                    ->description(fn (Item $record): ?string => $record->name_hindi),
                TextColumn::make('group.name')->label(__('m03.item_group'))->sortable(),
                TextColumn::make('baseUnit.short_name')->label(__('m03.base_unit')),
                TextColumn::make('default_commission_percent')->label(__('m03.commission_percent'))->suffix('%'),
                IconColumn::make('is_fruit')->label(__('m03.is_fruit'))->boolean(),
                IconColumn::make('is_active')->label(__('app.active'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('group_id')->label(__('m03.item_group'))->relationship('group', 'name'),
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
            'index' => Pages\ListItems::route('/'),
            'create' => Pages\CreateItem::route('/create'),
            'edit' => Pages\EditItem::route('/{record}/edit'),
        ];
    }
}
