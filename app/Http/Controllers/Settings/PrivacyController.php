<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\PersonalDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyController extends Controller
{
    public function __construct(private PersonalDataService $personalData) {}

    public function edit(): Response
    {
        return Inertia::render('settings/Privacy');
    }

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $payload = $this->personalData->exportFor($request->user());
        $filename = 'mes-donnees-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function anonymize(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirmation' => ['required', 'in:ANONYMISER'],
        ], [
            'confirmation.in' => 'Saisissez ANONYMISER pour confirmer.',
        ]);

        $user = $request->user();
        $this->personalData->anonymize($user, $user);

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Vos données personnelles ont été anonymisées.');
    }
}
