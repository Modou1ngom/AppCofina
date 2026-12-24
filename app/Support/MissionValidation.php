<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class MissionValidation
{
    public const NB_MAX_PIECES_JOINTES_RAPPORT = 10;

    public const TAILLE_MAX_PIECE_JOINTE_RAPPORT_KO = 10240;

    /**
     * @return array<string, mixed>
     */
    public static function reglesMission(bool $soumission = true): array
    {
        $regles = [
            'participant_profil_ids' => ['required', 'array', 'min:1'],
            'participant_profil_ids.*' => ['exists:profiles,id'],
            'objet' => ['required', 'string', 'max:255'],
            'sites_mission' => ['required', 'array', 'min:1'],
            'sites_mission.*' => ['string', Rule::in(MissionSites::allLabels())],
            'description' => ['required', 'string'],
            'descriptions_sites' => ['required', 'array'],
            'priorite' => ['required', 'in:normale,urgente,critique'],
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after_or_equal:date_debut'],
        ];

        if ($soumission) {
            $regles['date_debut'][] = 'after_or_equal:today';
        }

        return $regles;
    }

    /**
     * @return array<int, string>
     */
    public static function reglesSignatureMission(): array
    {
        return ['nullable', 'string', 'max:500000', 'regex:/^data:image\/(png|jpe?g|webp);base64,/'];
    }

    /**
     * @return array<int, string>
     */
    public static function signatureObligatoire(): array
    {
        return ['required', 'string', 'max:500000', 'regex:/^data:image\/(png|jpe?g|webp);base64,/'];
    }

    /**
     * @return array<int, string>
     */
    public static function extensionsPiecesJointesRapport(): array
    {
        return [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf',
            'jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp',
            'mp4', 'mov', 'avi', 'mkv', 'webm',
            'zip',
        ];
    }
}
