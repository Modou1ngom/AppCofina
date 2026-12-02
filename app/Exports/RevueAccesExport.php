<?php

namespace App\Exports;

use App\Models\Profil;
use App\Support\RevueAccesProfilResolver;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RevueAccesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    protected $query;

    public function __construct($query = null)
    {
        $this->query = $query ?? Profil::query();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Profil>
     */
    public function collection()
    {
        return $this->query->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'matricule',
            'Nom',
            'Prénom',
            'Entité',
            'Departement',
            'Site',
            'PROFIL',
            'Type de contrat',
            'Date de début contrat',
            'Date de fin contrat',
            'DATE DE DEPART',
            'Adresses Mail',
        ];
    }

    /**
     * @param  Profil  $profil
     * @return list<string>
     */
    public function map($profil): array
    {
        return [
            $profil->matricule,
            $profil->nom,
            $profil->prenom,
            $profil->entite ?? '',
            $profil->departement ?? '',
            $profil->site ?? '',
            RevueAccesProfilResolver::resolve($profil->fonction),
            $profil->type_contrat ?? '',
            $profil->date_debut_contrat ? $profil->date_debut_contrat->format('d/m/Y') : '',
            $profil->date_fin_contrat ? $profil->date_fin_contrat->format('d/m/Y') : '',
            $profil->date_sortie ? $profil->date_sortie->format('d/m/Y') : '',
            $profil->email ?? '',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A5F'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
