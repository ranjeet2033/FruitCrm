<?php

namespace App\Enums;

enum AccountNature: string
{
    case ASSET = 'asset';
    case LIABILITY = 'liability';
    case INCOME = 'income';
    case EXPENSE = 'expense';
    case CAPITAL = 'capital';

    public function label(): string
    {
        return match ($this) {
            self::ASSET => __('m12.nature_asset'),
            self::LIABILITY => __('m12.nature_liability'),
            self::INCOME => __('m12.nature_income'),
            self::EXPENSE => __('m12.nature_expense'),
            self::CAPITAL => __('m12.nature_capital'),
        };
    }

    public function isBalanceSheet(): bool
    {
        return in_array($this, [self::ASSET, self::LIABILITY, self::CAPITAL], true);
    }

    public function isProfitAndLoss(): bool
    {
        return in_array($this, [self::INCOME, self::EXPENSE], true);
    }

    public function defaultDrCr(): DrCr
    {
        return in_array($this, [self::ASSET, self::EXPENSE], true) ? DrCr::DR : DrCr::CR;
    }
}
