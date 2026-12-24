<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(
        string $action,
        ?Model $auditable = null,
        ?array $old = null,
        ?array $new = null,
        ?string $description = null,
        ?int $userId = null,
    ): ?AuditLog {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return null;
            }

            return AuditLog::query()->create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'auditable_type' => $auditable ? $auditable::class : null,
                'auditable_id' => $auditable?->getKey(),
                'old_values' => $this->sanitize($old),
                'new_values' => $this->sanitize($new),
                'ip_address' => Request::ip(),
                'user_agent' => substr((string) Request::userAgent(), 0, 1000),
                'url' => substr((string) Request::fullUrl(), 0, 500),
                'method' => Request::method(),
                'description' => $description,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>|null
     */
    private function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $sensitive = [
            'password',
            'password_confirmation',
            'current_password',
            'pin',
            'pin_confirmation',
            'pin_hash',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'remember_token',
            'token',
            'api_token',
            'numero_cni',
            'numero_compte',
            'telephone',
            'telephone_professionnel',
            'email_personnel',
            'adresse',
        ];

        foreach ($sensitive as $key) {
            if (array_key_exists($key, $payload)) {
                $payload[$key] = '[redacted]';
            }
        }

        return $payload;
    }
}
