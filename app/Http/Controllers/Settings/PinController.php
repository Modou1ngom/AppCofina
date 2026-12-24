<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePinRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PinController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Pin', [
            'hasPin' => $request->user()->hasPin(),
            'pinUpdatedAt' => $request->user()->pin_updated_at?->toIso8601String(),
        ]);
    }

    public function update(UpdatePinRequest $request): RedirectResponse
    {
        $user = $request->user();
        $hadPin = $user->hasPin();

        $user->setPin($request->validated('pin'));

        $this->audit->log(
            $hadPin ? 'pin.updated' : 'pin.created',
            $user,
            null,
            null,
            $hadPin ? 'Modification du code PIN' : 'Création du code PIN',
        );

        return back()->with('success', $hadPin ? 'Code PIN mis à jour.' : 'Code PIN défini.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $user->clearPin();

        $this->audit->log('pin.deleted', $user, null, null, 'Suppression du code PIN');

        return back()->with('success', 'Code PIN supprimé.');
    }
}
