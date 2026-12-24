<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ParcoursModeleExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Parcours collaborateurs';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $colonnes = [
            'N°',
            'Matricule',
            'Prénom',
            'Nom',
            'Poste actuel',
            'Département',
            'Date début',
            'Date fin',
        ];

        for ($rang = 1; $rang <= 6; $rang++) {
            $colonnes[] = 'Poste antérieur '.$rang;
            $colonnes[] = 'Date début '.$rang;
            $colonnes[] = 'Date fin '.$rang;
        }

        return $colonnes;
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        return [[
            1,
            'M0024',
            'Cheikh Ahmed Tidiane',
            'Ndiaye',
            'Directeur Grands Comptes',
            'Exploitation mésofinance',
            '01/04/2025',
            '',
            'Directeur des Opérations',
            '01/10/2024',
            '31/03/2025',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ]];
    }
}
