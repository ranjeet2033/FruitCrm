<?php

namespace App\Enums;

enum VoucherType: string
{
    case RECEIPT = 'receipt';
    case PAYMENT = 'payment';
    case JOURNAL = 'journal';
    case CONTRA = 'contra';
    case DEBIT_NOTE = 'debit_note';
    case CREDIT_NOTE = 'credit_note';
    case SALE = 'sale';
    case PURCHASE = 'purchase';
    case PATTI = 'patti';
    case EXPENSE = 'expense';
    case OPENING = 'opening';
    case REVERSAL = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::RECEIPT => __('m12.vt_receipt'),
            self::PAYMENT => __('m12.vt_payment'),
            self::JOURNAL => __('m12.vt_journal'),
            self::CONTRA => __('m12.vt_contra'),
            self::DEBIT_NOTE => __('m12.vt_debit_note'),
            self::CREDIT_NOTE => __('m12.vt_credit_note'),
            self::SALE => __('m12.vt_sale'),
            self::PURCHASE => __('m12.vt_purchase'),
            self::PATTI => __('m12.vt_patti'),
            self::EXPENSE => __('m12.vt_expense'),
            self::OPENING => __('m12.vt_opening'),
            self::REVERSAL => __('m12.vt_reversal'),
        };
    }

    /**
     * @return list<self>
     */
    public static function manualTypes(): array
    {
        return [
            self::RECEIPT,
            self::PAYMENT,
            self::JOURNAL,
            self::CONTRA,
            self::DEBIT_NOTE,
            self::CREDIT_NOTE,
        ];
    }
}
