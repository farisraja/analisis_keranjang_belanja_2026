<?php

namespace App\Exports;

use App\Models\AnalysisResult;
use App\Exports\Sheets\SummarySheet;
use App\Exports\Sheets\RulesSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AnalysisResultExport implements WithMultipleSheets
{
    protected $analysisResult;

    public function __construct(AnalysisResult $analysisResult)
    {
        $this->analysisResult = $analysisResult;
    }

    /**
     * @return array
     */
    public function sheets(): array
    {
        $sheets = [];

        $sheets[] = new SummarySheet($this->analysisResult);
        $sheets[] = new RulesSheet($this->analysisResult);

        return $sheets;
    }
}
