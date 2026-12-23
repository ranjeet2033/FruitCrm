<?php

namespace App\Reports;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

abstract class BaseReport
{
    abstract public function key(): string;

    abstract public function category(): string;

    abstract public function title(): string;

    public function permission(): ?string
    {
        return null;
    }

    public function ownerOnly(): bool
    {
        return false;
    }

    public function canView(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->ownerOnly()) {
            return $user->hasAnyRole(['Super Admin', 'Owner']);
        }

        if ($user->hasAnyRole(['Super Admin', 'Owner'])) {
            return true;
        }

        $perm = $this->permission();

        return $perm === null || $user->can($perm);
    }

    /**
     * @return list<string>
     */
    public function filters(): array
    {
        return ['date_range'];
    }

    /**
     * @return list<array{key: string, label: string, type?: string, align?: string}>
     */
    abstract public function columns(): array;

    abstract public function query(array $filters): QueryBuilder|EloquentBuilder;

    /**
     * @return array<string, string|int|float>
     */
    public function totals(array $filters): array
    {
        return [];
    }

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($perPage);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function exportRows(array $filters, int $limit = 10000): array
    {
        $rows = $this->query($filters)->limit($limit)->get();
        $cols = $this->columns();
        $out = [];

        foreach ($rows as $row) {
            $item = [];
            foreach ($cols as $col) {
                $k = $col['key'];
                $val = is_array($row) ? ($row[$k] ?? '') : ($row->{$k} ?? '');
                $item[$k] = $val;
            }
            $out[] = $item;
        }

        return $out;
    }

    public function drillDownUrl(object|array $row): ?string
    {
        return null;
    }
}
