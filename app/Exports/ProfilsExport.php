<?php

namespace App\Exports;

use App\Models\Profil;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProfilsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $query;

    public function __construct($query = null)
    {
        $this->query = $query;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = $this->query ?? Profil::query();

        return $query
            ->with(['nPlus1', 'nPlus2', 'responsableFonctionnel', 'filiale'])
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Matricule',
            'Matricule SIRH',
            'Nom',
            'Prénom',
            'Entité',
            'Filiale',
            'Nationalité',
            'Direction',
            'Département',
            'Site',
            'Pays',
            'Ville',
            'Mode de travail',
            'Date dernière affectation',
            'Genre',
            'Date de naissance',
            'Lieu de naissance',
            'Diplôme',
            'Âge',
            'Situation matrimoniale',
            'Nbre d\'enfant',
            'N° CNI',
            'Adresse',
            'Numéro de téléphone',
            'Téléphone professionnel',
            'Email professionnel',
            'Email personnel',
            'N° Compte',
            'Code agence',
            'Fonction',
            'Code poste',
            'Catégorie',
            'Poste REC',
            'Niveau REC',
            'Domaine REC',
            'Famille métier',
            'Niveau',
            'Équipe',
            'Front/Back',
            'Niveau hiérarchique',
            'Nombre supervisés',
            'N+1 (Nom Prénom)',
            'N+1 (Matricule)',
            'N+2 (Nom Prénom)',
            'N+2 (Matricule)',
            'Responsable fonctionnel',
            'Responsable fonctionnel (Matricule)',
            'Type de contrat',
            'Durée',
            'Date de début contrat',
            'Date de fin contrat',
            'Date d\'embauche',
            'Date d\'entrée dans l\'Établissement',
            'Date début essai',
            'Date fin essai',
            'Validation essai',
            'Statut professionnel',
            'Dossier à jour',
            'Ancienneté',
            'Date de départ',
            'Motifs',
            'Grade',
            'H',
            'N° Carte Assurance',
            'Adhésion assurance',
            'Assureur',
            'Taux de couverture',
            'Ayants droit',
            'Bénéficiaires assurance',
            'Statut',
            'Statut RH',
        ];
    }

    /**
     * @param  Profil  $profil
     * @return list<string|int|float|null>
     */
    public function map($profil): array
    {
        return [
            $profil->matricule,
            $profil->matricule_sirh ?? '',
            $profil->nom,
            $profil->prenom,
            $profil->entite ?? '',
            $profil->filiale?->nom ?? '',
            $profil->nationalite ?? '',
            $profil->direction ?? '',
            $profil->departement ?? '',
            $profil->site ?? '',
            $profil->pays ?? '',
            $profil->ville ?? '',
            $profil->mode_travail ?? '',
            $this->date($profil->date_derniere_affectation),
            $profil->genre ?? '',
            $this->date($profil->date_naissance),
            $profil->lieu_naissance ?? '',
            $profil->diplome ?? '',
            $profil->age ?? '',
            $profil->situation_matrimoniale ?? '',
            $profil->nombre_enfants ?? '',
            $profil->numero_cni ?? '',
            $profil->adresse ?? '',
            $profil->telephone ?? '',
            $profil->telephone_professionnel ?? '',
            $profil->email ?? '',
            $profil->email_personnel ?? '',
            $profil->numero_compte ?? '',
            $profil->code_agence ?? '',
            $profil->fonction ?? '',
            $profil->code_poste ?? '',
            $profil->categorie ?? '',
            $profil->poste_rec ?? '',
            $profil->niveau_rec ?? '',
            $profil->domaine_rec ?? '',
            $profil->famille_metier ?? '',
            $profil->niveau ?? '',
            $profil->equipe ?? '',
            $profil->type_office ?? '',
            $profil->niveau_hierarchique ?? '',
            $profil->nombre_supervises ?? '',
            $profil->nPlus1 ? trim($profil->nPlus1->prenom.' '.$profil->nPlus1->nom) : '',
            $profil->nPlus1?->matricule ?? '',
            $profil->nPlus2 ? trim($profil->nPlus2->prenom.' '.$profil->nPlus2->nom) : '',
            $profil->nPlus2?->matricule ?? '',
            $profil->responsableFonctionnel
                ? trim($profil->responsableFonctionnel->prenom.' '.$profil->responsableFonctionnel->nom)
                : '',
            $profil->responsableFonctionnel?->matricule ?? '',
            $profil->type_contrat ?? '',
            $profil->duree_contrat ?? '',
            $this->date($profil->date_debut_contrat),
            $this->date($profil->date_fin_contrat),
            $this->date($profil->date_embauche),
            $this->date($profil->date_entree),
            $this->date($profil->date_debut_essai),
            $this->date($profil->date_fin_essai),
            $profil->validation_essai ?? '',
            $profil->statut_professionnel ?? '',
            $profil->dossier_a_jour === null ? '' : ($profil->dossier_a_jour ? 'Oui' : 'Non'),
            $profil->anciennete ?? '',
            $this->date($profil->date_sortie),
            $profil->motif_depart ?? '',
            $profil->grade ?? '',
            $profil->h ?? '',
            $profil->numero_carte_assurance ?? '',
            $profil->adhesion_assurance === null ? '' : ($profil->adhesion_assurance ? 'Oui' : 'Non'),
            $profil->assureur ?? '',
            $profil->taux_couverture ?? '',
            $this->listePersonnes($profil->ayants_droit),
            $this->listePersonnes($profil->beneficiaires_assurance),
            $profil->statut ?? '',
            $profil->statut_rh ?? '',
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
                    'startColor' => ['rgb' => 'DC143C'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    private function date(mixed $valeur): string
    {
        if ($valeur === null || $valeur === '') {
            return '';
        }

        if (is_object($valeur) && method_exists($valeur, 'format')) {
            return $valeur->format('d/m/Y');
        }

        return (string) $valeur;
    }

    /**
     * @param  list<array{nom?: ?string, lien?: ?string, date_naissance?: ?string}>|null  $personnes
     */
    private function listePersonnes(?array $personnes): string
    {
        if ($personnes === null || $personnes === []) {
            return '';
        }

        return collect($personnes)
            ->map(function (array $personne): string {
                $nom = trim((string) ($personne['nom'] ?? ''));
                if ($nom === '') {
                    return '';
                }
                $lien = trim((string) ($personne['lien'] ?? ''));
                $naissance = trim((string) ($personne['date_naissance'] ?? ''));
                $extra = collect([$lien, $naissance])->filter()->implode(', ');

                return $extra !== '' ? "{$nom} ({$extra})" : $nom;
            })
            ->filter()
            ->implode(' ; ');
    }
}
