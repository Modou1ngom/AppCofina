<?php

namespace App\Models;

use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'departement_id',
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
        static::saved(function (Service $service): void {
            ProfilOrganisationSync::rattacherSelonNom('services', 'site', 'service_id', $service->nom);
        });
    }

    public function profils()
    {
        return Profil::query()->where(function ($query) {
            $query->where('service_id', $this->id)
                ->orWhere(function ($sansCle) {
                    $sansCle->whereNull('service_id')
                        ->where('site', $this->nom);
                });
        });
    }

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'responsable_id');
    }
};
