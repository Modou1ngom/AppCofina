<?php

namespace App\Console\Commands;

use App\Models\Profil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SecurityEncryptPersonalData extends Command
{
    protected $signature = 'security:encrypt-pii {--dry-run : Afficher le nombre de fiches sans écrire}';

    protected $description = 'Chiffre les données personnelles encore stockées en clair sur les profils';

    public function handle(): int
    {
        $fields = config('security.pii_fields', []);
        $updated = 0;
        $skipped = 0;

        Profil::query()->orderBy('id')->chunkById(100, function ($profils) use ($fields, &$updated, &$skipped) {
            foreach ($profils as $profil) {
                $dirty = false;

                foreach ($fields as $field) {
                    $raw = $profil->getRawOriginal($field);
                    if ($raw === null || $raw === '') {
                        continue;
                    }

                    if ($this->alreadyEncrypted((string) $raw)) {
                        continue;
                    }

                    $profil->setAttribute($field, (string) $raw);
                    $dirty = true;
                }

                if (! $dirty) {
                    $skipped++;

                    continue;
                }

                if (! $this->option('dry-run')) {
                    $profil->save();
                }

                $updated++;
            }
        });

        $mode = $this->option('dry-run') ? 'à chiffrer' : 'chiffrées';
        $this->info("Fiches {$mode} : {$updated}. Déjà protégées : {$skipped}.");

        return self::SUCCESS;
    }

    private function alreadyEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
