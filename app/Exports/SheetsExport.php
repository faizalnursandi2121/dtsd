<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SheetsExport implements WithMultipleSheets
{
    /** @param array<int, array{title:string, headings:array, rows:array}> $sheets */
    public function __construct(private array $sheets) {}

    public function sheets(): array
    {
        return array_map(fn ($s) => new ArrayExport($s['title'], $s['headings'], $s['rows']), $this->sheets);
    }
}
