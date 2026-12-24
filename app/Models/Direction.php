<?php

namespace App\Models;

use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'description',
        'actif',
        'responsable_id',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (Direction $direction): void {
            ProfilOrganisationSync::rattacherSelonNom('directions', 'direction', 'direction_id', $direction->nom);
        });
    }

    public function departements(): HasMany
    {
        return $this->hasMany(Departement::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'responsable_id');
    }
};
