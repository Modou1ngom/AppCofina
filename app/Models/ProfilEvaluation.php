<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilEvaluation extends Model
{
    protected $fillable = [
        'profil_id',
        'annee',
        'statut_evaluation',
        'note_finale',
        'positionnement',
        'position_9box_precedente',
        'position_9box_actuelle',
        'parcours_annee',
        'mdv_precedent',
        'mdv_actuel',
        'risque_depart',
        'prochain_poste',
        'readiness',
        'forces',
        'gaps',
        'adn_cofina',
        'competences_techniques',
        'engagement',
        'commentaire',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
        ];
    }

    public static function risqueLabels(): array
    {
        return [
            'faible' => 'Faible',
            'moyen' => 'Moyen',
            'eleve' => 'Élevé',
        ];
    }

    public static function noteNumerique(?string $note): ?float
    {
        if ($note === null || trim($note) === '') {
            return null;
        }

        $valeur = str_replace([' ', ','], ['', '.'], trim($note));

        return is_numeric($valeur) ? (float) $valeur : null;
    }

    public function risqueLabel(): ?string
    {
        if ($this->risque_depart === null || $this->risque_depart === '') {
            return null;
        }

        return self::risqueLabels()[$this->risque_depart] ?? $this->risque_depart;
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'profil_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
