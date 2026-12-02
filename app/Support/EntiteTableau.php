<?php

namespace App\Support;

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Direction;
use App\Models\Profil;
use App\Models\ProfilEvaluation;
use App\Models\ProfilMouvement;
use App\Models\ProfilRemuneration;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class EntiteTableau
{
    private const CHAMPS_PERSONNE = 'id,prenom,nom,matricule,fonction,photo_identite_chemin,filiale_id';

    /**
     * @return array<string, mixed>
     */
    public function pourDirection(Direction $direction, User $user, int $anneeDemandee): array
    {
        $direction->load([
            'responsable:'.self::CHAMPS_PERSONNE,
            'departements' => fn ($query) => $query
                ->orderBy('nom')
                ->with('responsable:'.self::CHAMPS_PERSONNE),
        ]);

        $profils = $this->profilsRattaches('direction', $direction->nom, $direction->responsable_id, $user);
        $admin = $user->isAdmin();
        $enfants = $direction->departements->map(fn (Departement $departement) => [
            'id' => 'departement-'.$departement->id,
            'type' => 'Département',
            'nom' => $departement->nom,
            'href' => $admin ? '/departements/'.$departement->id : null,
            'responsable' => $departement->responsable,
            'cle' => 'departement',
            'valeur' => $departement->nom,
        ]);

        return $this->assembler([
            'type' => 'direction',
            'type_libelle' => 'Direction',
            'id' => $direction->id,
            'nom' => $direction->nom,
            'description' => $direction->description,
            'actif' => (bool) $direction->actif,
            'parent' => null,
            'modifier_href' => $admin ? '/directions/'.$direction->id.'/edit' : null,
            'enfants_libelle' => 'Départements',
            'sans_enfant_libelle' => 'Sans département',
        ], $direction->responsable, $profils, $enfants, $user, $anneeDemandee);
    }

    /**
     * @return array<string, mixed>
     */
    public function pourDepartement(Departement $departement, User $user, int $anneeDemandee): array
    {
        $departement->load([
            'responsable:'.self::CHAMPS_PERSONNE,
            'directionRattachee:id,nom',
        ]);

        $profils = $this->profilsRattaches('departement', $departement->nom, $departement->responsable_departement_id, $user);
        $admin = $user->isAdmin();
        $services = Service::query()
            ->where('departement_id', $departement->id)
            ->with('responsable:'.self::CHAMPS_PERSONNE)
            ->orderBy('nom')
            ->get()
            ->map(fn (Service $service) => [
                'id' => 'service-'.$service->id,
                'type' => 'Service',
                'nom' => $service->nom,
                'href' => $admin ? '/services/'.$service->id : null,
                'responsable' => $service->responsable,
                'cle' => null,
                'valeur' => null,
            ]);
        $agences = Agence::query()
            ->where('departement_id', $departement->id)
            ->with('chefAgence:'.self::CHAMPS_PERSONNE)
            ->orderBy('nom')
            ->get()
            ->map(fn (Agence $agence) => [
                'id' => 'agence-'.$agence->id,
                'type' => 'Agence',
                'nom' => $agence->nom,
                'href' => $admin ? '/agences/'.$agence->id : null,
                'responsable' => $agence->chefAgence,
                'cle' => 'site',
                'valeur' => $agence->nom,
            ]);

        $direction = $departement->directionRattachee;

        return $this->assembler([
            'type' => 'departement',
            'type_libelle' => 'Département',
            'id' => $departement->id,
            'nom' => $departement->nom,
            'description' => $departement->description,
            'actif' => (bool) $departement->actif,
            'parent' => $direction ? [
                'nom' => $direction->nom,
                'href' => $admin ? '/directions/'.$direction->id : null,
            ] : null,
            'modifier_href' => $admin ? '/departements/'.$departement->id.'/edit' : null,
            'enfants_libelle' => 'Services et agences',
            'sans_enfant_libelle' => 'Sans service ni agence',
        ], $departement->responsable, $profils, $services->concat($agences)->values(), $user, $anneeDemandee);
    }

    /**
     * @param  array<string, mixed>  $entite
     * @param  Collection<int, Profil>  $profils
     * @param  Collection<int, array<string, mixed>>  $enfants
     * @return array<string, mixed>
     */
    private function assembler(array $entite, ?Profil $responsable, Collection $profils, Collection $enfants, User $user, int $anneeDemandee): array
    {
        $ids = $profils->pluck('id');
        $peutVoirRemuneration = StaffDossierEtapes::peutVoirRemuneration($user);
        $peutVoirPerformance = StaffDossierEtapes::peutVoirPerformance($user);
        $remunerations = $ids->isEmpty() || ! $peutVoirRemuneration
            ? collect()
            : ProfilRemuneration::query()
                ->whereIn('profil_id', $ids)
                ->orderBy('date_effet')
                ->orderBy('id')
                ->get(['id', 'profil_id', 'date_effet', 'nouveau_brut', 'motif']);
        $evaluations = $ids->isEmpty() || ! $peutVoirPerformance
            ? collect()
            : ProfilEvaluation::query()
                ->whereIn('profil_id', $ids)
                ->orderByDesc('annee')
                ->orderByDesc('id')
                ->get(['id', 'profil_id', 'annee', 'statut_evaluation', 'note_finale', 'positionnement', 'position_9box_actuelle', 'mdv_actuel', 'risque_depart', 'created_at']);
        $mouvements = $ids->isEmpty()
            ? collect()
            : ProfilMouvement::query()
                ->whereIn('profil_id', $ids)
                ->where('type', ProfilMouvement::TYPE_CHANGEMENT_POSTE)
                ->orderByDesc('date_effet')
                ->get(['id', 'profil_id', 'type', 'date_effet', 'fonction_avant', 'fonction_apres', 'departement_avant', 'departement_apres']);

        $anneesConnues = $this->anneesConnues($profils, $remunerations, $evaluations);
        $annee = max(min($anneesConnues), min(max($anneesConnues), $anneeDemandee));
        $jour = $this->jour($annee);
        $jourPrecedent = Carbon::create($annee - 1, 12, 31)->endOfDay();
        $presents = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $annee))->values();
        $precedents = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $annee - 1))->count();

        $masse = $this->masseAu($presents, $remunerations, $jour);
        $massePrecedente = $this->masseAu(
            $profils->filter(fn (Profil $profil) => $this->rattache($profil, $annee - 1)),
            $remunerations,
            $jourPrecedent,
        );
        $peutVoirSalaire = $peutVoirRemuneration;
        $masseDisponible = $peutVoirSalaire && $masse['couverts'] > 0;

        $premiere = $this->premiereAnnee($profils, $remunerations, $annee);
        if ($premiere === null && $presents->isNotEmpty()) {
            $premiere = $annee;
        }
        $effectifParAnnee = [];
        $masseParAnnee = [];
        if ($premiere !== null) {
            for ($cursor = $premiere; $cursor <= $annee; $cursor++) {
                $instant = $this->jour($cursor);
                $groupe = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $cursor));
                $effectifParAnnee[] = ['annee' => $cursor, 'valeur' => $groupe->count()];
                if ($peutVoirSalaire) {
                    $masseParAnnee[] = [
                        'annee' => $cursor,
                        'valeur' => round($this->masseAu($groupe, $remunerations, $instant)['total'], 2),
                    ];
                }
            }
        }

        $enfantsTableau = $this->enfants($enfants, $presents, $user);
        $peutOuvrirProfils = $user->isAdmin() || $user->isRh() || $user->isResponsableRh();

        return [
            'entite' => $entite,
            'responsable' => $this->personne($responsable, $user),
            'peut_ouvrir_profils' => $peutOuvrirProfils,
            'annee' => $annee,
            'annee_precedente' => $annee - 1,
            'annees' => $anneesConnues,
            'peut_voir_salaire' => $peutVoirSalaire,
            'kpis' => [
                'collaborateurs' => $presents->count(),
                'collaborateurs_variation' => $this->variation((float) $presents->count(), (float) $precedents),
                'masse_annuelle' => $masseDisponible ? round($masse['total'], 2) : null,
                'masse_variation' => $masseDisponible ? $this->variation($masse['total'], $massePrecedente['total']) : null,
                'masse_couverts' => $masseDisponible ? $masse['couverts'] : 0,
                'performance' => $this->performanceMoyenne($evaluations, $presents, $annee),
            ],
            'indicateurs' => [
                ['libelle' => 'Collaborateurs', 'valeur' => $presents->count()],
                ['libelle' => $entite['enfants_libelle'], 'valeur' => $enfantsTableau->count()],
                ['libelle' => 'Actifs', 'valeur' => $presents->filter(fn (Profil $profil) => mb_strtolower((string) $profil->statut) === 'actif')->count()],
                ['libelle' => $entite['sans_enfant_libelle'], 'valeur' => $this->sansEnfant($presents, $enfants)],
            ],
            'enfants' => $enfantsTableau,
            'membres' => $presents->map(fn (Profil $profil) => [
                'id' => $profil->id,
                'prenom' => $profil->prenom,
                'nom' => $profil->nom,
                'matricule' => $profil->matricule,
                'fonction' => $profil->fonction,
                'categorie' => $profil->categorie,
                'departement' => $profil->departement,
                'site' => $profil->site,
                'date_entree' => $profil->date_entree?->toDateString(),
                'statut' => $profil->statut,
                'photo' => $this->photoVisible($user, $profil),
            ])->values(),
            'effectif_par_annee' => $effectifParAnnee,
            'masse_par_annee' => $masseParAnnee,
            'repartition' => $masseDisponible ? $this->repartition($masse['par_categorie'], $masse['total']) : [],
            'evaluations' => $evaluations
                ->filter(fn (ProfilEvaluation $evaluation) => $evaluation->annee === null || (int) $evaluation->annee === $annee)
                ->map(function (ProfilEvaluation $evaluation) use ($profils) {
                    $profil = $profils->firstWhere('id', $evaluation->profil_id);

                    return [
                        'id' => $evaluation->id,
                        'profil_id' => $evaluation->profil_id,
                        'prenom' => $profil?->prenom,
                        'nom' => $profil?->nom,
                        'annee' => $evaluation->annee,
                        'statut' => $evaluation->statut_evaluation,
                        'note' => $evaluation->note_finale,
                        'positionnement' => $evaluation->positionnement ?: $evaluation->position_9box_actuelle,
                        'position' => $evaluation->positionnement ?: $evaluation->position_9box_actuelle,
                        'mdv' => $evaluation->mdv_actuel,
                        'risque' => $evaluation->risqueLabel(),
                    ];
                })->values(),
            'historique' => $this->historique($profils, $mouvements, $peutVoirSalaire ? $remunerations : collect(), $evaluations),
        ];
    }

    /**
     * @return Collection<int, Profil>
     */
    private function profilsRattaches(string $colonne, string $valeur, ?int $responsableId, User $user): Collection
    {
        $query = Profil::query();
        $user->profilCollaborateurAssocie();
        $estResponsable = $responsableId !== null && $user->profil?->id === $responsableId;

        if ($estResponsable && ! $user->isSuperAdmin()) {
            $autorisees = $user->allowedFilialeIds();
            if ($autorisees !== null && $autorisees !== []) {
                $query->whereIn('filiale_id', $autorisees);
            }
        } else {
            $user->applyProfilVisibilityScope($query);
        }

        $query->whereRaw("lower(trim({$colonne})) = ?", [mb_strtolower(trim($valeur))]);

        return $query->orderBy('nom')->orderBy('prenom')->get([
            'id',
            'prenom',
            'nom',
            'matricule',
            'fonction',
            'categorie',
            'departement',
            'site',
            'date_entree',
            'date_sortie',
            'statut',
            'photo_identite_chemin',
            'filiale_id',
        ]);
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  Collection<int, ProfilRemuneration>  $remunerations
     * @param  Collection<int, ProfilEvaluation>  $evaluations
     * @return list<int>
     */
    private function performanceMoyenne(Collection $evaluations, Collection $presents, int $annee): ?float
    {
        $ids = $presents->pluck('id');
        $notes = $evaluations
            ->filter(fn (ProfilEvaluation $evaluation) => $ids->contains($evaluation->profil_id) && (int) $evaluation->annee === $annee)
            ->map(fn (ProfilEvaluation $evaluation) => ProfilEvaluation::noteNumerique($evaluation->note_finale))
            ->filter(fn (?float $note) => $note !== null);

        return $notes->isEmpty() ? null : round((float) $notes->avg(), 1);
    }

    private function anneesConnues(Collection $profils, Collection $remunerations, Collection $evaluations): array
    {
        $annees = [now()->year];
        foreach ($profils as $profil) {
            if ($profil->date_entree) {
                $annees[] = (int) $profil->date_entree->year;
            }
            if ($profil->date_sortie) {
                $annees[] = (int) $profil->date_sortie->year;
            }
        }
        foreach ($remunerations as $remuneration) {
            $annees[] = (int) $remuneration->date_effet->year;
        }
        foreach ($evaluations as $evaluation) {
            if ($evaluation->annee) {
                $annees[] = (int) $evaluation->annee;
            }
        }

        $annees = array_values(array_filter($annees, fn (int $annee) => $annee >= 2000 && $annee <= now()->year));

        return range(min($annees), max($annees));
    }

    private function jour(int $annee): Carbon
    {
        if ($annee === now()->year) {
            return now();
        }

        return Carbon::create($annee, 12, 31)->endOfDay();
    }

    private function rattache(Profil $profil, int $annee): bool
    {
        $debut = Carbon::create($annee, 1, 1)->startOfDay();
        $fin = Carbon::create($annee, 12, 31)->startOfDay();

        if ($profil->date_sortie !== null && $profil->date_sortie->copy()->startOfDay()->lt($debut)) {
            return false;
        }

        if ($annee === now()->year && $profil->date_sortie !== null && $profil->date_sortie->copy()->startOfDay()->lt(now()->startOfDay())) {
            return false;
        }

        if ($profil->date_entree === null) {
            return $annee === now()->year;
        }

        return $profil->date_entree->copy()->startOfDay()->lte($fin);
    }

    /**
     * @param  Collection<int, Profil>  $presents
     * @param  Collection<int, ProfilRemuneration>  $remunerations
     * @return array{total: float, couverts: int, par_categorie: array<string, float>}
     */
    private function masseAu(Collection $presents, Collection $remunerations, Carbon $jour): array
    {
        $total = 0.0;
        $couverts = 0;
        $parCategorie = [];

        foreach ($presents as $profil) {
            $brut = $this->brutAu($remunerations, $profil->id, $jour);
            if ($brut === null || $brut <= 0) {
                continue;
            }

            $annuel = $brut * 12;
            $total += $annuel;
            $couverts++;
            $categorie = trim((string) $profil->categorie);
            $cle = $categorie !== '' ? $categorie : 'Non renseignée';
            $parCategorie[$cle] = ($parCategorie[$cle] ?? 0) + $annuel;
        }

        return [
            'total' => $total,
            'couverts' => $couverts,
            'par_categorie' => $parCategorie,
        ];
    }

    /**
     * @param  Collection<int, ProfilRemuneration>  $remunerations
     */
    private function brutAu(Collection $remunerations, int $profilId, Carbon $jour): ?float
    {
        $retenue = null;
        foreach ($remunerations as $remuneration) {
            if ($remuneration->profil_id !== $profilId) {
                continue;
            }
            if ($remuneration->date_effet->copy()->startOfDay()->gt($jour->copy()->startOfDay())) {
                continue;
            }
            $retenue = $remuneration;
        }

        return $retenue ? (float) $retenue->nouveau_brut : null;
    }

    private function variation(float $courant, float $precedent): ?float
    {
        if ($precedent <= 0) {
            return null;
        }

        return round((($courant - $precedent) / $precedent) * 100, 1);
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  Collection<int, ProfilRemuneration>  $remunerations
     */
    private function premiereAnnee(Collection $profils, Collection $remunerations, int $annee): ?int
    {
        $annees = [];
        foreach ($profils as $profil) {
            if ($profil->date_entree && (int) $profil->date_entree->year <= $annee && (int) $profil->date_entree->year >= 2000) {
                $annees[] = (int) $profil->date_entree->year;
            }
        }
        foreach ($remunerations as $remuneration) {
            $an = (int) $remuneration->date_effet->year;
            if ($an <= $annee && $an >= 2000) {
                $annees[] = $an;
            }
        }

        return $annees === [] ? null : min($annees);
    }

    /**
     * L'effectif d'un service reste inconnu : les fiches ne portent pas encore de service.
     *
     * @param  Collection<int, array<string, mixed>>  $enfants
     * @param  Collection<int, Profil>  $presents
     * @return Collection<int, array<string, mixed>>
     */
    private function enfants(Collection $enfants, Collection $presents, User $user): Collection
    {
        return $enfants->map(function (array $enfant) use ($presents, $user) {
            $effectif = null;
            if ($enfant['cle'] !== null) {
                $valeur = mb_strtolower(trim((string) $enfant['valeur']));
                $effectif = $presents->filter(fn (Profil $profil) => mb_strtolower(trim((string) $profil->{$enfant['cle']})) === $valeur)->count();
            }

            return [
                'id' => $enfant['id'],
                'type' => $enfant['type'],
                'nom' => $enfant['nom'],
                'href' => $enfant['href'],
                'effectif' => $effectif,
                'responsable' => $this->personne($enfant['responsable'], $user),
            ];
        })->values();
    }

    /**
     * @param  Collection<int, Profil>  $presents
     * @param  Collection<int, array<string, mixed>>  $enfants
     */
    private function sansEnfant(Collection $presents, Collection $enfants): ?int
    {
        $parCle = $enfants
            ->filter(fn (array $enfant) => $enfant['cle'] !== null)
            ->groupBy('cle')
            ->map(fn (Collection $groupe) => $groupe->map(fn (array $enfant) => mb_strtolower(trim((string) $enfant['valeur'])))->all());

        if ($parCle->isEmpty()) {
            return $enfants->isEmpty() ? $presents->count() : null;
        }

        return $presents->filter(function (Profil $profil) use ($parCle) {
            foreach ($parCle as $cle => $valeurs) {
                if (in_array(mb_strtolower(trim((string) $profil->{$cle})), $valeurs, true)) {
                    return false;
                }
            }

            return true;
        })->count();
    }

    /**
     * @param  array<string, float>  $parCategorie
     * @return list<array{libelle: string, montant: float, part: float}>
     */
    private function repartition(array $parCategorie, float $total): array
    {
        arsort($parCategorie);
        $lignes = [];
        foreach ($parCategorie as $libelle => $montant) {
            $lignes[] = [
                'libelle' => $libelle,
                'montant' => round($montant, 2),
                'part' => $total > 0 ? round($montant / $total * 100, 1) : 0,
            ];
        }

        return $lignes;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @param  Collection<int, ProfilMouvement>  $mouvements
     * @param  Collection<int, ProfilRemuneration>  $remunerations
     * @param  Collection<int, ProfilEvaluation>  $evaluations
     * @return list<array<string, mixed>>
     */
    private function historique(Collection $profils, Collection $mouvements, Collection $remunerations, Collection $evaluations): array
    {
        $events = [];

        foreach ($profils as $profil) {
            if ($profil->date_entree) {
                $events[] = $this->evenement($profil, $profil->date_entree->toDateString(), 'Entrée', $profil->fonction);
            }
            if ($profil->date_sortie) {
                $events[] = $this->evenement($profil, $profil->date_sortie->toDateString(), 'Sortie', null);
            }
        }

        foreach ($mouvements as $mouvement) {
            $profil = $profils->firstWhere('id', $mouvement->profil_id);
            if (! $profil || $mouvement->date_effet === null) {
                continue;
            }
            $avant = $mouvement->fonction_avant ?: $mouvement->departement_avant;
            $apres = $mouvement->fonction_apres ?: $mouvement->departement_apres;
            $detail = trim(($avant ?: '—').' → '.($apres ?: '—'));
            $events[] = $this->evenement($profil, $mouvement->date_effet->toDateString(), 'Changement de poste', $detail);
        }

        foreach ($remunerations as $remuneration) {
            $profil = $profils->firstWhere('id', $remuneration->profil_id);
            if (! $profil) {
                continue;
            }
            $events[] = $this->evenement($profil, $remuneration->date_effet->toDateString(), 'Rémunération', $remuneration->motifLabel(), (float) $remuneration->nouveau_brut);
        }

        foreach ($evaluations as $evaluation) {
            $profil = $profils->firstWhere('id', $evaluation->profil_id);
            if (! $profil || $evaluation->created_at === null) {
                continue;
            }
            $detail = collect([$evaluation->position_9box_actuelle, $evaluation->mdv_actuel, $evaluation->risqueLabel()])->filter()->implode(' · ');
            $titre = $evaluation->annee ? 'Évaluation '.$evaluation->annee : 'Évaluation';
            $events[] = $this->evenement($profil, $evaluation->created_at->toDateString(), $titre, $detail !== '' ? $detail : null);
        }

        usort($events, fn (array $a, array $b) => strcmp($b['date'], $a['date']));

        return array_slice($events, 0, 40);
    }

    /**
     * @return array<string, mixed>
     */
    private function evenement(Profil $profil, string $date, string $titre, ?string $detail, ?float $montant = null): array
    {
        return [
            'date' => $date,
            'titre' => $titre,
            'detail' => $detail,
            'montant' => $montant,
            'profil_id' => $profil->id,
            'prenom' => $profil->prenom,
            'nom' => $profil->nom,
        ];
    }

    /**
     * @return ?array{id: int, prenom: string, nom: string, matricule: string, fonction: ?string, photo: bool}
     */
    private function personne(?Profil $profil, User $user): ?array
    {
        if ($profil === null) {
            return null;
        }

        return [
            'id' => $profil->id,
            'prenom' => $profil->prenom,
            'nom' => $profil->nom,
            'matricule' => $profil->matricule,
            'fonction' => $profil->fonction,
            'photo' => $this->photoVisible($user, $profil),
        ];
    }

    private function photoVisible(User $user, Profil $profil): bool
    {
        if (! filled($profil->photo_identite_chemin)) {
            return false;
        }

        return $user->isSuperAdmin() || $user->canAccessFiliale($profil->filiale_id);
    }
}
