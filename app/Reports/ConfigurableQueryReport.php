<?php

namespace App\Reports;

use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class ConfigurableQueryReport extends BaseReport
{
    /**
     * @param  list<string>  $filters
     * @param  list<array{key: string, label: string, type?: string, align?: string}>  $columns
     */
    public function __construct(
        protected string $reportKey,
        protected string $reportCategory,
        protected string $reportTitle,
        protected array $filters,
        protected array $columns,
        protected Closure $queryBuilder,
        protected ?Closure $totalsBuilder = null,
        protected ?string $requiredPermission = null,
        protected bool $isOwnerOnly = false,
        protected ?Closure $drillDownResolver = null,
    ) {}

    public function key(): string
    {
        return $this->reportKey;
    }

    public function category(): string
    {
        return $this->reportCategory;
    }

    public function title(): string
    {
        return $this->reportTitle;
    }

    public function permission(): ?string
    {
        return $this->requiredPermission;
    }

    public function ownerOnly(): bool
    {
        return $this->isOwnerOnly;
    }

    public function filters(): array
    {
        return $this->filters;
    }

    public function columns(): array
    {
        return $this->columns;
    }

    public function query(array $filters): QueryBuilder|EloquentBuilder
    {
        return ($this->queryBuilder)($filters);
    }

    public function totals(array $filters): array
    {
        if (! $this->totalsBuilder) {
            return [];
        }

        return ($this->totalsBuilder)($filters);
    }

    public function drillDownUrl(object|array $row): ?string
    {
        if (! $this->drillDownResolver) {
            return null;
        }

        return ($this->drillDownResolver)($row);
    }
}
