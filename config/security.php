<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API Token
    |--------------------------------------------------------------------------
    |
    | Jeton Bearer attendu sur /api/* (Authorization: Bearer …). Obligatoire
    | hors environnement local si SECURITY_API_TOKEN est défini.
    |
    */

    'api_token' => env('SECURITY_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS
    |--------------------------------------------------------------------------
    */

    'force_https' => env('SECURITY_FORCE_HTTPS', false),

    /*
    |--------------------------------------------------------------------------
    | Sauvegardes
    |--------------------------------------------------------------------------
    */

    'backup' => [
        'enabled' => env('SECURITY_BACKUP_ENABLED', true),
        'path' => env('SECURITY_BACKUP_PATH', storage_path('app/backups')),
        'keep_days' => (int) env('SECURITY_BACKUP_KEEP_DAYS', 14),
        'include_storage' => env('SECURITY_BACKUP_INCLUDE_STORAGE', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Champs personnels chiffrés (Profil)
    |--------------------------------------------------------------------------
    */

    'pii_fields' => [
        'numero_cni',
        'numero_compte',
        'telephone',
        'telephone_professionnel',
        'email_personnel',
        'adresse',
        'lieu_naissance',
        'numero_carte_assurance',
    ],

    /*
    |--------------------------------------------------------------------------
    | Conservation du journal d'audit (jours, 0 = illimité)
    |--------------------------------------------------------------------------
    */

    'audit_retention_days' => (int) env('SECURITY_AUDIT_RETENTION_DAYS', 365),

];
