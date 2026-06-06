<?php
namespace App\Exports;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
class CourtCasesExport implements FromCollection
{
    public function __construct(protected Collection $rows){}
    public function collection(): Collection { return $this->rows; }
}
