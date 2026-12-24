<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilDocument extends Model
{
    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_VALIDE = 'valide';

    public const STATUT_REFUSE = 'refuse';

    public const SOURCE_STAFF = 'staff';

    public const SOURCE_RH = 'rh';

    public const TYPES = [
        'cni' => 'CNI / pièce d’identité',
        'passeport' => 'Passeport',
        'attestation_domicile' => 'Attestation de domicile',
        'rib' => 'RIB / identité bancaire',
        'diplome' => 'Diplôme',
        'certificat_medical' => 'Certificat médical',
        'acte_naissance' => 'Acte de naissance',
        'autre' => 'Autre document',
    ];

    protected $fillable = [
        'profil_id',
        'libelle',
        'type',
        'nom',
        'chemin',
        'statut',
        'source',
        'soumis_par',
        'valide_par',
        'valide_le',
        'motif_refus',
    ];

    protected $hidden = [
        'chemin',
    ];

    protected function casts(): array
    {
        return [
            'valide_le' => 'datetime',
        ];
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(Profil::class);
    }

    public function soumetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'soumis_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ($this->libelle ?: 'Document');
    }

    public function statutLabel(): string
    {
        return match ($this->statut) {
            self::STATUT_EN_ATTENTE => 'En attente RH',
            self::STATUT_VALIDE => 'Validé',
            self::STATUT_REFUSE => 'Refusé',
            default => $this->statut ?? '—',
        };
    }

    public function estEnAttente(): bool
    {
        return $this->statut === self::STATUT_EN_ATTENTE;
    }
}
