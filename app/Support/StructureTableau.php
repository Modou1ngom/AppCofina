<?php

namespace App\Support;

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Direction;
use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\ProfilEvaluation;
use App\Models\ProfilRemuneration;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StructureTableau
{
    private const CHAMPS_PERSONNE = 'id,prenom,nom,matricule,fonction,photo_identite_chemin,filiale_id';

    /**
     * @return array<string, mixed>
     */
    public function pourDirection(Direction $direction, User $user, int $anneeDemandee): array
    {
        $direction->load([
            'responsable:'.self::CHAMPS_PERSONNE,
            'departements' => fn ($query) => $query->orderBy('nom')->with('responsable:'.self::CHAMPS_PERSONNE),
        ]);

        $agences = mb_strtoupper($direction->nom) === 'EXPLOITATION'
            ? $this->agencesExploitation()
            : collect();

        $ids = [];
        foreach ($this->rattachementsDirection($this->profilsPourRattachement($user)) as $profilId => $cible) {
            if ($cible === (int) $direction->id) {
                $ids[] = (int) $profilId;
            }
        }

        $profils = $ids === []
            ? collect()
            : $this->profils($user, fn (Builder $query) => $query->whereIn('id', $ids));

        $enfants = $direction->departements->map(fn (Departement $departement) => [
            'id' => $departement->id,
            'type' => 'Département',
            'nom' => $departement->nom,
            'href' => '/departements/'.$departement->id,
            'effectif' => $this->effectifDepartement($departement, $user),
            'responsable' => $this->personne($departement->responsable, $user),
        ])->values();

        if ($agences->isNotEmpty()) {
            $effectifs = $this->effectifsAgences($agences, $user);
            $enfants = $enfants->concat($agences->map(fn (Agence $agence) => [
                'id' => $agence->id,
                'type' => 'Agence',
                'nom' => $agence->nom,
                'href' => '/agences/'.$agence->id,
                'effectif' => $effectifs[$agence->id] ?? 0,
                'responsable' => $this->personne($agence->chefAgence, $user),
            ]))->values();
        }

        return $this->construire(
            [
                'type' => 'direction',
                'libelle_type' => 'Direction',
                'id' => $direction->id,
                'nom' => $direction->nom,
                'description' => $direction->description,
                'actif' => (bool) $direction->actif,
                'url_modifier' => '/directions/'.$direction->id.'/edit',
                'libelle_enfants' => $agences->isNotEmpty() ? 'Départements et agences' : 'Départements',
            ],
            $direction->responsable,
            $enfants,
            $profils,
            $user,
            $anneeDemandee,
            $this->estResponsable($user, $direction->responsable_id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function pourDepartement(Departement $departement, User $user, int $anneeDemandee): array
    {
        $departement->load('responsable:'.self::CHAMPS_PERSONNE, 'directionRattachee:id,nom,responsable_id');

        $profils = $this->profilsDepartement($departement, $user);

        $enfants = Service::query()
            ->where('departement_id', $departement->id)
            ->with('responsable:'.self::CHAMPS_PERSONNE)
            ->orderBy('nom')
            ->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'type' => 'Service',
                'nom' => $service->nom,
                'href' => '/services/'.$service->id,
                'effectif' => $profils->filter(fn (Profil $profil) => (int) $profil->service_id === (int) $service->id || $this->cle($profil->site) === $this->cle($service->nom))->count(),
                'responsable' => $this->personne($service->responsable, $user),
            ])->values();

        return $this->construire(
            [
                'type' => 'departement',
                'libelle_type' => 'Département',
                'id' => $departement->id,
                'nom' => $departement->nom,
                'description' => $departement->description,
                'actif' => (bool) $departement->actif,
                'url_modifier' => '/departements/'.$departement->id.'/edit',
                'libelle_enfants' => 'Services',
                'parent' => $departement->directionRattachee
                    ? ['nom' => $departement->directionRattachee->nom, 'href' => '/directions/'.$departement->directionRattachee->id]
                    : null,
            ],
            $departement->responsable,
            $enfants,
            $profils,
            $user,
            $anneeDemandee,
            $this->estResponsable($user, $departement->responsable_departement_id)
                || $this->estResponsable($user, $departement->directionRattachee?->responsable_id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function pourService(Service $service, User $user, int $anneeDemandee): array
    {
        $service->load([
            'responsable:'.self::CHAMPS_PERSONNE,
            'departement:id,nom',
        ]);

        $profils = $this->profils($user, function (Builder $query) use ($service) {
            $query->where(function (Builder $site) use ($service) {
                $site->where('service_id', $service->id)
                    ->orWhereRaw('lower(trim(site)) = ?', [$this->cle($service->nom)]);
            });
            if ($service->departement) {
                $query->where(function (Builder $departement) use ($service) {
                    $departement->where('departement_id', $service->departement->id)
                        ->orWhereRaw('lower(trim(departement)) = ?', [$this->cle($service->departement->nom)]);
                });
            }
        });

        return $this->construire(
            [
                'type' => 'service',
                'libelle_type' => 'Service',
                'id' => $service->id,
                'nom' => $service->nom,
                'description' => $service->description,
                'actif' => (bool) $service->actif,
                'url_modifier' => '/services/'.$service->id.'/edit',
                'libelle_enfants' => '',
                'parent' => $service->departement
                    ? ['nom' => $service->departement->nom, 'href' => '/departements/'.$service->departement->id]
                    : null,
            ],
            $service->responsable,
            collect(),
            $profils,
            $user,
            $anneeDemandee,
            $this->estResponsable($user, $service->responsable_id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function pourAgence(Agence $agence, User $user, int $anneeDemandee): array
    {
        $agence->load([
            'chefAgence:'.self::CHAMPS_PERSONNE,
            'departement:id,nom',
        ]);

        $profils = $this->profilsAgence($agence, $user);

        return $this->construire(
            [
                'type' => 'agence',
                'libelle_type' => 'Agence',
                'id' => $agence->id,
                'nom' => $agence->nom,
                'description' => $agence->description,
                'actif' => (bool) $agence->actif,
                'url_modifier' => '/agences/'.$agence->id.'/edit',
                'libelle_enfants' => '',
                'parent' => $agence->departement
                    ? ['nom' => $agence->departement->nom, 'href' => '/departements/'.$agence->departement->id]
                    : null,
            ],
            $agence->chefAgence,
            collect(),
            $profils,
            $user,
            $anneeDemandee,
            $this->estResponsable($user, $agence->chef_agence_id),
        );
    }

    /**
     * Structures dont l'utilisateur est le responsable, de la plus haute à la plus basse.
     *
     * @return list<array{cle: string, type: string, id: int, nom: string}>
     */
    public function structuresDuResponsable(User $user): array
    {
        $user->profilCollaborateurAssocie();
        $profil = $user->profil;
        if (! $profil) {
            return [];
        }

        $structures = [];
        foreach (Direction::query()->where('responsable_id', $profil->id)->orderBy('nom')->get(['id', 'nom']) as $direction) {
            $structures[] = ['cle' => 'direction-'.$direction->id, 'type' => 'Direction', 'id' => $direction->id, 'nom' => $direction->nom];
        }
        foreach (Departement::query()->where('responsable_departement_id', $profil->id)->orderBy('nom')->get(['id', 'nom']) as $departement) {
            $structures[] = ['cle' => 'departement-'.$departement->id, 'type' => 'Département', 'id' => $departement->id, 'nom' => $departement->nom];
        }

        return $structures;
    }

    /**
     * @param  array{cle: string, type: string, id: int, nom: string}  $structure
     * @return array<string, mixed>|null
     */
    public function pourStructure(array $structure, User $user, int $annee): ?array
    {
        if ($structure['type'] === 'Direction') {
            $direction = Direction::query()->find($structure['id']);

            return $direction ? $this->pourDirection($direction, $user, $annee) : null;
        }

        $departement = Departement::query()->find($structure['id']);

        return $departement ? $this->pourDepartement($departement, $user, $annee) : null;
    }

    /**
     * @param  array<string, mixed>  $structure
     * @param  Collection<int, array<string, mixed>>  $enfants
     * @param  Collection<int, Profil>  $profils
     * @return array<string, mixed>
     */
    private function construire(array $structure, ?Profil $responsable, Collection $enfants, Collection $profils, User $user, int $anneeDemandee, bool $responsableDeLentite = false): array
    {
        $peutVoirRemuneration = StaffDossierEtapes::peutVoirRemuneration($user);
        $peutVoirPerformance = StaffDossierEtapes::peutVoirPerformance($user) || $responsableDeLentite;
        $ids = $profils->pluck('id');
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

        $anneesConnues = $this->anneesConnues($profils, $remunerations, $evaluations);
        $annee = max(min($anneesConnues), min(max($anneesConnues), $anneeDemandee));
        $jour = $this->jour($annee);
        $jourPrecedent = Carbon::create($annee - 1, 12, 31)->endOfDay();
        $presents = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $annee))->values();
        $precedents = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $annee - 1));

        $masse = $this->masseAu($presents, $remunerations, $jour);
        $massePrecedente = $this->masseAu($precedents, $remunerations, $jourPrecedent);
        $masseDisponible = $peutVoirRemuneration && $masse['couverts'] > 0;

        $premiere = $this->premiereAnnee($profils, $remunerations, $annee);
        if ($premiere === null && $presents->isNotEmpty()) {
            $premiere = $annee;
        }
        $effectifParAnnee = [];
        $masseParAnnee = [];
        if ($premiere !== null) {
            for ($cursor = $premiere; $cursor <= $annee; $cursor++) {
                $groupe = $profils->filter(fn (Profil $profil) => $this->rattache($profil, $cursor));
                $effectifParAnnee[] = ['annee' => $cursor, 'valeur' => $groupe->count()];
                if ($peutVoirRemuneration) {
                    $masseParAnnee[] = [
                        'annee' => $cursor,
                        'valeur' => round($this->masseAu($groupe, $remunerations, $this->jour($cursor))['total'], 2),
                    ];
                }
            }
        }

        $hierarchie = $this->hierarchie(
            $responsable,
            $presents,
            $user,
            ($structure['type'] ?? '') !== 'departement',
        );

        return [
            'structure' => $structure,
            'responsable' => $this->personne($responsable, $user),
            'annee' => $annee,
            'annee_precedente' => $annee - 1,
            'annees' => $anneesConnues,
            'peut_voir_salaire' => $peutVoirRemuneration,
            'peut_voir_performance' => $peutVoirPerformance,
            'kpis' => [
                'collaborateurs' => $presents->count(),
                'collaborateurs_variation' => $this->variation((float) $presents->count(), (float) $precedents->count()),
                'masse_annuelle' => $masseDisponible ? round($masse['total'], 2) : null,
                'masse_variation' => $masseDisponible ? $this->variation($masse['total'], $massePrecedente['total']) : null,
                'masse_couverts' => $masseDisponible ? $masse['couverts'] : 0,
                'performance' => $this->performanceMoyenne($evaluations, $presents, $annee),
            ],
            'enfants' => $enfants,
            'hierarchie' => $hierarchie,
            'agenda' => $this->agenda($presents),
            'composition' => $this->composition($presents),
            'effectif_mensuel' => $this->effectifMensuel($profils),
            'indicateurs_cles' => $this->indicateursCles($presents),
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
            'repartition' => $masseDisponible ? $this->repartition($masse['par_contrat'], $masse['total']) : [],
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
            'habilitations' => $this->habilitations($presents),
        ];
    }

    private function estResponsable(User $user, ?int $profilId): bool
    {
        if ($profilId === null) {
            return false;
        }

        $user->profilCollaborateurAssocie();

        return (int) ($user->profil?->id ?? 0) === $profilId;
    }

    /**
     * Le responsable voit les collaborateurs de sa structure, dans le périmètre de sa filiale.
     *
     * @param  callable(Builder<Profil>): mixed  $filtre
     * @return Collection<int, Profil>
     */
    private function profils(User $user, callable $filtre): Collection
    {
        $query = Profil::query();
        if (! $user->isSuperAdmin()) {
            $user->applyFilialeScopeToQuery($query);
        }
        $filtre($query);

        return $query->orderBy('nom')->orderBy('prenom')->get([
            'id',
            'prenom',
            'nom',
            'matricule',
            'fonction',
            'categorie',
            'departement',
            'departement_id',
            'site',
            'agence_id',
            'service_id',
            'date_entree',
            'date_sortie',
            'statut',
            'photo_identite_chemin',
            'filiale_id',
            'n_plus_1_id',
            'genre',
            'type_contrat',
            'date_fin_contrat',
            'date_fin_essai',
            'validation_essai',
            'piece_identite_chemin',
            'document_contrat_chemin',
            'dossier_a_jour',
        ]);
    }

    /**
     * Échéances de l'équipe sur les 60 prochains jours, utiles au responsable.
     *
     * @param  Collection<int, Profil>  $presents
     * @return list<array{cle: string, libelle: string, ton: string, date: string, jours: int, profil_id: int, nom: string, fonction: ?string}>
     */
    private function agenda(Collection $presents): array
    {
        $aujourdhui = now()->startOfDay();
        $limite = now()->addDays(60)->endOfDay();
        $evenements = [];
        $ajouter = function (Profil $profil, Carbon $date, string $cle, string $libelle, string $ton) use (&$evenements, $aujourdhui, $limite): void {
            if ($date->lt($aujourdhui) || $date->gt($limite)) {
                return;
            }
            $evenements[] = [
                'cle' => $cle,
                'libelle' => $libelle,
                'ton' => $ton,
                'date' => $date->toDateString(),
                'jours' => (int) $aujourdhui->diffInDays($date->copy()->startOfDay()),
                'profil_id' => $profil->id,
                'nom' => trim($profil->prenom.' '.$profil->nom),
                'fonction' => $profil->fonction,
            ];
        };

        foreach ($presents as $profil) {
            $type = $this->cle($profil->type_contrat);
            if ($profil->date_fin_contrat && str_contains($type, 'cdd') && ! str_contains($type, 'cdi')) {
                $ajouter($profil, $profil->date_fin_contrat->copy(), 'fin_cdd', 'Fin de CDD', 'rouge');
            } elseif ($profil->date_fin_contrat && str_contains($type, 'stag')) {
                $ajouter($profil, $profil->date_fin_contrat->copy(), 'fin_stage', 'Fin de stage', 'orange');
            }
            if ($profil->date_fin_essai && trim((string) $profil->validation_essai) === '') {
                $ajouter($profil, $profil->date_fin_essai->copy(), 'fin_essai', 'Fin de période d’essai', 'orange');
            }
            if ($profil->date_sortie) {
                $ajouter($profil, $profil->date_sortie->copy(), 'depart', 'Départ prévu', 'gris');
            }
            if ($profil->date_entree) {
                if ($profil->date_entree->gt($aujourdhui)) {
                    $ajouter($profil, $profil->date_entree->copy(), 'arrivee', 'Arrivée', 'bleu');
                } else {
                    $anniversaire = $profil->date_entree->copy()->year($aujourdhui->year);
                    if ($anniversaire->lt($aujourdhui)) {
                        $anniversaire->addYear();
                    }
                    $annees = $anniversaire->year - $profil->date_entree->year;
                    if ($annees >= 1) {
                        $ajouter($profil, $anniversaire, 'anciennete', $annees.' an'.($annees > 1 ? 's' : '').' d’ancienneté', 'vert');
                    }
                }
            }
        }

        usort($evenements, fn (array $a, array $b) => [$a['date'], $a['nom']] <=> [$b['date'], $b['nom']]);

        return $evenements;
    }

    /**
     * Effectif en fin de mois sur les 12 derniers mois, avec la répartition CDI, CDD et stage.
     *
     * @param  Collection<int, Profil>  $profils
     * @return list<array{libelle: string, valeur: int, cdi: int, cdd: int, stage: int}>
     */
    private function effectifMensuel(Collection $profils): array
    {
        $points = [];
        for ($decalage = 11; $decalage >= 0; $decalage--) {
            $mois = now()->startOfMonth()->subMonths($decalage);
            $fin = $decalage === 0 ? now()->startOfDay() : $mois->copy()->endOfMonth()->startOfDay();
            $presents = $profils->filter(function (Profil $profil) use ($fin) {
                if ($profil->date_entree !== null && $profil->date_entree->copy()->startOfDay()->gt($fin)) {
                    return false;
                }

                return $profil->date_sortie === null || $profil->date_sortie->copy()->startOfDay()->gte($fin);
            });
            $points[] = [
                'libelle' => ucfirst(rtrim($mois->locale('fr')->translatedFormat('M'), '.')),
                'valeur' => $presents->count(),
                'cdi' => $presents->filter(fn (Profil $profil) => $this->familleContrat($profil->type_contrat) === 'cdi')->count(),
                'cdd' => $presents->filter(fn (Profil $profil) => $this->familleContrat($profil->type_contrat) === 'cdd')->count(),
                'stage' => $presents->filter(fn (Profil $profil) => $this->familleContrat($profil->type_contrat) === 'stage')->count(),
            ];
        }

        return $points;
    }

    private function familleContrat(?string $type): ?string
    {
        $cle = $this->cle($type);

        return match (true) {
            str_contains($cle, 'stag') => 'stage',
            str_contains($cle, 'cdd') => 'cdd',
            str_contains($cle, 'cdi') => 'cdi',
            default => null,
        };
    }

    private function familleGenre(?string $genre): ?string
    {
        $cle = $this->cle($genre);

        return match (true) {
            in_array($cle, ['femme', 'f', 'feminin', 'féminin'], true) => 'femme',
            in_array($cle, ['homme', 'h', 'm', 'masculin'], true) => 'homme',
            default => null,
        };
    }

    /**
     * Répartition de l'effectif présent : total, CDI, CDD et stage, avec le nombre de femmes et d'hommes.
     *
     * @param  Collection<int, Profil>  $presents
     * @return list<array{cle: string, libelle: string, valeur: int, part: int, femmes: int, hommes: int, couleur: string}>
     */
    private function indicateursCles(Collection $presents): array
    {
        $total = $presents->count();
        $part = fn (int $valeur) => $total > 0 ? (int) round($valeur / $total * 100) : 0;
        $ligne = function (Collection $groupe, bool $estTotal) use ($part): array {
            $valeur = $groupe->count();

            return [
                'valeur' => $valeur,
                'part' => $estTotal ? ($valeur > 0 ? 100 : 0) : $part($valeur),
                'femmes' => $groupe->filter(fn (Profil $profil) => $this->familleGenre($profil->genre) === 'femme')->count(),
                'hommes' => $groupe->filter(fn (Profil $profil) => $this->familleGenre($profil->genre) === 'homme')->count(),
            ];
        };
        $parContrat = fn (?string $famille): Collection => $famille === null
            ? $presents
            : $presents->filter(fn (Profil $profil) => $this->familleContrat($profil->type_contrat) === $famille)->values();

        return [
            ['cle' => 'total', 'libelle' => 'Nombre total', 'couleur' => '#2563EB'] + $ligne($parContrat(null), true),
            ['cle' => 'cdi', 'libelle' => 'CDI', 'couleur' => '#16A34A'] + $ligne($parContrat('cdi'), false),
            ['cle' => 'cdd', 'libelle' => 'CDD', 'couleur' => '#7C3AED'] + $ligne($parContrat('cdd'), false),
            ['cle' => 'stage', 'libelle' => 'Stage', 'couleur' => '#F97316'] + $ligne($parContrat('stage'), false),
        ];
    }

    /**
     * @param  Collection<int, Profil>  $presents
     * @return array{contrats: list<array{libelle: string, valeur: int, couleur: string}>, genres: list<array{libelle: string, valeur: int}>, anciennete_moyenne: ?float, total: int}
     */
    private function composition(Collection $presents): array
    {
        $contrats = ['CDI' => 0, 'CDD' => 0, 'Stage' => 0, 'Non renseigné' => 0];
        $genres = ['Femmes' => 0, 'Hommes' => 0, 'Non renseigné' => 0];
        $annees = [];

        foreach ($presents as $profil) {
            $famille = match ($this->familleContrat($profil->type_contrat)) {
                'stage' => 'Stage',
                'cdd' => 'CDD',
                'cdi' => 'CDI',
                default => 'Non renseigné',
            };
            $contrats[$famille]++;

            $genres[match ($this->familleGenre($profil->genre)) {
                'femme' => 'Femmes',
                'homme' => 'Hommes',
                default => 'Non renseigné',
            }]++;

            if ($profil->date_entree !== null && $profil->date_entree->lte(now())) {
                $annees[] = $profil->date_entree->diffInDays(now()) / 365.25;
            }
        }

        $couleurs = ['CDI' => '#2563EB', 'CDD' => '#F59E0B', 'Stage' => '#16A34A', 'Non renseigné' => '#94A3B8'];

        return [
            'total' => $presents->count(),
            'contrats' => collect($contrats)->filter()->map(fn (int $valeur, string $libelle) => ['libelle' => $libelle, 'valeur' => $valeur, 'couleur' => $couleurs[$libelle]])->values()->all(),
            'genres' => collect($genres)->filter()->map(fn (int $valeur, string $libelle) => ['libelle' => $libelle, 'valeur' => $valeur])->values()->all(),
            'anciennete_moyenne' => $annees === [] ? null : round(array_sum($annees) / count($annees), 1),
        ];
    }

    /**
     * Organigramme construit à partir du N+1 de chaque collaborateur.
     * Sur un département, l'arbre reste limité aux membres : le responsable
     * peut aussi diriger la direction, et son équipe complète appartient ailleurs.
     *
     * @param  Collection<int, Profil>  $presents
     * @return array<string, mixed>
     */
    private function hierarchie(?Profil $responsable, Collection $presents, User $user, bool $descendreHorsStructure = true): array
    {
        $noeuds = $presents->keyBy('id')->all();
        $racineId = $responsable?->id;
        if ($responsable !== null) {
            $noeuds[$responsable->id] = $responsable;
        }

        $enfants = [];
        $sansParent = [];
        foreach ($presents as $profil) {
            if ($profil->id === $racineId) {
                continue;
            }
            $parent = $profil->n_plus_1_id ? (int) $profil->n_plus_1_id : null;
            if ($parent !== null && $parent !== $profil->id && isset($noeuds[$parent])) {
                $enfants[$parent][] = $profil->id;
            } else {
                $sansParent[] = $profil->id;
            }
        }

        if ($racineId !== null) {
            foreach ($sansParent as $index => $id) {
                $profil = $noeuds[$id] ?? null;
                $parent = $profil?->n_plus_1_id ? (int) $profil->n_plus_1_id : null;
                if ($profil === null || $parent === null || $parent === $profil->id || isset($noeuds[$parent]) || ! $presents->contains('id', $id)) {
                    continue;
                }
                $enfants[$racineId][] = $id;
                unset($sansParent[$index]);
            }
        }

        $membres = $noeuds;
        if ($descendreHorsStructure) {
            $frontiere = array_keys($noeuds);
            for ($niveau = 0; $frontiere !== [] && $niveau < 15; $niveau++) {
                $requete = Profil::query()
                    ->whereIn('n_plus_1_id', $frontiere)
                    ->whereNotIn('id', array_keys($noeuds))
                    ->where(fn (Builder $q) => $q->whereNull('statut')->orWhere('statut', 'actif'))
                    ->where(fn (Builder $q) => $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>=', now()->toDateString()));
                if (! $user->isSuperAdmin()) {
                    $user->applyFilialeScopeToQuery($requete);
                }
                $frontiere = [];
                foreach ($requete->get(['id', 'prenom', 'nom', 'matricule', 'fonction', 'photo_identite_chemin', 'filiale_id', 'n_plus_1_id']) as $subordonne) {
                    $noeuds[$subordonne->id] = $subordonne;
                    $enfants[(int) $subordonne->n_plus_1_id][] = $subordonne->id;
                    $frontiere[] = $subordonne->id;
                }
            }
        }

        $externes = Profil::query()
            ->whereIn('id', $presents->pluck('n_plus_1_id')->filter()->reject(fn ($id) => isset($noeuds[$id]))->unique()->values())
            ->get(['id', 'prenom', 'nom'])
            ->keyBy('id');

        $visites = [];
        $construire = function (int $id) use (&$construire, &$visites, $enfants, $noeuds, $externes, $user): array {
            $visites[$id] = true;
            $sous = [];
            foreach ($enfants[$id] ?? [] as $enfantId) {
                if (! isset($visites[$enfantId])) {
                    $sous[] = $construire($enfantId);
                }
            }
            usort($sous, fn (array $a, array $b) => [$b['equipe'], $a['nom']] <=> [$a['equipe'], $b['nom']]);
            $profil = $noeuds[$id];
            $externe = $profil->n_plus_1_id ? $externes->get($profil->n_plus_1_id) : null;

            return [
                ...$this->personne($profil, $user),
                'equipe' => count($sous) + array_sum(array_column($sous, 'equipe')),
                'n_plus_1_externe' => $externe ? trim($externe->prenom.' '.$externe->nom) : null,
                'enfants' => $sous,
            ];
        };

        $racine = $racineId !== null ? $construire($racineId) : null;
        $membresRattaches = $presents->filter(fn (Profil $profil) => isset($visites[$profil->id]))->count();
        $orphelins = [];
        foreach ($sansParent as $id) {
            if (! isset($visites[$id])) {
                $orphelins[] = $construire($id);
            }
        }
        foreach ($presents as $profil) {
            if (! isset($visites[$profil->id])) {
                $orphelins[] = $construire($profil->id);
            }
        }
        usort($orphelins, fn (array $a, array $b) => [$b['equipe'], $a['nom']] <=> [$a['equipe'], $b['nom']]);

        $peutDefinir = $user->peutGererProfils();

        return [
            'racine' => $racine,
            'membres_rattaches' => $membresRattaches,
            'orphelins' => $orphelins,
            'peut_definir' => $peutDefinir,
            'choix' => $peutDefinir
                ? collect($membres)->map(fn (Profil $profil) => [
                    'id' => $profil->id,
                    'prenom' => $profil->prenom,
                    'nom' => $profil->nom,
                    'matricule' => $profil->matricule,
                ])->sortBy('nom')->values()->all()
                : [],
        ];
    }

    /**
     * Même lieu malgré la casse, les accents ou les tirets : « BOURGUIBA » et « Bourguiba ».
     */
    public static function cleLieu(?string $valeur): string
    {
        $valeur = mb_strtolower(trim((string) $valeur));
        $valeur = strtr($valeur, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',
            'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
        ]);

        return preg_replace('/[^a-z0-9]+/', '', $valeur) ?? '';
    }

    /**
     * @return Collection<int, Agence>
     */
    private function agencesExploitation(): Collection
    {
        return Agence::query()
            ->with('chefAgence:'.self::CHAMPS_PERSONNE)
            ->where('actif', true)
            ->orderBy('nom')
            ->get()
            ->groupBy(fn (Agence $agence) => self::cleLieu($agence->nom))
            ->map(fn (Collection $groupe) => $groupe->sortBy(fn (Agence $agence) => sprintf(
                '%d%d%d%05d',
                $agence->chef_agence_id ? 0 : 1,
                filled($agence->code_agent) ? 0 : 1,
                $agence->departement_id ? 0 : 1,
                $agence->id,
            ))->first())
            ->sortBy(fn (Agence $agence) => mb_strtolower($agence->nom))
            ->values();
    }

    /**
     * @param  Collection<int, Agence>  $agences
     * @return array<int, int>
     */
    public function effectifsAgences(Collection $agences, User $user): array
    {
        $presents = [];
        foreach ($this->profils($user, fn (Builder $query) => $query->whereNotNull('site')->where('site', '!=', '')) as $profil) {
            if (! $this->rattache($profil, now()->year)) {
                continue;
            }
            $cle = self::cleLieu($profil->site);
            if ($cle === '') {
                continue;
            }
            $presents[$cle][$profil->id] = true;
        }

        $effectifs = [];
        foreach ($agences as $agence) {
            $effectifs[$agence->id] = count($presents[self::cleLieu($agence->nom)] ?? []);
        }

        return $effectifs;
    }

    /**
     * @return Collection<int, Profil>
     */
    private function profilsAgence(Agence $agence, User $user): Collection
    {
        $cle = self::cleLieu($agence->nom);

        return $this->profils($user, fn (Builder $query) => $query->whereNotNull('site')->where('site', '!=', ''))
            ->filter(fn (Profil $profil) => (int) $profil->agence_id === (int) $agence->id || self::cleLieu($profil->site) === $cle)
            ->unique('id')
            ->values();
    }

    /**
     * Direction de chaque collaborateur : département, équipe, métier, puis agence.
     * La valeur 0 désigne la Direction Générale. Un identifiant absent reste sans direction.
     *
     * @param  iterable<int, Profil>  $profils
     * @return array<int, int>
     */
    public function rattachementsDirection(iterable $profils): array
    {
        $cle = fn (?string $valeur) => $this->cle($valeur);
        $directions = Direction::query()->orderBy('nom')->get(['id', 'nom', 'responsable_id'])->keyBy(fn (Direction $direction) => $cle($direction->nom));
        $directionsParId = $directions->keyBy('id');
        $directionsParResponsable = $directions
            ->filter(fn (Direction $direction) => $direction->responsable_id)
            ->keyBy(fn (Direction $direction) => (int) $direction->responsable_id);
        $directeurGeneralId = (int) (DirecteurGeneral::profil()?->id ?? 0);
        $departements = Departement::query()->orderBy('nom')->get(['id', 'nom', 'direction_id', 'responsable_departement_id']);
        $departementsParNom = $departements->keyBy(fn (Departement $departement) => $cle($departement->nom));
        $departementsParResponsable = $departements
            ->filter(fn (Departement $departement) => $departement->responsable_departement_id)
            ->groupBy(fn (Departement $departement) => (int) $departement->responsable_departement_id);
        $nPlus1 = Profil::query()->pluck('n_plus_1_id', 'id');
        $clesAgences = Agence::query()
            ->where('actif', true)
            ->pluck('nom')
            ->map(fn (?string $nom) => self::cleLieu($nom))
            ->filter()
            ->unique()
            ->flip();
        $exploitation = $directions->get('exploitation');

        $rattachements = [];
        foreach ($profils as $profil) {
            $departement = $this->departementDuCollaborateur(
                $profil,
                $departements,
                $departementsParNom,
                $departementsParResponsable,
                $nPlus1,
                $cle,
            );
            if ($departement !== null) {
                $rattachements[(int) $profil->id] = $departement->direction_id && $directionsParId->has($departement->direction_id)
                    ? (int) $departement->direction_id
                    : 0;

                continue;
            }

            $parHierarchie = $this->directionParHierarchie(
                $profil,
                $directionsParResponsable,
                $nPlus1,
                $directeurGeneralId,
            );
            if ($parHierarchie !== null) {
                $rattachements[(int) $profil->id] = $parHierarchie;

                continue;
            }

            $direction = $cle($profil->direction);
            $nomDepartement = $cle($profil->getRawOriginal('departement'));
            $trouvee = $directions->get($direction) ?? $directions->get($nomDepartement);
            if ($trouvee === null && $exploitation !== null && isset($clesAgences[self::cleLieu($profil->site)])) {
                $trouvee = $exploitation;
            }
            if ($trouvee !== null) {
                $rattachements[(int) $profil->id] = (int) $trouvee->id;
            }
        }

        return $rattachements;
    }

    /**
     * @return Collection<int, Profil>
     */
    private function profilsPourRattachement(User $user): Collection
    {
        $query = Profil::query();
        if (! $user->isSuperAdmin()) {
            $user->applyFilialeScopeToQuery($query);
        }

        return $query->get(['id', 'direction', 'direction_id', 'departement', 'departement_id', 'site', 'agence_id', 'service_id', 'fonction', 'poste_rec', 'n_plus_1_id']);
    }

    /**
     * @param  Collection<int, Departement>  $departements
     * @param  Collection<string, Departement>  $departementsParNom
     * @param  Collection<int, Collection<int, Departement>>  $departementsParResponsable
     * @param  Collection<int, int|null>  $nPlus1
     * @param  callable(?string): string  $cle
     */
    private function departementDuCollaborateur(
        Profil $profil,
        Collection $departements,
        Collection $departementsParNom,
        Collection $departementsParResponsable,
        Collection $nPlus1,
        callable $cle,
    ): ?Departement {
        if ($profil->departement_id) {
            $parCle = $departements->firstWhere('id', (int) $profil->departement_id);
            if ($parCle !== null) {
                return $parCle;
            }
        }

        $nom = $cle($profil->getRawOriginal('departement'));
        if ($nom !== '' && $departementsParNom->has($nom)) {
            return $departementsParNom->get($nom);
        }

        $courant = (int) $profil->id;
        $vus = [];
        for ($niveau = 0; $courant > 0 && $niveau < 15; $niveau++) {
            if (isset($vus[$courant])) {
                break;
            }
            $vus[$courant] = true;
            $trouves = $departementsParResponsable->get($courant) ?? $departementsParResponsable->get((string) $courant);
            if ($trouves !== null && $trouves->isNotEmpty()) {
                return $trouves->sortBy('nom')->first();
            }
            $courant = (int) ($nPlus1[$courant] ?? $nPlus1[(string) $courant] ?? 0);
        }

        $fonction = $cle($profil->fonction).' '.$cle($profil->poste_rec);
        foreach ($departements as $departement) {
            foreach ($this->indicesMetier($departement) as $indice) {
                if (str_contains($fonction, $indice)) {
                    return $departement;
                }
            }
        }

        return null;
    }

    /**
     * Responsable de direction le plus proche, sinon la Direction Générale.
     * Le siège est aussi un site d'agence : ce rattachement passe avant le site.
     *
     * @param  Collection<int, Direction>  $directionsParResponsable
     * @param  Collection<int, int|null>  $nPlus1
     */
    private function directionParHierarchie(
        Profil $profil,
        Collection $directionsParResponsable,
        Collection $nPlus1,
        int $directeurGeneralId,
    ): ?int {
        $courant = (int) $profil->id;
        $vus = [];
        for ($niveau = 0; $courant > 0 && $niveau < 15; $niveau++) {
            if (isset($vus[$courant])) {
                break;
            }
            $vus[$courant] = true;
            $direction = $directionsParResponsable->get($courant) ?? $directionsParResponsable->get((string) $courant);
            if ($direction !== null) {
                return (int) $direction->id;
            }
            if ($directeurGeneralId > 0 && $courant === $directeurGeneralId) {
                return 0;
            }
            $courant = (int) ($nPlus1[$courant] ?? $nPlus1[(string) $courant] ?? 0);
        }

        return null;
    }

    /**
     * Département de rattachement, même si la fiche n'a pas de département.
     */
    public function departementDuProfil(Profil $profil): ?Departement
    {
        $carte = $this->departementsParProfil(collect([$profil]));

        return $carte[(int) $profil->id] ?? null;
    }

    /**
     * Collaborateurs actifs du même département que le demandeur.
     *
     * @return list<int>
     */
    public function idsActifsDuMemeDepartement(Profil $profil): array
    {
        $cible = $this->departementDuProfil($profil);
        if ($cible === null) {
            return [];
        }

        $actifs = Profil::query()
            ->where('statut', 'actif')
            ->get(['id', 'departement', 'departement_id', 'fonction', 'poste_rec', 'n_plus_1_id']);
        $ids = [];
        foreach ($this->departementsParProfil($actifs) as $id => $departement) {
            if ((int) $departement->id === (int) $cible->id) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * @param  Collection<int, Profil>  $profils
     * @return array<int, Departement>
     */
    private function departementsParProfil(Collection $profils): array
    {
        $cle = fn (?string $valeur) => $this->cle($valeur);
        $departements = Departement::query()->orderBy('nom')->get(['id', 'nom', 'direction_id', 'responsable_departement_id']);
        $departementsParNom = $departements->keyBy(fn (Departement $item) => $cle($item->nom));
        $departementsParResponsable = $departements
            ->filter(fn (Departement $item) => $item->responsable_departement_id)
            ->groupBy(fn (Departement $item) => (int) $item->responsable_departement_id);
        $nPlus1 = Profil::query()->pluck('n_plus_1_id', 'id');
        $manquants = $profils->filter(fn (Profil $profil) => ! array_key_exists('n_plus_1_id', $profil->getAttributes())
            || ! array_key_exists('fonction', $profil->getAttributes())
            || ! array_key_exists('departement_id', $profil->getAttributes()));
        if ($manquants->isNotEmpty()) {
            $complets = Profil::query()
                ->whereIn('id', $manquants->pluck('id'))
                ->get(['id', 'departement', 'departement_id', 'fonction', 'poste_rec', 'n_plus_1_id'])
                ->keyBy('id');
            $profils = $profils->map(fn (Profil $profil) => $complets->get($profil->id) ?? $profil);
        }

        $carte = [];
        foreach ($profils as $profil) {
            $trouve = $this->departementDuCollaborateur(
                $profil,
                $departements,
                $departementsParNom,
                $departementsParResponsable,
                $nPlus1,
                $cle,
            );
            if ($trouve !== null) {
                $carte[(int) $profil->id] = $trouve;
            }
        }

        return $carte;
    }

    /**
     * Collaborateurs encore en poste, chacun compté dans son seul département.
     */
    public function effectifDepartement(Departement $departement, User $user): int
    {
        $departement->loadMissing('responsable:'.self::CHAMPS_PERSONNE);

        return $this->profilsDepartement($departement, $user)
            ->filter(fn (Profil $profil) => $this->rattache($profil, now()->year))
            ->count();
    }

    /**
     * Fiches du département : chaque collaborateur n'appartient qu'au département le plus proche.
     * Le champ département, le responsable et son équipe, puis le métier reconnu.
     *
     * @return Collection<int, Profil>
     */
    private function profilsDepartement(Departement $departement, User $user): Collection
    {
        $cle = fn (?string $valeur) => $this->cle($valeur);
        $departements = Departement::query()->orderBy('nom')->get(['id', 'nom', 'direction_id', 'responsable_departement_id']);
        $departementsParNom = $departements->keyBy(fn (Departement $item) => $cle($item->nom));
        $departementsParResponsable = $departements
            ->filter(fn (Departement $item) => $item->responsable_departement_id)
            ->groupBy(fn (Departement $item) => (int) $item->responsable_departement_id);
        $nPlus1 = Profil::query()->pluck('n_plus_1_id', 'id');

        $ids = [];
        foreach ($this->profilsPourRattachement($user) as $profil) {
            $trouve = $this->departementDuCollaborateur(
                $profil,
                $departements,
                $departementsParNom,
                $departementsParResponsable,
                $nPlus1,
                $cle,
            );
            if ($trouve !== null && (int) $trouve->id === (int) $departement->id) {
                $ids[] = (int) $profil->id;
            }
        }

        if ($ids === []) {
            return collect();
        }

        return $this->profils($user, fn (Builder $query) => $query->whereIn('id', $ids));
    }

    private function cle(?string $valeur): string
    {
        return mb_strtolower(trim((string) $valeur));
    }

    /**
     * Libellés de fonction qui désignent le département quand le champ département est vide.
     *
     * @return list<string>
     */
    private function indicesMetier(Departement $departement): array
    {
        $synonymes = [
            'rh' => ['capital humain', 'ressources humaines'],
        ];

        return $synonymes[$this->cle($departement->nom)] ?? [];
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
     * @return array{total: float, couverts: int, par_contrat: array<string, float>}
     */
    private function masseAu(Collection $presents, Collection $remunerations, Carbon $jour): array
    {
        $total = 0.0;
        $couverts = 0;
        $parContrat = [];

        foreach ($presents as $profil) {
            $brut = $this->brutAu($remunerations, $profil->id, $jour);
            if ($brut === null || $brut <= 0) {
                continue;
            }

            $annuel = $brut * 12;
            $total += $annuel;
            $couverts++;
            $libelle = match ($this->familleContrat($profil->type_contrat)) {
                'cdi' => 'CDI',
                'cdd' => 'CDD',
                'stage' => 'Stage',
                default => ($type = trim((string) $profil->type_contrat)) !== '' ? $type : 'Autre',
            };
            $parContrat[$libelle] = ($parContrat[$libelle] ?? 0) + $annuel;
        }

        $ordre = ['CDI' => 0, 'CDD' => 1, 'Stage' => 2];
        uksort($parContrat, fn (string $a, string $b) => ($ordre[$a] ?? 3) <=> ($ordre[$b] ?? 3) ?: strcmp($a, $b));

        return [
            'total' => $total,
            'couverts' => $couverts,
            'par_contrat' => $parContrat,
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
     * @param  array<string, float>  $parContrat
     * @return list<array{libelle: string, montant: float, part: float}>
     */
    private function repartition(array $parContrat, float $total): array
    {
        $lignes = [];
        foreach ($parContrat as $libelle => $montant) {
            if ($montant <= 0) {
                continue;
            }
            $lignes[] = [
                'libelle' => $libelle,
                'montant' => round($montant, 2),
                'part' => $total > 0 ? round($montant / $total * 100, 1) : 0,
            ];
        }

        return $lignes;
    }

    /**
     * Demandes d'habilitation dont un collaborateur de la structure est bénéficiaire.
     *
     * @param  Collection<int, Profil>  $presents
     * @return list<array<string, mixed>>
     */
    private function habilitations(Collection $presents): array
    {
        if ($presents->isEmpty()) {
            return [];
        }

        $statuts = [
            'draft' => ['Brouillon', 'gris'],
            'pending_n1' => ['En attente N+1', 'orange'],
            'pending_n2' => ['En attente N+2', 'orange'],
            'pending_control' => ['En attente Contrôle', 'orange'],
            'approved' => ['Approuvée', 'bleu'],
            'in_progress' => ['En cours', 'bleu'],
            'completed' => ['Terminée', 'vert'],
            'rejected' => ['Rejetée', 'rouge'],
        ];

        return Habilitation::query()
            ->with(['requester:id,prenom,nom', 'beneficiary:id,prenom,nom,fonction'])
            ->whereIn('beneficiary_profile_id', $presents->pluck('id'))
            ->latest()
            ->limit(50)
            ->get()
            ->map(function (Habilitation $habilitation) use ($statuts) {
                [$statut, $ton] = $statuts[$habilitation->status] ?? [$habilitation->status, 'gris'];
                $applications = collect($habilitation->applications ?? [])->filter()->values();
                if (filled($habilitation->other_application)) {
                    $applications->push($habilitation->other_application);
                }

                return [
                    'id' => $habilitation->id,
                    'href' => '/habilitations/'.$habilitation->id,
                    'beneficiaire' => $habilitation->beneficiary ? trim($habilitation->beneficiary->prenom.' '.$habilitation->beneficiary->nom) : 'Non renseigné',
                    'beneficiaire_id' => $habilitation->beneficiary_profile_id,
                    'fonction' => $habilitation->beneficiary?->fonction,
                    'demandeur' => $habilitation->requester ? trim($habilitation->requester->prenom.' '.$habilitation->requester->nom) : 'Non renseigné',
                    'type' => $habilitation->request_type,
                    'applications' => $applications->all(),
                    'statut' => $statut,
                    'ton' => $ton,
                    'date' => $habilitation->created_at?->toDateString(),
                ];
            })
            ->all();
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
