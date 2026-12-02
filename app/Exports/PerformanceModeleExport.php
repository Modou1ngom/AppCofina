<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PerformanceModeleExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Prenom', 'Nom', 'Email', 'Statut Evaluation', 'Note finale', 'Positionnement'];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['Awa', 'Diop', 'awa.diop@cofina.sn', 'Validée', '16', 'Talent'],
        ];
    }
}
