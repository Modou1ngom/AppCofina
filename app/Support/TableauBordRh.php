<?php

namespace App\Support;

use App\Models\Departement;
use App\Models\Direction;
use App\Models\Filiale;
use App\Models\Habilitation;
use App\Models\Mission;
use App\Models\Profil;
use App\Models\ProfilMouvement;
use App\Models\ProfilRemuneration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TableauBordRh
{
    public function donnees(User $user, Request $request): array
    {
        $annee = $this->anneeDemandee((int) $request->input('annee', 0));
        $mois = $this->moisDemande((int) $request->input('mois', 0), $annee);
        $fenetre = $this->fenetre($mois, $annee);
        $base = $this->requete($user, 'toutes');
        $actifs = $this->actifs($base);

        $alertes = $this->alertes($base, $fenetre, $mois, $annee);
        $kpis = $this->kpis($base, $actifs, $fenetre, $mois, $annee);
        $aujourdhui = now();

        return [
            'titre' => 'Tableau de bord RH',
            'prenom' => $this->prenom($user),
            'date' => $aujourdhui->locale('fr')->translatedFormat('j F Y'),
            'mois' => $mois,
            'annee' => $annee,
            'mois_options' => $this->optionsMois(),
            'annees' => $this->optionsAnnees(),
            'rienATraiter' => collect($alertes)->every(fn (array $alerte) => $alerte['compte'] === 0),
            'alertes' => $alertes,
            'kpis' => $kpis,
            'graphiques' => [
                'directions' => $this->graphiqueDirections($actifs, $user),
                'contrats' => $this->graphiqueContrats($actifs),
                'evolution' => $this->graphiqueEvolution($base),
                'sites' => $this->graphiqueSites($actifs),
                'ages' => $this->graphiqueAges($actifs),
                'anciennete' => $this->graphiqueAnciennete($actifs),
                'nationalites' => $this->graphiqueNationalites($actifs),
                'front_back' => $this->graphiqueFrontBack($actifs),
                'categories' => $this->graphiqueCategories($actifs),
                'contrats_genre' => $this->graphiqueContratsGenre($actifs),
            ],
            'masse' => $this->masseSalariale($actifs),
            'genres' => $this->genres($actifs),
            'effectifs_globaux' => $this->effectifsGlobaux($actifs),
            'activite' => $this->activite($base),
            'habilitations' => $this->habilitations($user),
        ];
    }

    /**
     * @param  Builder<Profil>  $query
     */
    public static function appliquerAlerte(Builder $query, string $alerte): void
    {
        $aujourdHui = now()->toDateString();
        $dans30Jours = now()->addDays(30)->toDateString();

        match ($alerte) {
            'cdd' => $query->where('statut', 'actif')
                ->whereRaw('lower(type_contrat) like ?', ['%cdd%'])
                ->whereRaw('lower(type_contrat) not like ?', ['%cdi%'])
                ->whereDate('date_fin_contrat', '>=', $aujourdHui)
                ->whereDate('date_fin_contrat', '<=', $dans30Jours),
            'essai' => $query->where('statut', 'actif')
                ->whereNotNull('date_fin_essai')
                ->whereDate('date_fin_essai', '<=', $dans30Jours)
                ->where(function (Builder $q) {
                    $q->whereNull('validation_essai')->orWhere('validation_essai', '');
                }),
            'incomplet' => $query->where('statut', 'actif')->where(function (Builder $q) {
                $q->whereNull('piece_identite_chemin')->orWhere('piece_identite_chemin', '')
                    ->orWhereNull('document_contrat_chemin')->orWhere('document_contrat_chemin', '')
                    ->orWhere('dossier_a_jour', false);
            }),
            'enrolement' => $query->where('pointage_statut', Profil::POINTAGE_EN_ATTENTE),
            'departs' => $query->where('statut', 'actif')->where(function (Builder $q) use ($aujourdHui) {
                $q->whereDate('date_sortie', '>=', $aujourdHui)
                    ->orWhere(function (Builder $cdd) use ($aujourdHui) {
                        $cdd->whereRaw('lower(type_contrat) like ?', ['%cdd%'])
                            ->whereRaw('lower(type_contrat) not like ?', ['%cdi%'])
                            ->whereDate('date_fin_contrat', '>=', $aujourdHui);
                    });
            }),
            default => null,
        };
    }

    /**
     * Filtre les profils actifs selon la catégorie RH du tableau de bord (et éventuellement le sexe).
     *
     * @param  Builder<Profil>  $query
     */
    public static function appliquerCategorieRh(Builder $query, string $categorie, ?string $sexe = null): void
    {
        $categories = ['Directeurs', 'Cadres', 'Non-cadres', 'Stagiaires', 'Prestataires'];
        $sexe = in_array($sexe, ['f', 'h', 'nr'], true) ? $sexe : null;

        if ($categorie !== '' && ! in_array($categorie, $categories, true)) {
            return;
        }

        $query->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            });

        if ($categorie === '' && $sexe === null) {
            return;
        }

        $helper = new self;
        $ids = (clone $query)
            ->get(['id', 'genre', 'type_contrat', 'grade', 'fonction', 'categorie'])
            ->filter(function (Profil $profil) use ($helper, $categorie, $sexe) {
                if ($categorie !== '' && $helper->familleCategorie($profil) !== $categorie) {
                    return false;
                }

                if ($sexe === null) {
                    return true;
                }

                $genre = $helper->familleGenre($profil->genre);

                return $sexe === 'nr' ? $genre === null : $genre === $sexe;
            })
            ->pluck('id')
            ->all();

        $query->whereIn('id', $ids === [] ? [0] : $ids);
    }

    /**
     * Filtre les profils actifs selon la famille de contrat (CDI / CDD / Stage / Autre).
     *
     * @param  Builder<Profil>  $query
     */
    public static function appliquerContratRh(Builder $query, string $contrat): void
    {
        $contrats = ['CDI', 'CDD', 'Stage', 'Autre'];
        if (! in_array($contrat, $contrats, true)) {
            return;
        }

        $query->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            });

        $helper = new self;
        $ids = (clone $query)
            ->get(['id', 'type_contrat'])
            ->filter(fn (Profil $profil) => $helper->familleContrat($profil->type_contrat) === $contrat)
            ->pluck('id')
            ->all();

        $query->whereIn('id', $ids === [] ? [0] : $ids);
    }

    public static function libelleCategorieRh(string $categorie, ?string $sexe = null): string
    {
        $base = match ($categorie) {
            'Directeurs', 'Cadres', 'Non-cadres', 'Stagiaires', 'Prestataires' => $categorie,
            default => 'Effectif actif',
        };

        return match ($sexe) {
            'f' => $base.' — Femmes',
            'h' => $base.' — Hommes',
            default => $base,
        };
    }

    /**
     * Filtre les profils actifs selon la population (CDI+CDD / Stagiaires) et le type d'office.
     *
     * @param  Builder<Profil>  $query
     */
    public static function appliquerFrontBack(Builder $query, string $population, ?string $office = null): void
    {
        if ($population === 'tous') {
            $population = '';
        }

        $populations = ['CDI+CDD', 'Stagiaires'];
        $office = in_array($office, ['front', 'back'], true) ? $office : null;

        if ($population !== '' && ! in_array($population, $populations, true)) {
            return;
        }

        $query->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            });

        $helper = new self;
        $ids = (clone $query)
            ->get(['id', 'type_contrat', 'type_office'])
            ->filter(function (Profil $profil) use ($helper, $population, $office) {
                $famille = $helper->familleContrat($profil->type_contrat);
                if ($famille === 'Autre') {
                    return false;
                }

                $cle = $famille === 'Stage' ? 'Stagiaires' : 'CDI+CDD';
                if ($population !== '' && $cle !== $population) {
                    return false;
                }

                $typeOffice = $helper->familleOffice($profil->type_office);
                if ($typeOffice === null) {
                    return false;
                }

                return $office === null || $typeOffice === $office;
            })
            ->pluck('id')
            ->all();

        $query->whereIn('id', $ids === [] ? [0] : $ids);
    }

    public static function libelleFrontBack(string $population, ?string $office = null): string
    {
        $base = match ($population) {
            'CDI+CDD', 'Stagiaires' => $population,
            default => 'Front / Back Office',
        };

        return match ($office) {
            'front' => $base.' — Front Office',
            'back' => $base.' — Back Office',
            default => $base,
        };
    }

    /**
     * Filtre les profils actifs CDI+CDD selon la nationalité normalisée du tableau de bord.
     *
     * @param  Builder<Profil>  $query
     */
    public static function appliquerNationaliteRh(Builder $query, string $nationalite): void
    {
        if ($nationalite === '') {
            return;
        }

        $query->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            })
            ->where(function (Builder $q) {
                $q->whereRaw('lower(type_contrat) like ?', ['%cdi%'])
                    ->orWhereRaw('lower(type_contrat) like ?', ['%cdd%']);
            });

        if ($nationalite === 'tous') {
            return;
        }

        $helper = new self;
        $ids = (clone $query)
            ->get(['id', 'nationalite'])
            ->filter(fn (Profil $profil) => $helper->libelleNationalite($profil->nationalite) === $nationalite)
            ->pluck('id')
            ->all();

        $query->whereIn('id', $ids === [] ? [0] : $ids);
    }

    /**
     * @param  Builder<Profil>  $query
     */
    public static function appliquerEntite(Builder $query, string $entite, User $user): void
    {
        if ($entite === '' || $entite === 'toutes') {
            return;
        }

        if (str_starts_with($entite, 'filiale:')) {
            $id = (int) substr($entite, 8);
            $autorisees = $user->allowedFilialeIds();
            if (is_array($autorisees) && ! in_array($id, $autorisees, true)) {
                $query->whereRaw('0 = 1');

                return;
            }
            $query->where('filiale_id', $id);

            return;
        }

        $query->whereRaw('lower(entite) = ?', [mb_strtolower($entite)]);
    }

    /**
     * @return Builder<Profil>
     */
    private function requete(User $user, string $entite): Builder
    {
        $query = Profil::query();
        $user->applyProfilVisibilityScope($query);
        self::appliquerEntite($query, $entite, $user);

        return $query;
    }

    /**
     * @param  Builder<Profil>  $base
     * @return Builder<Profil>
     */
    private function actifs(Builder $base): Builder
    {
        return (clone $base)
            ->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            });
    }

    private function anneeDemandee(int $annee): int
    {
        $annees = $this->optionsAnnees();
        $courante = (int) now()->year;

        if ($annee === 0 || ! in_array($annee, $annees, true)) {
            return $courante;
        }

        return $annee;
    }

    private function moisDemande(int $mois, int $annee): int
    {
        $courant = (int) now()->month;
        if ($mois < 1 || $mois > 12) {
            return $annee === (int) now()->year ? $courant : 1;
        }

        if ($annee === (int) now()->year && $mois > $courant) {
            return $courant;
        }

        return $mois;
    }

    /**
     * @return array{debut: Carbon, fin: Carbon, debutPrecedent: Carbon, finPrecedent: Carbon}
     */
    private function fenetre(int $mois, int $annee): array
    {
        $debut = Carbon::createFromDate($annee, $mois, 1)->startOfDay();
        $fin = $debut->copy()->endOfMonth();
        if ($fin->gt(now())) {
            $fin = now()->endOfDay();
        }

        $debutPrecedent = $debut->copy()->subMonthNoOverflow()->startOfMonth();
        $finPrecedent = $debutPrecedent->copy()->endOfMonth();

        return compact('debut', 'fin', 'debutPrecedent', 'finPrecedent');
    }

    /**
     * @return list<array{valeur: int, libelle: string}>
     */
    private function optionsMois(): array
    {
        return [
            ['valeur' => 1, 'libelle' => 'Janvier'],
            ['valeur' => 2, 'libelle' => 'Février'],
            ['valeur' => 3, 'libelle' => 'Mars'],
            ['valeur' => 4, 'libelle' => 'Avril'],
            ['valeur' => 5, 'libelle' => 'Mai'],
            ['valeur' => 6, 'libelle' => 'Juin'],
            ['valeur' => 7, 'libelle' => 'Juillet'],
            ['valeur' => 8, 'libelle' => 'Août'],
            ['valeur' => 9, 'libelle' => 'Septembre'],
            ['valeur' => 10, 'libelle' => 'Octobre'],
            ['valeur' => 11, 'libelle' => 'Novembre'],
            ['valeur' => 12, 'libelle' => 'Décembre'],
        ];
    }

    /**
     * @return list<int>
     */
    private function optionsAnnees(): array
    {
        $courante = (int) now()->year;

        return range($courante, min(2020, $courante));
    }

    private function libellePeriode(int $mois, int $annee): string
    {
        $libelleMois = collect($this->optionsMois())->firstWhere('valeur', $mois)['libelle'] ?? '';

        return mb_strtolower((string) $libelleMois).' '.$annee;
    }

    /**
     * @return list<array{valeur: string, libelle: string}>
     */
    private function optionsEntite(User $user): array
    {
        $base = Profil::query();
        $user->applyProfilVisibilityScope($base);

        $entites = (clone $base)
            ->whereNotNull('entite')
            ->where('entite', '!=', '')
            ->distinct()
            ->orderBy('entite')
            ->pluck('entite');

        $entites = $entites->sortBy(fn (string $nom) => mb_strtolower($nom) === 'cofina' ? '0'.$nom : '1'.$nom)->values();

        $filialeIds = (clone $base)->whereNotNull('filiale_id')->distinct()->pluck('filiale_id');
        $filiales = Filiale::query()->whereIn('id', $filialeIds)->orderBy('nom')->get(['id', 'nom']);
        $dejaVues = $entites->map(fn (string $nom) => mb_strtolower($nom));

        $options = [['valeur' => 'toutes', 'libelle' => 'Toutes']];
        foreach ($entites as $nom) {
            $options[] = ['valeur' => $nom, 'libelle' => $nom];
        }
        foreach ($filiales as $filiale) {
            if ($dejaVues->contains(mb_strtolower((string) $filiale->nom))) {
                continue;
            }
            $options[] = ['valeur' => 'filiale:'.$filiale->id, 'libelle' => $filiale->nom];
        }

        return $options;
    }

    /**
     * @param  Builder<Profil>  $base
     * @param  array{debut: Carbon, fin: Carbon, debutPrecedent: Carbon, finPrecedent: Carbon}  $fenetre
     * @return list<array{cle: string, libelle: string, compte: int, ton: string, href: string, toujours?: bool}>
     */
    private function alertes(Builder $base, array $fenetre, int $mois, int $annee): array
    {
        $demandes = Mission::query()
            ->where('current_step', Mission::STEP_ATTENTE_SIGNATURE_RRH)
            ->count();

        $suffixe = 'de '.$this->libellePeriode($mois, $annee);

        return [
            [
                'cle' => 'demandes',
                'libelle' => 'Demandes en attente de validation',
                'compte' => $demandes,
                'ton' => 'rouge',
                'href' => '/missions/validation/signature-rrh',
            ],
            [
                'cle' => 'cdd',
                'libelle' => 'CDD arrivant à échéance sous 30 jours',
                'compte' => $this->compteAlerte($base, 'cdd'),
                'ton' => 'orange',
                'href' => '/profils?alerte=cdd',
            ],
            [
                'cle' => 'entrees',
                'libelle' => 'Entrées '.$suffixe,
                'compte' => $this->mouvements($base, 'date_entree', $fenetre['debut'], $fenetre['fin']),
                'ton' => 'bleu',
                'href' => '/profils/mouvements?type=arrivee',
                'toujours' => true,
            ],
            [
                'cle' => 'sorties',
                'libelle' => 'Sorties '.$suffixe,
                'compte' => $this->mouvements($base, 'date_sortie', $fenetre['debut'], $fenetre['fin']),
                'ton' => 'bleu',
                'href' => '/profils/mouvements?type=depart',
                'toujours' => true,
            ],
            [
                'cle' => 'enrolement',
                'libelle' => 'Enrôlements en cours',
                'compte' => $this->compteAlerte($base, 'enrolement'),
                'ton' => 'bleu',
                'href' => '/profils?alerte=enrolement',
            ],
        ];
    }

    /**
     * @param  Builder<Profil>  $base
     */
    private function compteAlerte(Builder $base, string $alerte): int
    {
        $query = clone $base;
        self::appliquerAlerte($query, $alerte);

        return $query->count();
    }

    /**
     * @param  Builder<Profil>  $base
     * @param  Builder<Profil>  $actifs
     * @param  array{debut: Carbon, fin: Carbon, debutPrecedent: Carbon, finPrecedent: Carbon}  $fenetre
     * @return list<array<string, mixed>>
     */
    private function kpis(Builder $base, Builder $actifs, array $fenetre, int $mois, int $annee): array
    {
        $effectif = $this->effectifAu($base, $fenetre['fin']);
        $effectifPrecedent = $this->effectifAu($base, $fenetre['finPrecedent']);
        $entrees = $this->mouvements($base, 'date_entree', $fenetre['debut'], $fenetre['fin']);
        $entreesPrecedentes = $this->mouvements($base, 'date_entree', $fenetre['debutPrecedent'], $fenetre['finPrecedent']);
        $sorties = $this->mouvements($base, 'date_sortie', $fenetre['debut'], $fenetre['fin']);
        $sortiesPrecedentes = $this->mouvements($base, 'date_sortie', $fenetre['debutPrecedent'], $fenetre['finPrecedent']);
        $anciennete = $this->ancienneteMoyenneJours($base, $fenetre['fin']);
        $anciennetePrecedente = $this->ancienneteMoyenneJours($base, $fenetre['finPrecedent']);
        $completude = $this->tauxCompletude($actifs);

        $suffixe = 'de '.$this->libellePeriode($mois, $annee);
        $sansPrecedent = fn (int $precedent) => $precedent === 0 ? 'Aucune sur la période précédente' : null;

        return [
            $this->kpi('effectif', 'Effectif actif', true, $this->nombre($effectif), $this->variation((float) $effectif, (float) $effectifPrecedent), $this->serieEffectif($base)),
            $this->kpi('entrees', 'Entrées '.$suffixe, true, $this->nombre($entrees), $this->variation((float) $entrees, (float) $entreesPrecedentes), $this->serieMouvements($base, 'date_entree'), $sansPrecedent($entreesPrecedentes)),
            $this->kpi('sorties', 'Sorties '.$suffixe, true, $this->nombre($sorties), $this->variation((float) $sorties, (float) $sortiesPrecedentes), $this->serieMouvements($base, 'date_sortie'), $sansPrecedent($sortiesPrecedentes)),
            $this->kpi(
                'anciennete',
                'Ancienneté moyenne',
                $anciennete !== null,
                $this->texteAnciennete($anciennete),
                $this->variation($anciennete, $anciennetePrecedente),
                $anciennete === null ? null : $this->serieAnciennete($base),
            ),
            $this->kpi(
                'completude',
                'Dossiers complets',
                $completude !== null,
                $completude === null ? 'Non disponible' : $this->nombre($completude, 1).' %',
                null,
                null,
                'Pièce d’identité et contrat joints',
            ),
        ];
    }

    /**
     * @param  list<float>|null  $sparkline
     * @return array<string, mixed>
     */
    private function kpi(string $cle, string $libelle, bool $disponible, string $valeur, ?array $variation, ?array $sparkline, ?string $aide = null): array
    {
        return [
            'cle' => $cle,
            'libelle' => $libelle,
            'disponible' => $disponible,
            'valeur' => $valeur,
            'variation' => $variation,
            'sparkline' => $sparkline,
            'aide' => $variation === null ? $aide : null,
        ];
    }

    /**
     * @param  Builder<Profil>  $base
     */
    private function effectifAu(Builder $base, Carbon $date): int
    {
        $jour = $date->toDateString();

        return (clone $base)
            ->where(function (Builder $q) use ($jour) {
                $q->whereNull('date_entree')->orWhereDate('date_entree', '<=', $jour);
            })
            ->where(function (Builder $q) use ($jour) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', $jour);
            })
            ->where(function (Builder $q) use ($jour) {
                $q->where('statut', 'actif')->orWhereDate('date_sortie', '>', $jour);
            })
            ->count();
    }

    /**
     * @param  Builder<Profil>  $base
     */
    private function mouvements(Builder $base, string $colonne, Carbon $debut, Carbon $fin): int
    {
        return (clone $base)
            ->whereBetween($colonne, [$debut->toDateString(), $fin->toDateString()])
            ->count();
    }

    /**
     * @param  Builder<Profil>  $base
     */
    private function ancienneteMoyenneJours(Builder $base, Carbon $date): ?float
    {
        $jour = $date->copy()->startOfDay();
        $profils = (clone $base)
            ->where(function (Builder $q) use ($jour) {
                $q->whereNull('date_entree')->orWhereDate('date_entree', '<=', $jour);
            })
            ->where(function (Builder $q) use ($jour) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', $jour);
            })
            ->where(function (Builder $q) use ($jour) {
                $q->where('statut', 'actif')->orWhereDate('date_sortie', '>', $jour);
            })
            ->get(['date_embauche', 'date_entree']);

        $durees = [];
        foreach ($profils as $profil) {
            $debut = $profil->date_embauche ?? $profil->date_entree;
            if (! $debut || $debut->greaterThan($jour)) {
                continue;
            }
            $durees[] = $debut->diffInDays($jour);
        }

        if ($durees === []) {
            return null;
        }

        return array_sum($durees) / count($durees);
    }

    /**
     * @param  Builder<Profil>  $actifs
     */
    private function tauxCompletude(Builder $actifs): ?float
    {
        $total = (clone $actifs)->count();
        if ($total === 0) {
            return null;
        }

        $complets = (clone $actifs)
            ->where('prenom', '!=', '')
            ->where('nom', '!=', '')
            ->where('email', '!=', '')
            ->where('fonction', '!=', '')
            ->where('type_contrat', '!=', '')
            ->where('piece_identite_chemin', '!=', '')
            ->where('document_contrat_chemin', '!=', '')
            ->whereNotNull('prenom')
            ->whereNotNull('nom')
            ->whereNotNull('email')
            ->whereNotNull('fonction')
            ->whereNotNull('type_contrat')
            ->whereNotNull('piece_identite_chemin')
            ->whereNotNull('document_contrat_chemin')
            ->count();

        return ($complets / $total) * 100;
    }

    /**
     * @param  Builder<Profil>  $base
     * @return list<float>
     */
    private function serieEffectif(Builder $base): array
    {
        return collect($this->mois())->map(fn (Carbon $mois) => (float) $this->effectifAu($base, $mois->copy()->endOfMonth()->min(now())))->all();
    }

    /**
     * @param  Builder<Profil>  $base
     * @return list<float>
     */
    private function serieMouvements(Builder $base, string $colonne): array
    {
        return collect($this->mois())->map(function (Carbon $mois) use ($base, $colonne) {
            return (float) $this->mouvements($base, $colonne, $mois->copy()->startOfMonth(), $mois->copy()->endOfMonth()->min(now()));
        })->all();
    }

    /**
     * @param  Builder<Profil>  $base
     * @return list<float>
     */
    private function serieAnciennete(Builder $base): array
    {
        return collect($this->mois())->map(function (Carbon $mois) use ($base) {
            $jours = $this->ancienneteMoyenneJours($base, $mois->copy()->endOfMonth()->min(now()));

            return $jours === null ? 0.0 : round($jours / 365.25, 2);
        })->all();
    }

    /**
     * @return list<Carbon>
     */
    private function mois(): array
    {
        $mois = [];
        for ($i = 11; $i >= 0; $i--) {
            $mois[] = now()->copy()->startOfMonth()->subMonths($i);
        }

        return $mois;
    }

    /**
     * @return array{sens: string, texte: string}|null
     */
    private function variation(?float $actuel, ?float $precedent): ?array
    {
        if ($actuel === null || $precedent === null) {
            return null;
        }

        if (abs($precedent) < 0.00001) {
            if (abs($actuel) < 0.00001) {
                return ['sens' => 'stable', 'texte' => '0 %'];
            }

            return null;
        }

        $delta = (($actuel - $precedent) / abs($precedent)) * 100;
        $sens = $delta > 0.05 ? 'hausse' : ($delta < -0.05 ? 'baisse' : 'stable');

        return ['sens' => $sens, 'texte' => $this->nombre(abs($delta), 1).' %'];
    }

    private function texteAnciennete(?float $jours): string
    {
        if ($jours === null) {
            return 'Non disponible';
        }

        if ($jours < 365.25) {
            return max(0, (int) round($jours / 30.44)).' mois';
        }

        return $this->nombre($jours / 365.25, 1).' ans';
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{titre: string, lignes: list<array{libelle: string, valeur: int}>, vide: bool}
     */
    private function graphiqueDirections(Builder $actifs, User $user): array
    {
        $cle = fn (?string $valeur) => mb_strtolower(trim((string) $valeur));
        $directions = Direction::query()->orderBy('nom')->get(['id', 'nom'])->keyBy(fn (Direction $direction) => $cle($direction->nom));
        $directionsParId = $directions->keyBy('id');
        $parDepartement = Departement::query()
            ->whereNotNull('direction_id')
            ->get(['nom', 'direction_id'])
            ->mapWithKeys(fn (Departement $departement) => [$cle($departement->nom) => (int) $departement->direction_id]);

        $comptes = [];
        $sansDirection = 0;
        $parDepartementNom = [];
        foreach ((clone $actifs)->get(['id', 'direction', 'departement']) as $profil) {
            $nomDepartement = $cle($profil->getRawOriginal('departement'));
            if ($nomDepartement !== '') {
                $parDepartementNom[$nomDepartement] = ($parDepartementNom[$nomDepartement] ?? 0) + 1;
            }
            $direction = $cle($profil->direction);
            $departement = $cle($profil->getRawOriginal('departement'));
            $trouvee = $directions->get($direction)
                ?? $directionsParId->get($parDepartement->get($departement))
                ?? $directions->get($departement)
                ?? $directionsParId->get($parDepartement->get($direction));
            if ($trouvee === null) {
                $sansDirection++;

                continue;
            }
            $comptes[$trouvee->id] = ($comptes[$trouvee->id] ?? 0) + 1;
        }

        $peutConsulter = $user->isAdmin() || $user->isResponsableRh();
        $lignes = $directions
            ->map(fn (Direction $direction) => [
                'libelle' => $direction->nom,
                'valeur' => $comptes[$direction->id] ?? 0,
                'href' => $peutConsulter ? '/directions/'.$direction->id : null,
            ])
            ->sortByDesc('valeur')
            ->values()
            ->all();

        if ($sansDirection > 0) {
            $lignes[] = ['libelle' => 'Sans direction', 'valeur' => $sansDirection, 'href' => null];
        }

        $nomResponsable = fn (?Profil $profil) => $profil ? trim($profil->prenom.' '.$profil->nom) : null;
        $departements = Departement::query()->with('responsable:id,prenom,nom')->orderBy('nom')->get(['id', 'nom', 'direction_id', 'responsable_departement_id']);
        $ligneDepartement = fn (Departement $departement) => [
            'id' => $departement->id,
            'nom' => $departement->nom,
            'effectif' => $parDepartementNom[$cle($departement->nom)] ?? 0,
            'responsable' => $nomResponsable($departement->responsable),
            'href' => $peutConsulter ? '/departements/'.$departement->id : null,
        ];
        $arbre = Direction::query()->with('responsable:id,prenom,nom')->orderBy('nom')->get(['id', 'nom', 'responsable_id'])
            ->map(fn (Direction $direction) => [
                'id' => $direction->id,
                'nom' => $direction->nom,
                'effectif' => $comptes[$direction->id] ?? 0,
                'responsable' => $nomResponsable($direction->responsable),
                'href' => $peutConsulter ? '/directions/'.$direction->id : null,
                'departements' => $departements->where('direction_id', $direction->id)->map($ligneDepartement)->values()->all(),
            ])
            ->sortByDesc('effectif')
            ->values()
            ->all();

        $dg = Profil::query()
            ->where('statut', 'actif')
            ->where(function (Builder $q) {
                $q->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            })
            ->whereRaw("lower(trim(coalesce(fonction, ''))) = ?", ['directeur général'])
            ->orderBy('id')
            ->first(['id', 'prenom', 'nom']);

        $rattaches = collect();
        if ($dg !== null) {
            $rattaches = (clone $actifs)
                ->where('n_plus_1_id', $dg->id)
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(['id', 'prenom', 'nom', 'fonction']);
        }

        return [
            'titre' => 'Effectif par direction',
            'arbre' => $arbre,
            'direction_generale' => [
                'nom' => 'Direction Générale',
                'responsable' => $nomResponsable($dg),
                'href' => $dg && $peutConsulter ? '/profils/'.$dg->id : null,
                'effectif_direct' => $rattaches->count(),
                'rattaches' => $rattaches->map(fn (Profil $profil) => [
                    'id' => $profil->id,
                    'nom' => trim($profil->prenom.' '.$profil->nom),
                    'fonction' => $profil->fonction,
                    'href' => $peutConsulter ? '/profils/'.$profil->id : null,
                ])->values()->all(),
                'departements' => $departements->whereNull('direction_id')->map($ligneDepartement)->sortByDesc('effectif')->values()->all(),
            ],
            'departements_sans_direction' => [],
            'lignes' => $lignes,
            'vide' => array_sum(array_column($lignes, 'valeur')) === 0,
            'note' => $sansDirection > 0
                ? $sansDirection.' collaborateur'.($sansDirection > 1 ? 's' : '').' sans direction : leur département n’est pas encore relié à une direction.'
                : null,
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{titre: string, total: int, segments: list<array{libelle: string, valeur: int, part: float, couleur: string}>, vide: bool}
     */
    private function graphiqueContrats(Builder $actifs): array
    {
        $compteurs = ['CDI' => 0, 'CDD' => 0, 'Stage' => 0, 'Autre' => 0];
        foreach ((clone $actifs)->pluck('type_contrat') as $type) {
            $compteurs[$this->familleContrat($type)]++;
        }

        $total = array_sum($compteurs);
        $couleurs = [
            'CDI' => '#2563EB',
            'CDD' => '#C2410C',
            'Stage' => '#0F766E',
            'Autre' => '#475569',
        ];
        $segments = [];
        foreach ($compteurs as $libelle => $valeur) {
            if ($valeur === 0) {
                continue;
            }
            $segments[] = [
                'libelle' => $libelle,
                'valeur' => $valeur,
                'part' => $total > 0 ? round(($valeur / $total) * 100, 1) : 0,
                'couleur' => $couleurs[$libelle],
                'href' => '/profils?'.http_build_query([
                    'statut' => 'actif',
                    'contrat_rh' => $libelle,
                ]),
            ];
        }

        return [
            'titre' => 'Répartition par type de contrat',
            'total' => $total,
            'segments' => $segments,
            'vide' => $total === 0,
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     total: int,
     *     contrats: list<array{libelle: string, cle: string, valeur: int, part: int, couleur: string, href: string}>,
     *     genres: array{f: int, h: int, part_f: int, part_h: int, href_f: string, href_h: string},
     *     age_moyen: int|null,
     *     anciennete_moyenne: int|null
     * }
     */
    private function effectifsGlobaux(Builder $actifs): array
    {
        $compteurs = ['CDI' => 0, 'CDD' => 0, 'Stage' => 0, 'Autre' => 0];
        $femmes = 0;
        $hommes = 0;
        $ages = [];
        $joursAnciennete = [];
        $aujourdhui = now()->startOfDay();

        foreach ((clone $actifs)->get(['type_contrat', 'genre', 'date_naissance', 'age', 'date_embauche', 'date_entree']) as $profil) {
            $compteurs[$this->familleContrat($profil->type_contrat)]++;

            $genre = $this->familleGenre($profil->genre);
            if ($genre === 'f') {
                $femmes++;
            } elseif ($genre === 'h') {
                $hommes++;
            }

            $age = $this->ageDuProfil($profil);
            if ($age !== null) {
                $ages[] = $age;
            }

            $debut = $profil->date_embauche ?? $profil->date_entree;
            if ($debut && ! $debut->greaterThan($aujourdhui)) {
                $joursAnciennete[] = $debut->diffInDays($aujourdhui);
            }
        }

        $total = array_sum($compteurs);
        $libelles = [
            'CDI' => 'CDI',
            'CDD' => 'CDD',
            'Stage' => 'Stagiaires',
            'Autre' => 'Prestataires',
        ];
        $couleurs = [
            'CDI' => '#2563EB',
            'CDD' => '#16A34A',
            'Stage' => '#7C3AED',
            'Autre' => '#94A3B8',
        ];

        $contrats = [];
        foreach ($compteurs as $cle => $valeur) {
            if ($cle === 'Autre') {
                continue;
            }

            $contrats[] = [
                'libelle' => $libelles[$cle],
                'cle' => $cle,
                'valeur' => $valeur,
                'part' => $total > 0 ? (int) round(($valeur / $total) * 100) : 0,
                'couleur' => $couleurs[$cle],
                'href' => '/profils?'.http_build_query([
                    'statut' => 'actif',
                    'contrat_rh' => $cle,
                ]),
            ];
        }

        $totalGenres = $femmes + $hommes;

        return [
            'total' => $total,
            'contrats' => $contrats,
            'genres' => [
                'f' => $femmes,
                'h' => $hommes,
                'part_f' => $totalGenres > 0 ? (int) round(($femmes / $totalGenres) * 100) : 0,
                'part_h' => $totalGenres > 0 ? (int) round(($hommes / $totalGenres) * 100) : 0,
                'href_f' => '/profils?'.http_build_query(['statut' => 'actif', 'sexe' => 'f']),
                'href_h' => '/profils?'.http_build_query(['statut' => 'actif', 'sexe' => 'h']),
            ],
            'age_moyen' => $ages === [] ? null : (int) round(array_sum($ages) / count($ages)),
            'anciennete_moyenne' => $joursAnciennete === []
                ? null
                : (int) round((array_sum($joursAnciennete) / count($joursAnciennete)) / 365.25),
        ];
    }

    private function familleContrat(?string $type): string
    {
        $valeur = mb_strtolower(trim((string) $type));
        if ($valeur === '') {
            return 'Autre';
        }
        if (str_contains($valeur, 'stag')) {
            return 'Stage';
        }
        if (str_contains($valeur, 'cdd')) {
            return 'CDD';
        }
        if (str_contains($valeur, 'cdi')) {
            return 'CDI';
        }

        return 'Autre';
    }

    /**
     * @param  Builder<Profil>  $base
     * @return array{titre: string, points: list<array{libelle: string, valeur: int}>, vide: bool}
     */
    private function graphiqueEvolution(Builder $base): array
    {
        $points = collect($this->mois())->map(function (Carbon $mois) use ($base) {
            return [
                'libelle' => $mois->locale('fr')->isoFormat('MMM YY'),
                'valeur' => $this->effectifAu($base, $mois->copy()->endOfMonth()->min(now())),
            ];
        })->all();

        return [
            'titre' => 'Évolution de l\'effectif sur 12 mois',
            'points' => $points,
            'vide' => collect($points)->every(fn (array $point) => $point['valeur'] === 0),
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{titre: string, lignes: list<array{libelle: string, valeur: int}>, vide: bool}
     */
    private function graphiqueSites(Builder $actifs): array
    {
        $lignes = (clone $actifs)
            ->get(['ville', 'site'])
            ->groupBy(function (Profil $profil) {
                $ville = trim((string) $profil->ville);
                if ($ville !== '') {
                    return $ville;
                }
                $site = trim((string) $profil->site);

                return $site !== '' ? $site : 'Non renseigné';
            })
            ->map(fn ($groupe, string $libelle) => ['libelle' => $libelle, 'valeur' => $groupe->count()])
            ->sortByDesc('valeur')
            ->take(8)
            ->values()
            ->all();

        return [
            'titre' => 'Répartition par agence / ville',
            'lignes' => $lignes,
            'vide' => $lignes === [],
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     titre: string,
     *     lignes: list<array{libelle: string, front: int, back: int, total: int}>,
     *     front: int,
     *     back: int,
     *     total: int,
     *     part_front: float,
     *     part_back: float,
     *     vide: bool
     * }
     */
    private function graphiqueFrontBack(Builder $actifs): array
    {
        $lignes = [
            'CDI+CDD' => [
                'libelle' => 'CDI+CDD',
                'front' => 0,
                'back' => 0,
                'total' => 0,
                'href' => $this->hrefFrontBack('CDI+CDD'),
                'href_front' => $this->hrefFrontBack('CDI+CDD', 'front'),
                'href_back' => $this->hrefFrontBack('CDI+CDD', 'back'),
            ],
            'Stagiaires' => [
                'libelle' => 'Stagiaires',
                'front' => 0,
                'back' => 0,
                'total' => 0,
                'href' => $this->hrefFrontBack('Stagiaires'),
                'href_front' => $this->hrefFrontBack('Stagiaires', 'front'),
                'href_back' => $this->hrefFrontBack('Stagiaires', 'back'),
            ],
        ];

        foreach ((clone $actifs)->get(['type_contrat', 'type_office']) as $profil) {
            $famille = $this->familleContrat($profil->type_contrat);
            $cle = $famille === 'Stage' ? 'Stagiaires' : 'CDI+CDD';
            if ($famille === 'Autre') {
                continue;
            }

            $office = $this->familleOffice($profil->type_office);
            if ($office === null) {
                continue;
            }

            $lignes[$cle][$office]++;
            $lignes[$cle]['total']++;
        }

        $front = array_sum(array_column($lignes, 'front'));
        $back = array_sum(array_column($lignes, 'back'));
        $total = $front + $back;

        return [
            'titre' => 'Répartition Front Office / Back Office',
            'lignes' => array_values($lignes),
            'front' => $front,
            'back' => $back,
            'total' => $total,
            'part_front' => $total > 0 ? round(($front / $total) * 100) : 0.0,
            'part_back' => $total > 0 ? round(($back / $total) * 100) : 0.0,
            'href' => $this->hrefFrontBack(''),
            'href_front' => $this->hrefFrontBack('', 'front'),
            'href_back' => $this->hrefFrontBack('', 'back'),
            'vide' => $total === 0,
        ];
    }

    private function hrefFrontBack(string $population, ?string $office = null): string
    {
        $params = [
            'statut' => 'actif',
            'population_rh' => $population !== '' ? $population : 'tous',
        ];
        if (in_array($office, ['front', 'back'], true)) {
            $params['office'] = $office;
        }

        return '/profils?'.http_build_query($params);
    }

    private function familleOffice(?string $typeOffice): ?string
    {
        $valeur = mb_strtolower(trim((string) $typeOffice));
        if ($valeur === '') {
            return null;
        }
        if (str_contains($valeur, 'front')) {
            return 'front';
        }
        if (str_contains($valeur, 'back')) {
            return 'back';
        }

        return null;
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     titre: string,
     *     lignes: list<array{libelle: string, f: int, h: int, total: int, part: float}>,
     *     femmes: int,
     *     hommes: int,
     *     total: int,
     *     vide: bool
     * }
     */
    private function graphiqueCategories(Builder $actifs): array
    {
        $ordre = ['Directeurs', 'Cadres', 'Non-cadres', 'Stagiaires'];
        $lignes = [];
        foreach ($ordre as $libelle) {
            $lignes[$libelle] = [
                'libelle' => $libelle,
                'f' => 0,
                'h' => 0,
                'total' => 0,
                'part' => 0.0,
                'href' => $this->hrefCategorieRh($libelle),
                'href_f' => $this->hrefCategorieRh($libelle, 'f'),
                'href_h' => $this->hrefCategorieRh($libelle, 'h'),
            ];
        }

        foreach ((clone $actifs)->get(['genre', 'type_contrat', 'grade', 'fonction', 'categorie']) as $profil) {
            $cle = $this->familleCategorie($profil);
            if (! isset($lignes[$cle])) {
                continue;
            }
            $sexe = $this->familleGenre($profil->genre);
            if ($sexe === 'f') {
                $lignes[$cle]['f']++;
            } elseif ($sexe === 'h') {
                $lignes[$cle]['h']++;
            }
            $lignes[$cle]['total']++;
        }

        $total = array_sum(array_column($lignes, 'total'));
        foreach ($lignes as &$ligne) {
            $ligne['part'] = $total > 0 ? round(($ligne['total'] / $total) * 100) : 0.0;
        }
        unset($ligne);

        return [
            'titre' => 'Effectif par catégorie et par sexe',
            'lignes' => array_values($lignes),
            'femmes' => array_sum(array_column($lignes, 'f')),
            'hommes' => array_sum(array_column($lignes, 'h')),
            'total' => $total,
            'href_f' => $this->hrefCategorieRh('', 'f'),
            'href_h' => $this->hrefCategorieRh('', 'h'),
            'href' => $this->hrefCategorieRh(''),
            'vide' => $total === 0,
        ];
    }

    private function hrefCategorieRh(string $categorie, ?string $sexe = null): string
    {
        $params = ['statut' => 'actif'];
        if ($categorie !== '') {
            $params['categorie_rh'] = $categorie;
        }
        if (in_array($sexe, ['f', 'h'], true)) {
            $params['sexe'] = $sexe;
        }

        return '/profils?'.http_build_query($params);
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     titre: string,
     *     lignes: list<array{libelle: string, f: int, h: int, total: int, part: float, href: string, href_f: string, href_h: string}>,
     *     femmes: int,
     *     hommes: int,
     *     total: int,
     *     href: string,
     *     href_f: string,
     *     href_h: string,
     *     vide: bool
     * }
     */
    private function graphiqueContratsGenre(Builder $actifs): array
    {
        $ordre = [
            'CDI' => 'CDI',
            'CDD' => 'CDD',
            'Stage' => 'Stagiaires',
        ];
        $lignes = [];
        foreach ($ordre as $cle => $libelle) {
            $lignes[$cle] = [
                'libelle' => $libelle,
                'f' => 0,
                'h' => 0,
                'total' => 0,
                'part' => 0.0,
                'href' => $this->hrefContratRh($cle),
                'href_f' => $this->hrefContratRh($cle, 'f'),
                'href_h' => $this->hrefContratRh($cle, 'h'),
            ];
        }

        foreach ((clone $actifs)->get(['genre', 'type_contrat']) as $profil) {
            $cle = $this->familleContrat($profil->type_contrat);
            if (! isset($lignes[$cle])) {
                continue;
            }
            $sexe = $this->familleGenre($profil->genre);
            if ($sexe === 'f') {
                $lignes[$cle]['f']++;
            } elseif ($sexe === 'h') {
                $lignes[$cle]['h']++;
            }
            $lignes[$cle]['total']++;
        }

        $total = array_sum(array_column($lignes, 'total'));
        foreach ($lignes as &$ligne) {
            $ligne['part'] = $total > 0 ? round(($ligne['total'] / $total) * 100) : 0.0;
        }
        unset($ligne);

        return [
            'titre' => 'Effectif par type de contrat et par sexe',
            'lignes' => array_values($lignes),
            'femmes' => array_sum(array_column($lignes, 'f')),
            'hommes' => array_sum(array_column($lignes, 'h')),
            'total' => $total,
            'href_f' => $this->hrefContratRh('', 'f'),
            'href_h' => $this->hrefContratRh('', 'h'),
            'href' => $this->hrefContratRh(''),
            'vide' => $total === 0,
        ];
    }

    private function hrefContratRh(string $contrat, ?string $sexe = null): string
    {
        $params = ['statut' => 'actif'];
        if ($contrat !== '') {
            $params['contrat_rh'] = $contrat;
        }
        if (in_array($sexe, ['f', 'h'], true)) {
            $params['sexe'] = $sexe;
        }

        return '/profils?'.http_build_query($params);
    }

    private function familleCategorie(Profil $profil): string
    {
        $contrat = $this->familleContrat($profil->type_contrat);
        if ($contrat === 'Stage') {
            return 'Stagiaires';
        }
        if ($contrat === 'Autre') {
            return 'Prestataires';
        }

        $fonction = mb_strtolower(trim((string) $profil->getRawOriginal('fonction')));
        if ($fonction !== '' && preg_match('/\b(directeur|directrice|dg|dga|md)\b/u', $fonction)) {
            return 'Directeurs';
        }

        $grade = strtoupper(trim((string) $profil->grade));
        if ($grade !== '' && preg_match('/^(VII|VI|7|6)\b/', $grade)) {
            return 'Directeurs';
        }
        if ($grade !== '' && preg_match('/^(V|IV|5|4)\b/', $grade)) {
            return 'Cadres';
        }
        if ($grade !== '' && preg_match('/^(III|II|I|3|2|1)\b/', $grade)) {
            return 'Non-cadres';
        }

        $categorie = mb_strtolower(trim((string) $profil->categorie));
        if ($categorie !== '' && preg_match('/directeur/', $categorie)) {
            return 'Directeurs';
        }
        if ($categorie !== '' && preg_match('/\bcadre\b/', $categorie) && ! preg_match('/non/', $categorie)) {
            return 'Cadres';
        }

        return 'Non-cadres';
    }

    private function familleGenre(?string $genre): ?string
    {
        $valeur = mb_strtolower(trim((string) $genre));

        return match (true) {
            in_array($valeur, ['femme', 'f', 'feminin', 'féminin'], true) => 'f',
            in_array($valeur, ['homme', 'h', 'm', 'masculin'], true) => 'h',
            default => null,
        };
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{titre: string, lignes: list<array{libelle: string, valeur: int}>, vide: bool}
     */
    private function graphiqueAges(Builder $actifs): array
    {
        $tranches = [
            '< 25 ans' => 0,
            '25-34 ans' => 0,
            '35-44 ans' => 0,
            '45-54 ans' => 0,
            '>= 55 ans' => 0,
        ];

        foreach ($this->profilsCdiCdd($actifs)->get(['date_naissance', 'age']) as $profil) {
            $age = $this->ageDuProfil($profil);
            if ($age === null) {
                continue;
            }

            $cle = match (true) {
                $age < 25 => '< 25 ans',
                $age <= 34 => '25-34 ans',
                $age <= 44 => '35-44 ans',
                $age <= 54 => '45-54 ans',
                default => '>= 55 ans',
            };
            $tranches[$cle]++;
        }

        $lignes = collect($tranches)
            ->map(fn (int $valeur, string $libelle) => ['libelle' => $libelle, 'valeur' => $valeur])
            ->values()
            ->all();

        return [
            'titre' => "TRANCHES D'AGES (CDI+CDD)",
            'lignes' => $lignes,
            'vide' => array_sum($tranches) === 0,
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     titre: string,
     *     moyenne: string|null,
     *     total: int,
     *     segments: list<array{libelle: string, valeur: int, part: float, couleur: string}>,
     *     vide: bool
     * }
     */
    private function graphiqueAnciennete(Builder $actifs): array
    {
        $compteurs = [
            '< 2 ans' => 0,
            '2 - 5 ans' => 0,
            '> 5 ans' => 0,
        ];
        $couleurs = [
            '< 2 ans' => '#2563EB',
            '2 - 5 ans' => '#EA580C',
            '> 5 ans' => '#16A34A',
        ];
        $jours = [];
        $aujourdhui = now()->startOfDay();

        foreach ((clone $actifs)->get(['date_embauche', 'date_entree']) as $profil) {
            $debut = $profil->date_embauche ?? $profil->date_entree;
            if (! $debut || $debut->greaterThan($aujourdhui)) {
                continue;
            }

            $duree = $debut->diffInDays($aujourdhui);
            $jours[] = $duree;
            $annees = $duree / 365.25;
            $cle = match (true) {
                $annees < 2 => '< 2 ans',
                $annees <= 5 => '2 - 5 ans',
                default => '> 5 ans',
            };
            $compteurs[$cle]++;
        }

        $total = array_sum($compteurs);
        $segments = [];
        foreach ($compteurs as $libelle => $valeur) {
            $segments[] = [
                'libelle' => $libelle,
                'valeur' => $valeur,
                'part' => $total > 0 ? round(($valeur / $total) * 100, 1) : 0.0,
                'couleur' => $couleurs[$libelle],
            ];
        }

        $moyenne = null;
        if ($jours !== []) {
            $moyenneJours = array_sum($jours) / count($jours);
            $moyenne = $moyenneJours < 365.25
                ? max(0, (int) round($moyenneJours / 30.44)).' mois'
                : $this->nombre($moyenneJours / 365.25, 0).' ans';
        }

        return [
            'titre' => 'ANCIENNETE',
            'moyenne' => $moyenne,
            'total' => $total,
            'segments' => $segments,
            'vide' => $total === 0,
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return array{
     *     titre: string,
     *     total: int,
     *     lignes: list<array{libelle: string, valeur: int, drapeau: string|null}>,
     *     vide: bool
     * }
     */
    private function graphiqueNationalites(Builder $actifs): array
    {
        $comptes = [];
        foreach ($this->profilsCdiCdd($actifs)->pluck('nationalite') as $nationalite) {
            $libelle = $this->libelleNationalite($nationalite);
            $comptes[$libelle] = ($comptes[$libelle] ?? 0) + 1;
        }

        $lignes = collect($comptes)
            ->map(fn (int $valeur, string $libelle) => [
                'libelle' => $libelle,
                'valeur' => $valeur,
                'drapeau' => $this->drapeauNationalite($libelle),
                'href' => $this->hrefNationaliteRh($libelle),
            ])
            ->sort(function (array $a, array $b) {
                if ($a['libelle'] === 'Non renseignée') {
                    return 1;
                }
                if ($b['libelle'] === 'Non renseignée') {
                    return -1;
                }

                return $b['valeur'] <=> $a['valeur'] ?: strcmp($a['libelle'], $b['libelle']);
            })
            ->values()
            ->all();

        return [
            'titre' => 'Nationalité (CDI+CDD)',
            'total' => array_sum($comptes),
            'href' => $this->hrefNationaliteRh('tous'),
            'lignes' => $lignes,
            'vide' => $lignes === [],
        ];
    }

    private function hrefNationaliteRh(string $nationalite): string
    {
        return '/profils?'.http_build_query([
            'statut' => 'actif',
            'nationalite_rh' => $nationalite,
        ]);
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return Builder<Profil>
     */
    private function profilsCdiCdd(Builder $actifs): Builder
    {
        return (clone $actifs)->where(function (Builder $q) {
            $q->whereRaw('lower(type_contrat) like ?', ['%cdi%'])
                ->orWhere(function (Builder $cdd) {
                    $cdd->whereRaw('lower(type_contrat) like ?', ['%cdd%']);
                });
        });
    }

    private function ageDuProfil(Profil $profil): ?int
    {
        if ($profil->date_naissance) {
            return $profil->date_naissance->age;
        }

        $age = $profil->age;
        if ($age === null || $age === '') {
            return null;
        }

        return is_numeric($age) ? (int) $age : null;
    }

    private function libelleNationalite(mixed $nationalite): string
    {
        $valeur = trim((string) $nationalite);
        if ($valeur === '') {
            return 'Non renseignée';
        }

        $cle = mb_strtolower($valeur);
        $aliases = [
            'senegal' => 'Sénégalaise',
            'sénégal' => 'Sénégalaise',
            'senegalaise' => 'Sénégalaise',
            'sénégalaise' => 'Sénégalaise',
            'senegalais' => 'Sénégalaise',
            'sénégalais' => 'Sénégalaise',
            'burkina' => 'Burkinabe',
            'burkina faso' => 'Burkinabe',
            'burkinabe' => 'Burkinabe',
            'burkinabé' => 'Burkinabe',
            'cap vert' => 'Cap-verdienne',
            'cap-vert' => 'Cap-verdienne',
            'cabo verde' => 'Cap-verdienne',
            'cap verdienne' => 'Cap-verdienne',
            'cap-verdienne' => 'Cap-verdienne',
            'cote d ivoire' => 'Ivoirienne',
            "cote d'ivoire" => 'Ivoirienne',
            'côte d ivoire' => 'Ivoirienne',
            "côte d'ivoire" => 'Ivoirienne',
            'ivoirienne' => 'Ivoirienne',
            'ivoirien' => 'Ivoirienne',
            'togo' => 'Togolaise',
            'togolaise' => 'Togolaise',
            'togolais' => 'Togolaise',
            'mali' => 'Malienne',
            'malienne' => 'Malienne',
            'malien' => 'Malienne',
            'guinee' => 'Guinéenne',
            'guinée' => 'Guinéenne',
            'guineenne' => 'Guinéenne',
            'guinéenne' => 'Guinéenne',
            'benin' => 'Béninoise',
            'bénin' => 'Béninoise',
            'beninoise' => 'Béninoise',
            'béninoise' => 'Béninoise',
            'france' => 'Française',
            'francaise' => 'Française',
            'française' => 'Française',
            'francais' => 'Française',
            'français' => 'Française',
        ];

        return $aliases[$cle] ?? mb_convert_case($valeur, MB_CASE_TITLE, 'UTF-8');
    }

    private function drapeauNationalite(string $libelle): ?string
    {
        return match ($libelle) {
            'Sénégalaise' => '🇸🇳',
            'Burkinabe' => '🇧🇫',
            'Cap-verdienne' => '🇨🇻',
            'Ivoirienne' => '🇨🇮',
            'Togolaise' => '🇹🇬',
            'Malienne' => '🇲🇱',
            'Guinéenne' => '🇬🇳',
            'Béninoise' => '🇧🇯',
            'Française' => '🇫🇷',
            default => null,
        };
    }

    /**
     * Dernier brut mensuel connu de chaque actif, rapporté sur 12 mois.
     *
     * @param  Builder<Profil>  $actifs
     * @return array{total: ?float, couverts: int, effectif: int}
     */
    private function masseSalariale(Builder $actifs): array
    {
        $ids = (clone $actifs)->pluck('id');
        $derniers = ProfilRemuneration::query()
            ->whereIn('profil_id', $ids)
            ->whereDate('date_effet', '<=', now()->toDateString())
            ->orderBy('date_effet')
            ->orderBy('id')
            ->get(['profil_id', 'nouveau_brut'])
            ->keyBy('profil_id');

        $total = $derniers->sum(fn (ProfilRemuneration $remuneration) => (float) $remuneration->nouveau_brut) * 12;

        return [
            'total' => $derniers->isEmpty() ? null : round($total, 2),
            'couverts' => $derniers->count(),
            'effectif' => $ids->count(),
        ];
    }

    /**
     * @param  Builder<Profil>  $actifs
     * @return list<array{libelle: string, valeur: int}>
     */
    private function genres(Builder $actifs): array
    {
        $comptes = ['Femmes' => 0, 'Hommes' => 0, 'Non renseigné' => 0];
        foreach ((clone $actifs)->pluck('genre') as $genre) {
            $valeur = mb_strtolower(trim((string) $genre));
            $comptes[match (true) {
                in_array($valeur, ['femme', 'f', 'feminin', 'féminin'], true) => 'Femmes',
                in_array($valeur, ['homme', 'h', 'm', 'masculin'], true) => 'Hommes',
                default => 'Non renseigné',
            }]++;
        }

        return collect($comptes)
            ->filter()
            ->map(function (int $valeur, string $libelle) {
                $sexe = match ($libelle) {
                    'Femmes' => 'f',
                    'Hommes' => 'h',
                    default => 'nr',
                };

                return [
                    'libelle' => $libelle,
                    'valeur' => $valeur,
                    'href' => '/profils?'.http_build_query([
                        'statut' => 'actif',
                        'sexe' => $sexe,
                    ]),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Profil>  $base
     * @return list<array<string, mixed>>
     */
    private function activite(Builder $base): array
    {
        $arrivees = (clone $base)
            ->whereNotNull('date_entree')
            ->orderByDesc('date_entree')
            ->limit(5)
            ->get(['id', 'prenom', 'nom', 'fonction', 'type_contrat', 'date_entree']);

        $departs = (clone $base);
        self::appliquerAlerte($departs, 'departs');
        $departs = $departs
            ->orderByRaw('COALESCE(date_sortie, date_fin_contrat) asc')
            ->limit(5)
            ->get(['id', 'prenom', 'nom', 'fonction', 'motif_depart', 'type_contrat', 'date_sortie', 'date_fin_contrat']);

        $changements = ProfilMouvement::query()
            ->with(['profil:id,prenom,nom'])
            ->where('type', ProfilMouvement::TYPE_CHANGEMENT_POSTE)
            ->whereIn('profil_id', (clone $base)->select('id'))
            ->where(function (Builder $q) {
                $q->whereNull('motif')->orWhere('motif', '!=', 'Mise à jour du profil');
            })
            ->whereRaw("NOT (coalesce(fonction_avant, '') = coalesce(fonction_apres, '') AND coalesce(departement_avant, '') = coalesce(departement_apres, '') AND coalesce(site_avant, '') = coalesce(site_apres, ''))")
            ->orderByDesc('date_effet')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            [
                'cle' => 'arrivees',
                'titre' => 'Dernières arrivées et enrôlements',
                'voirTout' => '/profils/mouvements?type=arrivee',
                'vide' => [
                    'texte' => 'Aucune arrivée enregistrée sur ce périmètre.',
                    'action' => 'Nouvel enrôlement',
                    'href' => '/profils/create',
                ],
                'lignes' => $arrivees->map(fn (Profil $profil) => [
                    'id' => $profil->id,
                    'initiales' => $this->initiales($profil->prenom, $profil->nom),
                    'nom' => trim($profil->prenom.' '.$profil->nom),
                    'detail' => $this->detail($profil->fonction, $profil->type_contrat),
                    'date' => $this->dateCourte($profil->date_entree),
                    'href' => '/profils/'.$profil->id,
                ])->all(),
            ],
            [
                'cle' => 'departs',
                'titre' => 'Départs prévus',
                'voirTout' => '/profils?alerte=departs',
                'vide' => [
                    'texte' => 'Aucun départ prévu.',
                    'action' => 'Enregistrer un départ',
                    'href' => '/profils/mouvements/depart',
                ],
                'lignes' => $departs->map(function (Profil $profil) {
                    $date = $profil->date_sortie ?? $profil->date_fin_contrat;

                    return [
                        'id' => $profil->id,
                        'initiales' => $this->initiales($profil->prenom, $profil->nom),
                        'nom' => trim($profil->prenom.' '.$profil->nom),
                        'detail' => trim((string) $profil->motif_depart) !== '' ? $profil->motif_depart : ($profil->date_sortie ? 'Départ prévu' : 'Fin de CDD'),
                    'date' => $this->dateCourte($date),
                    'href' => '/profils/'.$profil->id,
                ];
            })->values()->all(),
            ],
            [
                'cle' => 'changements',
                'titre' => 'Derniers changements de poste',
                'voirTout' => '/profils/mouvements?type=changement_poste',
                'vide' => [
                    'texte' => 'Aucun changement de poste enregistré.',
                    'action' => 'Enregistrer un changement',
                    'href' => '/profils/mouvements/changement-poste',
                ],
                'lignes' => $changements->map(function (ProfilMouvement $mouvement) {
                    $profil = $mouvement->profil;
                    if (! $profil) {
                        return null;
                    }
                    $avant = trim((string) $mouvement->fonction_avant);
                    $apres = trim((string) $mouvement->fonction_apres);
                    if ($avant !== '' && $apres !== '' && mb_strtolower($avant) !== mb_strtolower($apres)) {
                        $detail = $avant.' → '.$apres;
                    } elseif ($apres !== '') {
                        $detail = $apres;
                    } else {
                        $detail = trim((string) $mouvement->motif) !== '' ? $mouvement->motif : 'Changement de poste';
                    }

                    return [
                        'id' => $mouvement->id,
                        'initiales' => $this->initiales($profil->prenom, $profil->nom),
                        'nom' => trim($profil->prenom.' '.$profil->nom),
                        'detail' => $detail,
                        'date' => $this->dateCourte($mouvement->date_effet),
                        'href' => '/profils/'.$profil->id,
                    ];
                })->filter()->values()->all(),
            ],
        ];
    }

    /**
     * @return array{visible: bool, href: string, items: list<array<string, mixed>>}
     */
    private function habilitations(User $user): array
    {
        $visible = $user->isResponsableRh()
            || $user->isAdmin()
            || $user->isRh()
            || $user->isMetier()
            || $user->isControle()
            || $user->isExecuteurIt();

        if (! $visible) {
            return ['visible' => false, 'href' => '/habilitations', 'items' => []];
        }

        $query = Habilitation::query()->with(['requester:id,prenom,nom', 'beneficiary:id,prenom,nom']);
        $autorisees = $user->allowedFilialeIds();
        if (is_array($autorisees)) {
            $user->applyHabilitationFilialeScope($query);
        }

        if (! $user->isAdmin() && ! $user->isRh() && ! $user->isExecuteurIt() && ! $user->isControle()) {
            $profil = $user->profil;
            if (! $profil) {
                $query->whereRaw('0 = 1');
            } else {
                $ids = $profil->subordonnes()->pluck('id')->all();
                $ids[] = $profil->id;
                $query->where(function (Builder $q) use ($ids, $user) {
                    $q->whereIn('requester_profile_id', $ids)
                        ->orWhereIn('beneficiary_profile_id', $ids)
                        ->orWhere('validator_n1_id', $user->id)
                        ->orWhere('validator_n2_id', $user->id);
                });
            }
        }

        $statuts = [
            'draft' => 'Brouillon',
            'pending_n1' => 'En attente N+1',
            'pending_n2' => 'En attente N+2',
            'pending_control' => 'En attente Contrôle',
            'approved' => 'Approuvée',
            'in_progress' => 'En cours',
            'completed' => 'Terminée',
            'rejected' => 'Rejetée',
        ];

        $items = $query->latest()->limit(4)->get()->map(function (Habilitation $habilitation) use ($statuts) {
            return [
                'id' => $habilitation->id,
                'beneficiaire' => $this->nomProfil($habilitation->beneficiary),
                'demandeur' => $this->nomProfil($habilitation->requester),
                'statut' => $statuts[$habilitation->status] ?? $habilitation->status,
                'date' => $habilitation->created_at?->locale('fr')->isoFormat('D MMM YYYY'),
                'href' => '/habilitations/'.$habilitation->id,
            ];
        })->all();

        return [
            'visible' => true,
            'href' => '/habilitations',
            'items' => $items,
        ];
    }

    private function nomProfil(?Profil $profil): string
    {
        if (! $profil) {
            return 'Non renseigné';
        }

        $nom = trim($profil->prenom.' '.$profil->nom);

        return $nom !== '' ? $nom : 'Non renseigné';
    }

    private function prenom(User $user): string
    {
        $prenom = trim((string) ($user->profil?->prenom ?? ''));
        if ($prenom !== '') {
            return $prenom;
        }

        return trim((string) strtok((string) $user->name, ' '));
    }

    private function initiales(?string $prenom, ?string $nom): string
    {
        $initiales = mb_strtoupper(mb_substr(trim((string) $prenom), 0, 1).mb_substr(trim((string) $nom), 0, 1));

        return $initiales !== '' ? $initiales : '—';
    }

    private function detail(?string $fonction, ?string $contrat): string
    {
        $morceaux = array_values(array_filter([trim((string) $fonction), trim((string) $contrat)]));

        return $morceaux === [] ? 'Détail non renseigné' : implode(' · ', $morceaux);
    }

    private function dateCourte(?Carbon $date): string
    {
        if (! $date) {
            return 'Non renseignée';
        }

        return $date->locale('fr')->isoFormat('D MMM YYYY');
    }

    private function nombre(float $valeur, int $decimales = 0): string
    {
        return number_format($valeur, $decimales, ',', ' ');
    }
}
