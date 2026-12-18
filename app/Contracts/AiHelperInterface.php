<?php

namespace App\Contracts;

interface AiHelperInterface
{
    /**
     * Parse natural-language Hindi/English quick sale text into a confirmation-required draft.
     *
     * @return array{enabled: bool, party_query: ?string, qty: ?string, unit: ?string, item_query: ?string, rate: ?string, requires_confirmation: bool}
     */
    public function parseQuickEntryText(string $text, int $companyId): array;

    /**
     * Extract draft fields from OCR text of a challan or cheque.
     *
     * @return array{enabled: bool, doc_no: ?string, amount: ?string, date: ?string, requires_confirmation: bool}
     */
    public function parseChallanOrChequeOcr(string $ocrText, int $companyId): array;
}
