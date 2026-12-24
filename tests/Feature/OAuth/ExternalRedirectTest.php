<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\RegisteredApp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/*
 * Un formulario de Inertia se envía por XHR. Si la cadena de redirecciones
 * acaba en otro origen (el callback de una app OAuth), CORS la corta y el
 * usuario se queda en Vout. `RedirectExternallyFromInertia` lo convierte en
 * un 409 con `X-Inertia-Location`, que el navegador sigue de verdad.
 */

beforeEach(function (): void {
    $this->setUpPassport();
});

/**
 * Cabeceras de una visita de Inertia con la versión de assets al día. Con
 * otra versión, Inertia responde 409 por su cuenta hacia la misma URL.
 *
 * @return array<string, string>
 */
function inertiaVisitHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Requested-With' => 'XMLHttpRequest',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
    ];
}

function authorizeUrlFor(RegisteredApp $app, array $overrides = []): string
{
    return '/oauth/authorize?'.http_build_query(array_merge([
        'client_id' => $app->oauth_client_id,
        'redirect_uri' => 'https://embedded.test/auth/callback',
        'response_type' => 'code',
        'scope' => 'user:read',
        'state' => 'state-inertia',
        'code_challenge' => str_repeat('a', 43),
        'code_challenge_method' => 'S256',
    ], $overrides));
}

function assertInertiaLocationIsCallback(TestResponse $response, string $expectedParameter = 'code'): void
{
    $response->assertStatus(409)->assertHeaderMissing('Location');

    $location = (string) $response->headers->get('X-Inertia-Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://embedded.test/auth/callback?')
        ->and($query[$expectedParameter] ?? null)->not->toBeEmpty()
        ->and($query['state'] ?? null)->toBe('state-inertia');
}

it('con una app propia, una visita de Inertia sale de verdad al callback', function (): void {
    $app = gameWithOAuthApp(['is_first_party' => true])->registeredApp;

    $response = $this->actingAs(User::factory()->create())
        ->get(authorizeUrlFor($app), inertiaVisitHeaders());

    assertInertiaLocationIsCallback($response);
});

it('con una app de terceros ya autorizada, también', function (): void {
    $user = User::factory()->create();
    $game = gameWithOAuthApp();
    authorizeGameApp($user, $game);

    $response = $this->actingAs($user)
        ->get(authorizeUrlFor($game->registeredApp), inertiaVisitHeaders());

    assertInertiaLocationIsCallback($response);
});

it('los errores de OAuth también vuelven a la app', function (): void {
    $app = gameWithOAuthApp()->registeredApp;

    $response = $this->actingAs(User::factory()->create())
        ->get(authorizeUrlFor($app, ['prompt' => 'none']), inertiaVisitHeaders());

    assertInertiaLocationIsCallback($response, 'error');
});

it('sin X-Inertia sigue siendo un 302 al callback', function (): void {
    $app = gameWithOAuthApp(['is_first_party' => true])->registeredApp;

    $response = $this->actingAs(User::factory()->create())->get(authorizeUrlFor($app));

    $response->assertFound()->assertHeaderMissing('X-Inertia-Location');
    expect($response->headers->get('Location'))
        ->toStartWith('https://embedded.test/auth/callback?code=')
        ->toContain('state=state-inertia');
});

it('una app de terceros sin autorizar sigue enseñando la pantalla de permisos', function (): void {
    $app = gameWithOAuthApp()->registeredApp;

    $this->actingAs(User::factory()->create())
        ->get(authorizeUrlFor($app), inertiaVisitHeaders())
        ->assertOk()
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'oauth/authorize');
});

it('no toca las redirecciones al mismo origen', function (string $location): void {
    Route::middleware('web')->get('/__redirect', fn (): RedirectResponse => new RedirectResponse($location));

    $this->get('http://localhost/__redirect', inertiaVisitHeaders())
        ->assertFound()
        ->assertHeader('Location', $location)
        ->assertHeaderMissing('X-Inertia-Location');
})->with([
    'absoluta' => 'http://localhost/dashboard',
    'puerto por defecto escrito' => 'http://localhost:80/dashboard',
    'host en mayúsculas' => 'http://LOCALHOST/dashboard',
    'relativa' => '/dashboard',
    'relativa con una URL en la query' => '/login?next=https://otra.test/',
]);

it('compara el origen completo: esquema, host y puerto', function (string $location): void {
    Route::middleware('web')->get('/__redirect', fn (): RedirectResponse => new RedirectResponse($location));

    $this->get('http://localhost/__redirect', inertiaVisitHeaders())
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', $location);
})->with([
    'otro puerto' => 'http://localhost:8090/auth/callback?code=x',
    'otro esquema' => 'https://localhost/dashboard',
    'otro host' => 'http://daino.localhost/',
    'sin esquema' => '//otra.test/ruta',
    'app nativa' => 'miapp://callback?code=x',
]);
