<?php

namespace App\Services;

use App\Models\Profil;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PersonalDataService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Export structuré des données personnelles liées au compte (droit d'accès).
     *
     * @return array<string, mixed>
     */
    public function exportFor(User $user): array
    {
        $user->profilCollaborateurAssocie();
        $profil = $user->profil;

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String(),
                'has_pin' => filled($user->pin_hash),
                'two_factor_enabled' => filled($user->two_factor_confirmed_at),
                'roles' => $user->roles()->pluck('slug')->values()->all(),
            ],
            'profil' => $profil ? $this->profilPayload($profil) : null,
        ];

        $this->audit->log('privacy.export', $user, null, null, 'Export des données personnelles');

        return $payload;
    }

    /**
     * Anonymise le compte et le profil RH associé (droit à l'effacement).
     */
    public function anonymize(User $user, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $actor) {
            $user->profilCollaborateurAssocie();
            $profil = $user->profil;
            $marker = 'anonyme-'.$user->id.'-'.now()->format('YmdHis');

            if ($profil) {
                $profil->fill([
                    'prenom' => 'Anonyme',
                    'nom' => 'Anonyme',
                    'email' => $marker.'@anonyme.invalid',
                    'email_personnel' => null,
                    'telephone' => null,
                    'telephone_professionnel' => null,
                    'adresse' => null,
                    'lieu_naissance' => null,
                    'numero_cni' => null,
                    'numero_compte' => null,
                    'numero_carte_assurance' => null,
                    'ayants_droit' => null,
                    'beneficiaires_assurance' => null,
                    'piece_identite_chemin' => null,
                    'piece_identite_nom' => null,
                    'photo_identite_chemin' => null,
                    'photo_identite_nom' => null,
                    'cv_chemin' => null,
                    'cv_nom' => null,
                    'document_contrat_chemin' => null,
                    'document_contrat_nom' => null,
                    'signature' => null,
                ])->save();
            }

            $user->forceFill([
                'name' => 'Utilisateur anonymisé',
                'email' => $marker.'@anonyme.invalid',
                'password' => bin2hex(random_bytes(32)),
                'pin_hash' => null,
                'pin_updated_at' => null,
                'is_active' => false,
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->audit->log(
                'privacy.anonymize',
                $user,
                null,
                null,
                'Anonymisation des données personnelles',
                $actor?->id,
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function profilPayload(Profil $profil): array
    {
        return [
            'id' => $profil->id,
            'matricule' => $profil->matricule,
            'prenom' => $profil->prenom,
            'nom' => $profil->nom,
            'email' => $profil->email,
            'email_personnel' => $profil->email_personnel,
            'telephone' => $profil->telephone,
            'telephone_professionnel' => $profil->telephone_professionnel,
            'adresse' => $profil->adresse,
            'date_naissance' => $profil->date_naissance?->toDateString(),
            'lieu_naissance' => $profil->lieu_naissance,
            'nationalite' => $profil->nationalite,
            'genre' => $profil->genre,
            'situation_matrimoniale' => $profil->situation_matrimoniale,
            'nombre_enfants' => $profil->nombre_enfants,
            'fonction' => $profil->fonction,
            'departement' => $profil->departement,
            'site' => $profil->site,
            'type_contrat' => $profil->type_contrat,
            'date_entree' => $profil->date_entree?->toDateString(),
            'date_sortie' => $profil->date_sortie?->toDateString(),
            'statut' => $profil->statut,
        ];
    }
}
