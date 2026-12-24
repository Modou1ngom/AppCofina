# Sécurité AppCofina

## Authentification
- Fortify + limitation de débit (5/min login et 2FA)
- Inscription publique désactivée (provisionnement RH/admin)
- Le challenge 2FA n’est plus contourné lors d’un changement de mot de passe obligatoire
- Mots de passe hachés (`casts: hashed`) avec politique renforcée (10+ car., maj/min, chiffre, symbole)

## Codes PIN
- Colonne `users.pin_hash` (bcrypt via `Hash::make`)
- UI : Paramètres → Code PIN (`/settings/pin`)
- Vérification : `$user->verifyPin($pin)`

## Sessions & déconnexion à distance
- Driver `database`, chiffrement de session recommandé (`SESSION_ENCRYPT=true`)
- UI : Paramètres → Sessions
- Déconnexion d’un appareil ou de tous les autres
- Changement de mot de passe → `Auth::logoutOtherDevices()`

## Autorisations
- Middleware `role:` + rôles actifs uniquement (`actif = true`)
- Super admin : accès global ; admin de filiale : périmètre filiale

## API
- Middleware `AuthenticateApiToken` + throttle
- En-tête : `Authorization: Bearer <SECURITY_API_TOKEN>` (ou `X-Api-Token`)
- HTTPS forcé en production / si `SECURITY_FORCE_HTTPS=true`
- Validation via FormRequest pour create/update applications

## Audit
- Table `audit_logs` (append-only)
- Consultation : `/security/audit-logs` (admin / audit)
- Purge planifiée : `security:prune-audit-logs`

## Sauvegardes
- Commande : `php artisan security:backup-daily`
- Planification : tous les jours à 02:15 (`schedule:run` requis en cron)
- Rétention : `SECURITY_BACKUP_KEEP_DAYS` (défaut 14)

## Données personnelles
- Champs PII du profil chiffrés à l’écriture (`OptionallyEncrypted`)
- Colonnes élargies en TEXT pour stocker le chiffré
- `php artisan security:encrypt-pii` pour chiffrer l’historique encore en clair
- Export JSON : `/settings/privacy/export`
- Anonymisation : `/settings/privacy`
- Le profil partagé dans Inertia ne contient plus les champs sensibles

## Variables d’environnement clés
```
SECURITY_FORCE_HTTPS=true
SECURITY_API_TOKEN=…
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SECURITY_BACKUP_ENABLED=true
SECURITY_AUDIT_RETENTION_DAYS=365
```

Cron recommandé :
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```
