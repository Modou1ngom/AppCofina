<?php

namespace App\Services;

use App\Models\AvanceSalaireBareme;
use Illuminate\Support\Facades\Schema;

class AvanceSalaireBaremeService
{
    /**
     * @return array<string, array{label: string, compte_charge: string, duree_max_mois: int, plafonds: array<string, int>}>
     */
    public function map(): array
    {
        if (Schema::hasTable('avance_salaire_baremes')) {
            $rows = AvanceSalaireBareme::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($rows->isNotEmpty()) {
                $mapped = [];
                foreach ($rows as $row) {
                    $mapped[$row->key] = [
                        'label' => $row->label,
                        'compte_charge' => $row->compte_charge ?? '',
                        'code_operation' => $row->code_operation ?? '',
                        'duree_max_mois' => (int) $row->duree_max_mois,
                        'plafonds' => [
                            'non_cadre' => (int) $row->plafond_non_cadre,
                            'cadre' => (int) $row->plafond_cadre,
                            'emc' => (int) $row->plafond_emc,
                        ],
                    ];
                }

                return $mapped;
            }
        }

        /** @var array<string, array{label: string, compte_charge: string, duree_max_mois: int, plafonds: array<string, int>}> $fallback */
        $fallback = config('avance_salaire.types', []);

        return $fallback;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->map());
    }
}
