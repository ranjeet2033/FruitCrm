<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class RawHeadingRowsImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $collection): void
    {
        // Handled cleanly via Excel::toCollection() in MasterImportService.
    }
}
