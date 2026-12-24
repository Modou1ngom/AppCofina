<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filiale extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'description',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function profils(): HasMany
    {
        return $this->hasMany(Profil::class, 'filiale_id');
    }

    public function agences(): HasMany
    {
        return $this->hasMany(Agence::class, 'filiale_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_filiale', 'filiale_id', 'user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'filiale_id');
    }

    public function estRattachee(): bool
    {
        return $this->profils()->exists()
            || $this->agences()->exists()
            || $this->users()->exists()
            || $this->applications()->exists();
    }
}
