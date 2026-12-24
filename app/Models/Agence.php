<?php

namespace App\Models;

use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agence extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'code_agent',
        'description',
        'latitude',
        'longitude',
        'actif',
        'chef_agence_id',
        'filiale_id',
        'departement_id',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::saved(function (Agence $agence): void {
            ProfilOrganisationSync::rattacherSelonNom('agences', 'site', 'agence_id', $agence->nom);
        });
    }

    /**
     * Profils de l'agence : clé étrangère, puis libellé historique.
     */
    public function profils()
    {
        return Profil::query()->where(function ($query) {
            $query->where('agence_id', $this->id)
                ->orWhere(function ($sansCle) {
                    $sansCle->whereNull('agence_id')
                        ->where('site', $this->nom);
                });
        });
    }

    /**
     * Relation avec le chef d'agence
     */
    public function chefAgence()
    {
        return $this->belongsTo(Profil::class, 'chef_agence_id');
    }

    /**
     * Relation avec la filiale
     */
    public function filiale()
    {
        return $this->belongsTo(Filiale::class, 'filiale_id');
    }

    public function departement()
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    /**
     * Relation avec les utilisateurs (many-to-many).
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'agence_user', 'agence_id', 'user_id')
            ->withPivot('is_default')
            ->withTimestamps();
    }
}
