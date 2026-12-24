<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $currentId = $request->session()->getId();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) use ($currentId) {
                return [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'device' => $this->parseDevice((string) $session->user_agent),
                    'last_activity' => $session->last_activity
                        ? date('c', (int) $session->last_activity)
                        : null,
                    'is_current' => hash_equals((string) $currentId, (string) $session->id),
                ];
            })
            ->values();

        return Inertia::render('settings/Sessions', [
            'sessions' => $sessions,
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        $user = $request->user();
        $currentId = $request->session()->getId();

        if (hash_equals($currentId, $session)) {
            return back()->withErrors([
                'session' => 'Impossible de déconnecter la session en cours depuis cet écran. Utilisez Déconnexion.',
            ]);
        }

        $deleted = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', $session)
            ->delete();

        if ($deleted) {
            $this->audit->log(
                'session.revoke',
                $user,
                null,
                ['session_id' => substr($session, 0, 8).'…'],
                'Déconnexion à distance d\'un appareil',
            );
        }

        return back()->with('success', 'Appareil déconnecté.');
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        $user = $request->user();
        $currentId = $request->session()->getId();

        $deleted = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId)
            ->delete();

        $this->audit->log(
            'session.revoke_others',
            $user,
            null,
            ['count' => $deleted],
            'Déconnexion de tous les autres appareils',
        );

        return back()->with('success', 'Tous les autres appareils ont été déconnectés.');
    }

    private function parseDevice(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'Appareil inconnu';
        }

        $browser = 'Navigateur';
        if (str_contains($userAgent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($userAgent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($userAgent, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/')) {
            $browser = 'Safari';
        }

        $os = 'OS inconnu';
        if (str_contains($userAgent, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($userAgent, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad')) {
            $os = 'iOS';
        } elseif (str_contains($userAgent, 'Mac OS')) {
            $os = 'macOS';
        } elseif (str_contains($userAgent, 'Linux')) {
            $os = 'Linux';
        }

        return "{$browser} sur {$os}";
    }
}
