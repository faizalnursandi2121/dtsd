<?php

namespace App\Services;

use App\Exports\SheetsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportHelper
{
    public static function respond(string $format, string $title, array $sheets, string $file)
    {
        $file = $file.'-'.now()->format('Ymd-His');
        if ($format === 'pdf') {
            return Pdf::loadView('exports.pdf', ['title' => $title, 'sheets' => $sheets])
                ->setPaper('a4', 'landscape')->download($file.'.pdf');
        }

        return Excel::download(new SheetsExport($sheets), $file.'.xlsx');
    }
}
