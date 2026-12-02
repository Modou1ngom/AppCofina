<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilDocument extends Model
{
    protected $fillable = [
        'profil_id',
        'libelle',
        'nom',
        'chemin',
    ];

    protected $hidden = [
        'chemin',
    ];

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class);
    }
}
