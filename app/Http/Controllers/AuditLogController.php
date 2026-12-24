<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless(
            $user->isAdmin() || $user->isAudit() || $user->isSuperAdmin(),
            403,
            'Accès au journal d\'audit non autorisé.'
        );

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when(
                ! $user->isSuperAdmin() && ! $user->isAudit(),
                function ($query) use ($user) {
                    $allowed = $user->allowedFilialeIds();
                    if ($allowed === null) {
                        return;
                    }
                    if ($allowed === []) {
                        $query->whereRaw('0 = 1');

                        return;
                    }
                    $query->whereHas('user', function ($userQuery) use ($allowed) {
                        $userQuery->whereHas('filiales', fn ($filialeQuery) => $filialeQuery->whereIn('filiales.id', $allowed))
                            ->orWhereHas('profil', fn ($profilQuery) => $profilQuery->whereIn('filiale_id', $allowed));
                    });
                },
            )
            ->when($request->string('action')->toString(), fn ($q, $action) => $q->where('action', 'like', $action.'%'))
            ->when($request->integer('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'ip_address' => $log->ip_address,
                'url' => $log->url,
                'method' => $log->method,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('security/AuditLogs', [
            'logs' => $logs,
            'filters' => [
                'action' => $request->string('action')->toString(),
                'user_id' => $request->integer('user_id') ?: null,
            ],
        ]);
    }
}
