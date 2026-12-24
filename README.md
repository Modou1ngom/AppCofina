# AppCofina (CofiRH)

Application RH Cofina : Laravel 12, Inertia.js et Vue 3.

Ce document décrit l’installation d’un nouvel environnement et l’exploitation courante. Le détail sécurité est dans [`docs/SECURITE.md`](docs/SECURITE.md). L’API applications est dans [`API-APPLICATIONS.md`](API-APPLICATIONS.md).

## Prérequis

- PHP 8.3 ou supérieur, avec les extensions : `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `zip`
- Composer 2
- Node.js 20+ et npm
- SQLite (développement) ou MySQL / MariaDB
- Pour les PDF d’habilitations et de missions : l’extension PHP suffisante pour Dompdf (déjà fournie via Composer)
- Optionnel : proxy Oracle Python (`scripts/oracle-proxy-python`) si le lookup SIG / REPORT_GROUPE est activé

`composer.json` déclare `ext-oci8` en contrainte de plateforme pour permettre `composer install` sans Oracle. En production, n’installez oci8 que si PHP interroge Oracle directement.

## Installation

```bash
git clone <url-du-depot> AppCofina
cd AppCofina

composer install
cp .env.example .env
php artisan key:generate

# SQLite local
touch database/database.sqlite

php artisan migrate
php artisan db:seed
php artisan db:seed --class=SuperAdminUserSeeder

npm install
npm run build
```

Équivalent Composer déjà prévu :

```bash
composer setup
php artisan db:seed
php artisan db:seed --class=SuperAdminUserSeeder
```

`composer setup` installe les dépendances PHP et JS, copie `.env.example` si besoin, génère la clé, exécute les migrations et compile le front. Il ne lance pas les seeders.

### Variables d’environnement minimales

Copiez `.env.example` puis renseignez au minimum :

| Variable | Rôle |
|---|---|
| `APP_NAME`, `APP_URL`, `APP_KEY` | Identité de l’application |
| `APP_LOCALE=fr` | Interface et messages en français |
| `DB_*` | Connexion base |
| `SUPERADMIN_NAME`, `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` | Compte super admin créé par `SuperAdminUserSeeder` |
| `MAIL_*` | Envoi réel des notifications (`MAIL_MAILER=smtp`) |
| `QUEUE_CONNECTION` | `database` en exploitation, `sync` possible en local |
| `SECURITY_*` | HTTPS, jeton API, sauvegardes, rétention d’audit |

Ne commitez jamais `.env`. En production : `APP_DEBUG=false`, `APP_URL` en HTTPS, `SECURITY_FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`.

### Compte super administrateur

`SuperAdminUserSeeder` lit `config/cofina.php` (variables `SUPERADMIN_*`). Définissez un mot de passe fort dans `.env` avant le seed. `DatabaseSeeder` crée aussi des comptes de démonstration (`*@example.com`) : ne les utilisez pas en production.

## Lancer l’application en local

Deux processus :

```bash
php artisan serve
npm run dev
```

Ou, avec file d’attente, logs et Vite :

```bash
composer dev
```

L’application est alors disponible sur [http://localhost:8000](http://localhost:8000).

Les uploads photo / pièces utilisent l’extension PHP **GD**. Sans GD, ces envois et les tests associés échouent.

## Exploitation

### File d’attente et e-mails

Les notifications (habilitations, missions, etc.) passent par la queue lorsque `QUEUE_CONNECTION=database`.

```bash
php artisan queue:work --tries=1
```

Sans worker, les e-mails restent en attente. En développement, `QUEUE_CONNECTION=sync` envoie immédiatement.

Pour un envoi réel : `MAIL_MAILER=smtp` et les identifiants SMTP. `MAIL_MAILER=log` écrit seulement dans `storage/logs`.

Test SMTP :

```bash
php artisan mail:test
```

### Planificateur

Le cron suivant doit tourner sur le serveur :

```cron
* * * * * cd /chemin/vers/AppCofina && php artisan schedule:run >> /dev/null 2>&1
```

Tâches planifiées (`routes/console.php`) :

- `missions:send-reminders` — deux fois par jour (8 h et 20 h)
- `security:backup-daily` — 02:15
- `security:prune-audit-logs` — 03:00
- `security:encrypt-pii` — dimanche 03:30

### Migrations de données

`php artisan migrate` ajoute les clés d’organisation sur les fiches (`direction_id`, `departement_id`, `service_id`, `agence_id`) lorsque le libellé correspond au référentiel, aligne `users.manager_id` sur `profiles.n_plus_1_id`, recalcule `n_plus_2_id`, et pose les index des filtres fréquents. Les colonnes texte historiques restent en place.

### Sauvegardes et données personnelles

```bash
php artisan security:backup-daily
php artisan security:encrypt-pii
php artisan security:prune-audit-logs
```

Rétention des sauvegardes : `SECURITY_BACKUP_KEEP_DAYS` (défaut 14). Rétention d’audit : `SECURITY_AUDIT_RETENTION_DAYS`.

### Proxy Oracle (optionnel)

Si `SIG_ORACLE_HTTP_ENABLED=true`, démarrez le proxy Python :

```bash
./scripts/oracle-proxy-python/run.sh
```

Renseignez `SIG_ORACLE_HTTP_BASE_URL`, le jeton, et les variables `ORACLE_REPORT_GROUPE_*` décrites dans `.env.example`.

Test de connexion :

```bash
php artisan sig:test-oracle-report-groupe
```

### Permissions disque

Le processus PHP doit pouvoir écrire dans :

- `storage/`
- `bootstrap/cache/`

```bash
php artisan storage:link
```

## Tests

Les tests utilisent SQLite en mémoire (`phpunit.xml`) et n’écrasent pas la base locale.

```bash
composer test
```

ou :

```bash
php artisan test
```

## Mise à jour d’un environnement existant

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

N’exécutez pas `migrate:fresh` ni `db:seed` sur une base de production déjà alimentée.

## Documentation complémentaire

- [`docs/SECURITE.md`](docs/SECURITE.md) — authentification, PIN, audit, sauvegardes, PII
- [`docs/MANUEL_GESTION_MISSIONS.md`](docs/MANUEL_GESTION_MISSIONS.md) — parcours missions
- [`API-APPLICATIONS.md`](API-APPLICATIONS.md) — API applications (jeton `SECURITY_API_TOKEN`)
