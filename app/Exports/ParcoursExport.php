<?php

namespace App\Exports;

use App\Models\Profil;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ParcoursExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    private int $numero = 0;

    /**
     * @param  Collection<int, Profil>  $profils
     */
    public function __construct(private Collection $profils) {}

    public function title(): string
    {
        return 'Parcours collaborateurs';
    }

    /**
     * @return Collection<int, Profil>
     */
    public function collection(): Collection
    {
        return $this->profils;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return (new ParcoursModeleExport)->headings();
    }

    /**
     * @param  Profil  $profil
     * @return list<string|int|null>
     */
    public function map($profil): array
    {
        $this->numero++;
        $parRang = $profil->parcours->keyBy('rang');
        $actuel = $parRang->get(0);
        $ligne = [
            $this->numero,
            $profil->matricule,
            $profil->prenom,
            $profil->nom,
            $actuel?->poste,
            $actuel?->departement,
            $actuel?->date_debut?->format('d/m/Y'),
            $actuel?->date_fin?->format('d/m/Y'),
        ];

        for ($rang = 1; $rang <= 6; $rang++) {
            $etape = $parRang->get($rang);
            $ligne[] = $etape?->poste;
            $ligne[] = $etape?->date_debut?->format('d/m/Y');
            $ligne[] = $etape?->date_fin?->format('d/m/Y');
        }

        return $ligne;
    }
}
