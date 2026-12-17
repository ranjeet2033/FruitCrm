<?php

namespace App\Filament\Resources;

use App\Enums\AccountNature;
use App\Filament\Resources\AccountGroupResource\Pages;
use App\Filament\Support\MasterResourceActions;
use App\Models\AccountGroup;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class AccountGroupResource extends Resource
{
    protected static ?string $model = AccountGroup::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-folder-open';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('m12.account_groups');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('m03.name'))->required()->maxLength(120),
            TextInput::make('name_hindi')->label(__('m03.name_hindi'))->maxLength(120),
            Select::make('nature')
                ->label(__('m12.nature'))
                ->options(collect(AccountNature::cases())->mapWithKeys(fn (AccountNature $n) => [$n->value => $n->label()])->all())
                ->required(),
            Select::make('parent_id')
                ->label(__('m12.parent_group'))
                ->relationship('parent', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            TextInput::make('sort_order')->numeric()->default(0),
            Toggle::make('is_active')->label(__('app.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent'))
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (AccountGroup $r) => $r->name_hindi),
                TextColumn::make('nature')->badge(),
                TextColumn::make('parent.name')->label(__('m12.parent_group'))->default('-'),
                IconColumn::make('is_system')->label(__('m12.system'))->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('nature')->options(collect(AccountNature::cases())->mapWithKeys(fn (AccountNature $n) => [$n->value => $n->label()])->all()),
                MasterResourceActions::activeFilter(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (AccountGroup $record): bool => ! $record->is_system),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAccountGroups::route('/')];
    }
}
