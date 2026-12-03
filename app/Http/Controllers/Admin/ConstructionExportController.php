<?php

namespace App\Http\Controllers\Admin;

use App\Modules\Constructions\Support\ConstructionExportService;
use App\Modules\Shared\Support\Export\SpreadsheetExporter;
use Illuminate\Http\Response;

class ConstructionExportController extends AdminController
{
    public function csv(ConstructionExportService $service, SpreadsheetExporter $exporter): Response
    {
        $this->ensureAdmin();

        $content = $exporter->toCsv($service->headers(), $service->rows());

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="constructions-export.csv"',
        ]);
    }

    public function xlsx(ConstructionExportService $service, SpreadsheetExporter $exporter): Response
    {
        $this->ensureAdmin();

        $content = $exporter->toXlsx($service->headers(), $service->rows());

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="constructions-export.xlsx"',
        ]);
    }
}
