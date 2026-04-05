<?php

namespace App\Exports\Sheets;

use App\Models\AnalysisResult;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use Illuminate\Support\Collection;

class RulesSheet implements FromCollection, WithTitle, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithMapping
{
    protected $result;

    public function __construct(AnalysisResult $result)
    {
        $this->result = $result;
    }

    public function collection()
    {
        $rules = $this->result->rules_found['final_rules'] ?? [];
        return new Collection($rules);
    }

    public function map($rule): array
    {
        // Add serial number logic in collection processing or use row index
        // Since map is per row, we can't easily get index without keys.
        // Let's assume the controller/service returns indexed array or we re-index.
        static $index = 0;
        $index++;

        $lift = $rule['lift'];
        $keterangan = $lift > 1 ? 'Positif (Kuat)' : ($lift < 1 ? 'Negatif (Lemah)' : 'Netral');

        return [
            $index,
            $rule['antecedent'],
            $rule['consequent'],
            $rule['support'],    // Raw value for formatting
            $rule['confidence'], // Raw value for formatting
            $rule['lift'],       // Raw value for formatting
            $keterangan
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'Antecedent (Jika beli...)',
            'Consequent (Maka beli...)',
            'Support',
            'Confidence',
            'Lift Ratio',
            'Keterangan'
        ];
    }

    public function title(): string
    {
        return 'Association Rules';
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_PERCENTAGE_00, // Support
            'E' => NumberFormat::FORMAT_PERCENTAGE_00, // Confidence
            'F' => '0.00',                             // Lift Ratio
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Bold Header
        $sheet->getStyle('1')->getFont()->setBold(true);
        
        // Borders for Header
        $sheet->getStyle('A1:G1')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Conditional Formatting for Lift Ratio (Column F)
        // Green for Lift > 1
        $conditional1 = new \PhpOffice\PhpSpreadsheet\Style\Conditional();
        $conditional1->setConditionType(\PhpOffice\PhpSpreadsheet\Style\Conditional::CONDITION_CELLIS);
        $conditional1->setOperatorType(\PhpOffice\PhpSpreadsheet\Style\Conditional::OPERATOR_GREATERTHAN);
        $conditional1->addCondition('1');
        $conditional1->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('C6EFCE'); // Light Green
        $conditional1->getStyle()->getFont()->setColor(new Color(Color::COLOR_DARKGREEN));

        // Red/Yellow for Lift < 1
        $conditional2 = new \PhpOffice\PhpSpreadsheet\Style\Conditional();
        $conditional2->setConditionType(\PhpOffice\PhpSpreadsheet\Style\Conditional::CONDITION_CELLIS);
        $conditional2->setOperatorType(\PhpOffice\PhpSpreadsheet\Style\Conditional::OPERATOR_LESSTHAN);
        $conditional2->addCondition('1');
        $conditional2->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFC7CE'); // Light Red
        $conditional2->getStyle()->getFont()->setColor(new Color(Color::COLOR_DARKRED));

        $sheet->getStyle('F2:F10000')->setConditionalStyles([$conditional1, $conditional2]);

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
