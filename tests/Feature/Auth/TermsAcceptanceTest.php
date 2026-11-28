<?php

use App\Models\Game;
use App\Models\User;

/*
 * Una cuenta sin términos aceptados (primera entrada con Google) no puede
 * usar el portal hasta pasar por /auth/google/complete.
 */

function userWithoutConsent(): User
{
    return User::factory()->withGoogle()->withoutConsent()->create();
}

it('manda a aceptar los términos a quien intenta saltarse la pantalla', function (string $url) {
    $this->actingAs(userWithoutConsent())
        ->get($url)
        ->assertRedirect(route('auth.google.complete'));
})->with([
    'portada' => '/',
    'panel' => '/dashboard',
    'ajustes' => '/settings/profile',
    'autorizar una app' => '/oauth/authorize?client_id=x&response_type=code',
]);

it('vuelve a donde iba después de aceptar', function () {
    $user = userWithoutConsent();

    $this->actingAs($user)->get('/settings/profile')->assertRedirect(route('auth.google.complete'));

    $this->post(route('auth.google.complete.store'), [
        'accept_terms' => true,
        'confirm_age' => true,
    ])->assertRedirect('/settings/profile');

    $this->get('/settings/profile')->assertOk();
    expect($user->fresh()->privacy_version_accepted)->toBe(config('vout.legal.current_privacy_version'));
});

it('deja leer las páginas legales, cambiar el idioma y salir sin aceptar', function () {
    $this->actingAs(userWithoutConsent());

    $this->get(route('legal.show', 'privacidad'))->assertOk();
    $this->get(route('auth.google.complete'))->assertOk();
    $this->post(route('locale.update'), ['locale' => 'en'])->assertRedirect();
    $this->post(route('logout'))->assertRedirect();

    $this->assertGuest();
});

it('no da un token de juego a quien no ha aceptado', function () {
    $game = Game::factory()->create(['is_active' => true]);

    $this->actingAs(userWithoutConsent())
        ->postJson(route('play.token.store', $game))
        ->assertForbidden();
});

it('no afecta a las cuentas que ya aceptaron ni a los invitados', function () {
    $this->get('/')->assertOk();

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
});
