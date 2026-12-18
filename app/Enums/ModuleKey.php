<?php

namespace App\Enums;

enum ModuleKey: string
{
    case DASHBOARD = 'dashboard';
    case MASTERS = 'masters';
    case INWARD = 'inward';
    case SALES = 'sales';
    case PATTI = 'patti';
    case COLLECTION = 'collection';
    case STOCK = 'stock';
    case CRATES = 'crates';
    case ACCOUNTS = 'accounts';
    case EXPENSES = 'expenses';
    case REPORTS = 'reports';
    case STAFF = 'staff';
    case SETTINGS = 'settings';

    public function permission(): string
    {
        return $this->value . '.view';
    }

    public function group(): string
    {
        return match ($this) {
            self::DASHBOARD => 'overview',
            self::MASTERS => 'masters',
            self::INWARD, self::SALES, self::PATTI, self::COLLECTION => 'trading',
            self::STOCK, self::CRATES => 'inventory',
            self::ACCOUNTS, self::EXPENSES, self::REPORTS => 'finance',
            self::STAFF, self::SETTINGS => 'administration',
        };
    }

    public function translationKey(): string
    {
        return 'menu.' . $this->value;
    }

    public function routeName(): string
    {
        return $this === self::DASHBOARD ? 'dashboard' : 'modules.show';
    }

    public function url(): string
    {
        return match ($this) {
            self::DASHBOARD => route('dashboard'),
            self::INWARD => route('inward.challans.index'),
            self::SALES => route('sales.pos'),
            self::PATTI => '/admin/patti-manager-page',
            self::COLLECTION => route('collection.receipt'),
            self::STOCK => '/admin/lot-management-page',
            self::CRATES => '/admin/crate-management-page',
            self::EXPENSES => '/admin/expense-manager-page',
            self::STAFF => '/admin/staff-and-labour-page',
            default => route('modules.show', ['module' => $this->value]),
        };
    }

    /**
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::cases() as $module) {
            $groups[$module->group()][] = $module;
        }

        return $groups;
    }
}
