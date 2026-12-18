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
    case STOCK_TRANSFER = 'stock_transfer';
    case STOCK_ADJUSTMENT = 'stock_adjustment';
    case RETAIL_PURCHASE = 'retail_purchase';
    case RETAIL_SALE = 'retail_sale';
    case RETAIL_RETURN = 'retail_return';

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::SALE => 'SL-',
            self::CHALLAN => 'CH-',
            self::PATTI => 'PT-',
            self::VOUCHER => 'JV-',
            self::RECEIPT => 'RC-',
            self::LOT => 'LOT-',
            self::STOCK_TRANSFER => 'ST-',
            self::STOCK_ADJUSTMENT => 'SA-',
            self::RETAIL_PURCHASE => 'RP-',
            self::RETAIL_SALE => 'POS-',
            self::RETAIL_RETURN => 'PR-',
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
            self::STOCK_TRANSFER => __('m05.stock_transfer'),
            self::STOCK_ADJUSTMENT => __('m05.stock_adjustment'),
            self::RETAIL_PURCHASE => __('m15.retail_purchase_bill'),
            self::RETAIL_SALE => __('m15.title'),
            self::RETAIL_RETURN => __('m15.return_mode'),
        };
    }
}
