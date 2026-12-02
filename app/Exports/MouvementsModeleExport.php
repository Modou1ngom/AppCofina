<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MouvementsModeleExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Matricule',
            'Prénom',
            'Nom',
            'Type',
            'Date',
            'Fonction avant',
            'Fonction après',
            'Département avant',
            'Département après',
            'Site avant',
            'Site après',
            'Motif',
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            [
                'M0935',
                'Makhaina',
                'AIDARA',
                'Changement de poste',
                '09/11/2026',
                'Stagiaire Gestionnaire Polyvalent',
                'Gestionnaire Polyvalent',
                'EXPLOITATION',
                'EXPLOITATION',
                'Dakar',
                'Dakar',
                'Promotion',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F2744'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
