<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilParcours extends Model
{
    protected $table = 'profil_parcours';

    protected $fillable = [
        'profil_id',
        'rang',
        'poste',
        'departement',
        'date_debut',
        'date_fin',
    ];

    protected function casts(): array
    {
        return [
            'rang' => 'integer',
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'profil_id');
    }
}
