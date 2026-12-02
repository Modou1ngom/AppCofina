<?php

namespace App\Models;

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

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'responsable_id');
    }
};
