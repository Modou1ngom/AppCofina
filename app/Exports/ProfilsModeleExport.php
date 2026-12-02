<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProfilsModeleExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return (new ProfilsExport)->headings();
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $exemple = [
            'M0001',
            '801',
            'Dupont',
            'Jean',
            'COFINA Sénégal',
            'Sénégal',
            'Sénégalaise',
            'SUPPORT',
            'IT',
            'Dakar',
            'Sénégal',
            'Dakar',
            'Présentiel',
            '01/01/2024',
            'Homme',
            '15/03/1990',
            'Dakar',
            'Master',
            '36',
            'Célibataire',
            '0',
            '1234567890123',
            'Almadies',
            '+221771234567',
            '+221338000000',
            'jean.dupont@cofina.sn',
            'jean.dupont@gmail.com',
            'SN123456',
            '001',
            'Directeur',
            'DIR-IT',
            'Cadre',
            'Directeur IT',
            'N3',
            'Digital',
            'Informatique',
            'Manager',
            'Direction IT',
            'Back Office',
            'N-2',
            '5',
            'Marie Martin',
            'M0002',
            '',
            '',
            '',
            '',
            'CDI',
            '',
            '01/01/2020',
            '',
            '01/01/2020',
            '01/01/2020',
            '',
            '',
            '',
            'Titulaire',
            'Oui',
            '6 ans',
            '',
            '',
            '',
            '',
            'ASS-001',
            'Oui',
            'NSIA',
            '80%',
            '',
            '',
            'actif',
            '',
        ];

        $attendu = count($this->headings());
        if (count($exemple) < $attendu) {
            $exemple = array_pad($exemple, $attendu, '');
        } elseif (count($exemple) > $attendu) {
            $exemple = array_slice($exemple, 0, $attendu);
        }

        return [$exemple];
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
                    'startColor' => ['rgb' => 'DC143C'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
