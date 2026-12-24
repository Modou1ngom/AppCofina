<?php

namespace App\Models;

use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Departement extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'direction',
        'direction_id',
        'description',
        'actif',
        'responsable_departement_id'
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (Departement $departement): void {
            ProfilOrganisationSync::rattacherSelonNom('departements', 'departement', 'departement_id', $departement->nom);
        });
    }

    /**
     * Profils du département : clé étrangère, puis libellé historique.
     */
    public function profils()
    {
        return Profil::query()->where(function ($query) {
            $query->where('departement_id', $this->id)
                ->orWhere(function ($sansCle) {
                    $sansCle->whereNull('departement_id')
                        ->where('departement', $this->nom);
                });
        });
    }

    /**
     * Relation avec le responsable du département
     */
    public function responsable()
    {
        return $this->belongsTo(Profil::class, 'responsable_departement_id');
    }

    public function directionRattachee()
    {
        return $this->belongsTo(Direction::class, 'direction_id');
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }
}
