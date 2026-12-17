<?php

namespace App\Filament\Resources;

use App\Enums\DocumentType;
use App\Filament\Resources\NumberSeriesResource\Pages;
use App\Models\NumberSeries;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class NumberSeriesResource extends Resource
{
    protected static ?string $model = NumberSeries::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-hashtag';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('menu.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('m01.number_series');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('m01.number_series'))
                ->columns(2)
                ->schema([
                    Select::make('company_id')
                        ->relationship('company', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Select::make('branch_id')
                        ->relationship('branch', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('doc_type')
                        ->label(__('m01.doc_type'))
                        ->options(collect(DocumentType::cases())->mapWithKeys(fn (DocumentType $d) => [$d->value => $d->label()])->all())
                        ->required(),
                    TextInput::make('prefix')->label(__('m01.prefix'))->maxLength(30)->default('SL-'),
                    TextInput::make('next_no')->label(__('m01.next_no'))->numeric()->minValue(1)->default(1)->required(),
                    TextInput::make('padding')->label(__('m01.padding'))->numeric()->minValue(1)->maxValue(10)->default(4)->required(),
                    Toggle::make('reset_yearly')->label(__('m01.reset_yearly'))->default(true),
                    Toggle::make('is_active')->label(__('app.active'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label(__('app.company')),
                TextColumn::make('branch.name')->label(__('app.branch'))->default(__('m01.all_branches')),
                TextColumn::make('doc_type')->badge()->sortable(),
                TextColumn::make('prefix'),
                TextColumn::make('next_no')->numeric(),
                TextColumn::make('preview')
                    ->label(__('m01.next_preview'))
                    ->state(fn (NumberSeries $record): string => $record->formatNextPreview()),
                IconColumn::make('reset_yearly')->label(__('m01.reset_yearly'))->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNumberSeries::route('/'),
            'create' => Pages\CreateNumberSeries::route('/create'),
            'edit' => Pages\EditNumberSeries::route('/{record}/edit'),
        ];
    }
}
