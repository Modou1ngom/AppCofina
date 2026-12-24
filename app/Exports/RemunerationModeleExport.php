<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class RemunerationModeleExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'NOVEMBRE';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Matricule',
            'Nom',
            'Prénom',
            'Département',
            'Date d\'embauche',
            'Unité',
            'Emploi occupé',
            'Qualification',
            'Salaire de base',
            'Sursalaire',
            'Salaire de Base',
            'Ancienneté',
            'Logement',
            'Affectation',
            'Interim',
            'Pm Exceptionnelle',
            'Commission',
            'Caisse',
            'Transport Imp.',
            '13 Mois',
            'Gratif',
            'Congés',
        ];
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        return [
            ['M0822', 'Ndiaye', 'Mamadou', 'IT', '15/03/2020', 'Siège', 'Analyste Support IT', 'Cadre', 300000, 50000, 350000, 10000, 20000, 0, 0, 0, 0, 0, 15000, 0, 0, 0],
        ];
    }
}
