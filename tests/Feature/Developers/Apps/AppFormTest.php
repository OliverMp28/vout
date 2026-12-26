<?php

use App\Models\Game;
use App\Models\RegisteredApp;
use App\Models\User;
use Laravel\Passport\Passport;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

/*
 * Lo que mandan de verdad los formularios de apps del portal de
 * desarrolladores (con sus listas vacías y sus URLs escritas a mano) y
 * los mensajes que devuelven.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function appFormPayload(array $overrides = []): array
{
    return [
        'name' => 'Dino Online',
        'app_url' => 'https://dino.test',
        'requires_auth' => true,
        'confidential' => true,
        'allowed_origins' => ['https://dino.test'],
        'redirect_uris' => ['https://dino.test/callback'],
        ...$overrides,
    ];
}

it('crea una app sin login aunque el formulario mande la lista de retornos vacía', function (): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.apps.store'), appFormPayload([
        'requires_auth' => false,
        'confidential' => false,
        'redirect_uris' => [],
    ]))->assertSessionHasNoErrors();

    expect(RegisteredApp::query()->sole())
        ->requires_auth->toBeFalse()
        ->oauth_client_id->toBeNull();
});

it('guarda los dominios de una app sin login aunque el formulario mande la lista de retornos vacía', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->create([
        'requires_auth' => false,
        'oauth_client_id' => null,
        'allowed_origins' => ['https://dino.test'],
    ]);

    actingAs($user)->put(route('developers.apps.update', $app), [
        'allowed_origins' => ['https://dino.test', 'https://staging.dino.test'],
        'redirect_uris' => [],
    ])->assertSessionHasNoErrors();

    expect($app->fresh()->allowed_origins)->toBe(['https://dino.test', 'https://staging.dino.test']);
});

it('no deja a una app con login sin ninguna URL de retorno', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->withClient()->create([
        'requires_auth' => true,
        'allowed_origins' => ['https://dino.test'],
    ]);

    actingAs($user)->put(route('developers.apps.update', $app), [
        'allowed_origins' => ['https://dino.test'],
        'redirect_uris' => [],
    ])->assertSessionHasErrors('redirect_uris');
});

it('arregla los dominios y las URLs escritos a mano', function (): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.apps.store'), appFormPayload([
        'app_url' => 'dino.test',
        'allowed_origins' => ['https://Dino.test/', 'cdn.dino.test:443'],
        'redirect_uris' => ['dino.test/callback'],
    ]))->assertSessionHasNoErrors();

    $app = RegisteredApp::query()->sole();
    $client = Passport::client()->newQuery()->find($app->oauth_client_id);

    expect($app->app_url)->toBe('https://dino.test')
        ->and($app->allowed_origins)->toBe(['https://dino.test', 'https://cdn.dino.test'])
        ->and($client->redirect_uris)->toBe(['https://dino.test/callback']);
});

it('guarda un dominio con ñ o acentos como lo manda el navegador', function (): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.apps.store'), appFormPayload([
        'allowed_origins' => ['https://Peña.test:8443/', 'juegos.peña.test'],
        'redirect_uris' => ['https://peña.test:8443/callback'],
    ]))->assertSessionHasNoErrors();

    expect(RegisteredApp::query()->sole()->allowed_origins)
        ->toBe(['https://xn--pea-8ma.test:8443', 'https://juegos.xn--pea-8ma.test']);
});

it('no da por bueno un dominio que solo empieza igual', function (string $redirect): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.apps.store'), appFormPayload([
        'redirect_uris' => [$redirect],
    ]))->assertSessionHasErrors('redirect_uris.0');
})->with([
    'otro dominio' => 'https://dino.test.evil.test/callback',
    'usuario en la URL' => 'https://dino.test@evil.test/callback',
    'barra invertida' => 'https://evil.test\@dino.test/callback',
    'otro puerto' => 'https://dino.test:8443/callback',
]);

it('rechaza un dominio con ruta, usuario o comodín', function (string $origin): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.apps.store'), appFormPayload([
        'allowed_origins' => ['https://dino.test', $origin],
    ]))->assertSessionHasErrors('allowed_origins.1');
})->with([
    'https://dino.test/juego',
    'https://yo@dino.test',
    'https://*.dino.test',
]);

it('explica los errores con el nombre del campo, no con el interno', function (): void {
    $user = User::factory()->create();

    $response = withSession(['locale' => 'es'])->actingAs($user)
        ->post(route('developers.apps.store'), [
            'requires_auth' => true,
            'confidential' => true,
            'app_url' => 'esto no es una url',
            'allowed_origins' => [],
            'redirect_uris' => ['tampoco'],
        ]);

    $messages = $response->getSession()->get('errors')->getBag('default')->all();

    expect($messages)->not->toBeEmpty()
        ->each->not->toMatch('/app_url|allowed_origins|redirect_uris|\.\d/');
});

it('no deja quitar un dominio que está usando uno de sus juegos', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->create([
        'requires_auth' => false,
        'allowed_origins' => ['https://dino.test', 'https://viejo.test'],
    ]);
    Game::factory()->submittedBy($user)->forApp($app)->create([
        'name' => 'Dino Runner',
        'embed_url' => 'https://dino.test/play',
    ]);

    $response = actingAs($user)->put(route('developers.apps.update', $app), [
        'allowed_origins' => ['https://nuevo.test'],
    ]);

    $response->assertSessionHasErrors('allowed_origins');
    expect($response->getSession()->get('errors')->first('allowed_origins'))->toContain('Dino Runner')
        ->and($app->fresh()->allowed_origins)->toBe(['https://dino.test', 'https://viejo.test']);

    // Los que no usa ningún juego sí se pueden quitar.
    actingAs($user)->put(route('developers.apps.update', $app), [
        'allowed_origins' => ['https://dino.test'],
    ])->assertSessionHasNoErrors();
});

it('no enseña un secreto vacío al emitir credenciales de un cliente público', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->create([
        'requires_auth' => true,
        'oauth_client_id' => null,
        'allowed_origins' => ['https://spa.test'],
    ]);

    actingAs($user)->post(route('developers.apps.credentials', $app), [
        'confidential' => false,
        'redirect_uris' => ['https://spa.test/callback'],
    ])
        ->assertSessionMissing('created_client_secret')
        ->assertSessionHas('status', 'developers.apps.credentials.issued');
});

it('el listado y la ficha dicen si la app está suspendida y cuántos juegos tiene', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->suspended()->create();
    Game::factory()->submittedBy($user)->forApp($app)->count(2)->create();

    actingAs($user)->get(route('developers.dashboard'))
        ->assertInertia(fn ($page) => $page->whereNot('apps.0.suspended_at', null));

    actingAs($user)->get(route('developers.apps.show', $app))
        ->assertInertia(fn ($page) => $page->where('app.games_count', 2));
});
