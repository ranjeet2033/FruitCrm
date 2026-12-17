<?php

namespace App\Enums;

enum DocumentType: string
{
    case SALE = 'sale';
    case CHALLAN = 'challan';
    case PATTI = 'patti';
    case VOUCHER = 'voucher';
    case RECEIPT = 'receipt';
    case LOT = 'lot';

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::SALE => 'SL-',
            self::CHALLAN => 'CH-',
            self::PATTI => 'PT-',
            self::VOUCHER => 'JV-',
            self::RECEIPT => 'RC-',
            self::LOT => 'LOT-',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SALE => __('m01.doc_sale'),
            self::CHALLAN => __('m01.doc_challan'),
            self::PATTI => __('m01.doc_patti'),
            self::VOUCHER => __('m01.doc_voucher'),
            self::RECEIPT => __('m01.doc_receipt'),
            self::LOT => __('m04.lot'),
        };
    }
}
