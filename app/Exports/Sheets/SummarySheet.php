<?php

namespace App\Exports\Sheets;

use App\Models\AnalysisResult;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class SummarySheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles
{
    protected $result;

    public function __construct(AnalysisResult $result)
    {
        $this->result = $result;
    }

    public function collection()
    {
        $rulesCount = isset($this->result->rules_found['final_rules']) 
            ? count($this->result->rules_found['final_rules']) 
            : 0;

        return new Collection([
            ['Tanggal Analisis', $this->result->created_at->format('d F Y H:i:s')],
            ['Algoritma', ucfirst($this->result->algorithm_type)],
            ['Min Support', $this->result->parameters['min_support'] . ' (' . ($this->result->parameters['min_support'] * 100) . '%)'],
            ['Min Confidence', $this->result->parameters['min_confidence'] . ' (' . ($this->result->parameters['min_confidence'] * 100) . '%)'],
            ['Waktu Eksekusi', $this->result->execution_time . ' detik'],
            ['Penggunaan Memori', $this->result->memory_usage . ' MB'],
            ['Total Transaksi', $this->result->rules_found['total_transactions'] ?? 0],
            ['Total Rules Ditemukan', $rulesCount],
        ]);
    }

    public function headings(): array
    {
        return ['Parameter', 'Nilai'];
    }

    public function title(): string
    {
        return 'Summary & Metrics';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1    => ['font' => ['bold' => true, 'size' => 12]],
            'A'  => ['font' => ['bold' => true]],
        ];
    }
}
