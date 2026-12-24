<?php

use App\Models\AuditLog;
use App\Models\Profil;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('pin is stored hashed and can be verified', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->actingAs($user)
        ->put(route('pin.update'), [
            'pin' => '2580',
            'pin_confirmation' => '2580',
        ])
        ->assertRedirect();

    $user->refresh();

    expect($user->pin_hash)->not->toBe('2580')
        ->and(Hash::check('2580', $user->pin_hash))->toBeTrue()
        ->and($user->verifyPin('2580'))->toBeTrue()
        ->and($user->verifyPin('0000'))->toBeFalse();
});

test('weak pin is rejected', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->actingAs($user)
        ->from(route('pin.edit'))
        ->put(route('pin.update'), [
            'pin' => '1234',
            'pin_confirmation' => '1234',
        ])
        ->assertSessionHasErrors('pin');
});

test('user can list and revoke another session', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->actingAs($user)->get(route('sessions.edit'))->assertOk();

    DB::table('sessions')->insert([
        'id' => 'other-device-session-id',
        'user_id' => $user->id,
        'ip_address' => '10.0.0.8',
        'user_agent' => 'Mozilla/5.0',
        'payload' => 'x',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($user)
        ->delete(route('sessions.destroy', 'other-device-session-id'))
        ->assertRedirect();

    expect(DB::table('sessions')->where('id', 'other-device-session-id')->exists())->toBeFalse();
});

test('audit log page is forbidden for regular users', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->actingAs($user)
        ->get(route('security.audit-logs'))
        ->assertForbidden();
});

test('personal data export returns json for the authenticated user', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $response = $this->actingAs($user)->get(route('privacy.export'));

    $response->assertOk();
    expect($response->streamedContent())->toContain($user->email);
});

test('profil pii fields are encrypted at rest', function () {
    $profil = Profil::query()->create([
        'matricule' => 'SEC-'.uniqid(),
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'telephone' => '771234567',
        'numero_cni' => '1234567890123',
        'statut' => 'actif',
    ]);

    $rawPhone = DB::table('profiles')->where('id', $profil->id)->value('telephone');
    $rawCni = DB::table('profiles')->where('id', $profil->id)->value('numero_cni');

    expect($rawPhone)->not->toBe('771234567')
        ->and($rawCni)->not->toBe('1234567890123')
        ->and(Crypt::decryptString($rawPhone))->toBe('771234567')
        ->and($profil->fresh()->telephone)->toBe('771234567')
        ->and($profil->fresh()->numero_cni)->toBe('1234567890123');
});

test('login writes an audit entry', function () {
    $user = User::factory()->withoutTwoFactor()->create([
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect();

    expect(AuditLog::query()->where('action', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('api applications require a token when configured', function () {
    config(['security.api_token' => 'secret-token']);

    $this->getJson('/api/applications')->assertUnauthorized();

    $this->withHeader('Authorization', 'Bearer secret-token')
        ->getJson('/api/applications')
        ->assertOk();
});
