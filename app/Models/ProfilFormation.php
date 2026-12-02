<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilFormation extends Model
{
    public const TYPE_FORMATION = 'formation';

    public const TYPE_CERTIFICAT = 'certificat';

    protected $fillable = [
        'profil_id',
        'type',
        'intitule',
        'organisme',
        'annee',
        'piece_nom',
        'piece_chemin',
    ];

    protected $hidden = [
        'piece_chemin',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
        ];
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class);
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_CERTIFICAT ? 'Certificat' : 'Formation';
    }
}
