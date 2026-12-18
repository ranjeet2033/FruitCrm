<?php

namespace App\Enums;

enum PrintDocType: string
{
    case CUSTOMER_BILL = 'customer_bill';
    case DAILY_CONSOLIDATED_BILL = 'daily_consolidated_bill';
    case SUPPLIER_PATTI = 'supplier_patti';
    case CHALLAN = 'challan';
    case RECEIPT = 'receipt';
    case PAYMENT_VOUCHER = 'payment_voucher';
    case CUSTOMER_STATEMENT = 'customer_statement';
    case CRATE_STATEMENT = 'crate_statement';
    case CHEQUE = 'cheque';

    public function label(): string
    {
        return __('m09_m25.doc_' . $this->value);
    }
}
