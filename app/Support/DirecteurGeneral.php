<?php

namespace App\Support;

use App\Models\Profil;

class DirecteurGeneral
{
    public static function profil(): ?Profil
    {
        return Profil::query()
            ->where('statut', 'actif')
            ->where(function ($query) {
                $query->whereNull('date_sortie')->orWhereDate('date_sortie', '>', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereRaw("lower(trim(coalesce(fonction, ''))) = ?", ['directeur général'])
                    ->orWhereRaw("lower(trim(coalesce(fonction, ''))) = ?", ['directeur général filiale']);
            })
            ->orderBy('id')
            ->first(['id', 'prenom', 'nom', 'fonction']);
    }
}
