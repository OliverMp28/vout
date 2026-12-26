<?php

use App\Models\Category;
use App\Models\Game;
use App\Models\RegisteredApp;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

/*
 * Lo que manda de verdad el formulario de juegos del portal de
 * desarrolladores y los mensajes que devuelve.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function gameFormPayload(RegisteredApp $app, array $overrides = []): array
{
    return [
        'name' => 'Dino Runner',
        'description' => 'Un dinosaurio que corre y salta cactus.',
        'registered_app_id' => $app->id,
        'embed_url' => 'https://games.test/',
        'facial_control_support' => 'none',
        'account_requirement' => 'optional',
        'cover_image' => '',
        'release_date' => '',
        'repo_url' => '',
        'category_ids' => [Category::factory()->create()->id],
        'developer_ids' => [],
        ...$overrides,
    ];
}

function gameFormApp(User $user, bool $active = true): RegisteredApp
{
    return RegisteredApp::factory()->forUser($user)->create([
        'allowed_origins' => ['https://games.test'],
        'is_active' => $active,
    ]);
}

it('completa las URLs escritas sin https', function (): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.games.store'), gameFormPayload(gameFormApp($user), [
        'embed_url' => 'games.test/dino',
        'cover_image' => 'cdn.games.test/dino.png',
        'repo_url' => 'github.com/dino/dino',
    ]))->assertSessionHasNoErrors();

    expect(Game::query()->sole())
        ->embed_url->toBe('https://games.test/dino')
        ->cover_image->toBe('https://cdn.games.test/dino.png')
        ->repo_url->toBe('https://github.com/dino/dino');
});

it('acepta una URL jugable en la raíz con parámetros', function (): void {
    $user = User::factory()->create();

    actingAs($user)->post(route('developers.games.store'), gameFormPayload(gameFormApp($user), [
        'embed_url' => 'https://games.test?modo=vout',
    ]))->assertSessionHasNoErrors();
});

it('deja editar un juego aunque su app esté en pausa', function (): void {
    $user = User::factory()->create();
    $app = gameFormApp($user, active: false);
    $game = Game::factory()->submittedBy($user)->forApp($app)->create([
        'embed_url' => 'https://games.test/dino',
    ]);

    actingAs($user)->put(route('developers.games.update', $game), gameFormPayload($app, [
        'name' => 'Dino Runner 2',
    ]))->assertSessionHasNoErrors();

    expect($game->fresh()->name)->toBe('Dino Runner 2');
});

it('no deja editar un juego si un admin suspendió su app', function (): void {
    $user = User::factory()->create();
    $app = RegisteredApp::factory()->forUser($user)->suspended()->create([
        'allowed_origins' => ['https://games.test'],
    ]);
    $game = Game::factory()->submittedBy($user)->forApp($app)->create();

    actingAs($user)->put(route('developers.games.update', $game), gameFormPayload($app))
        ->assertSessionHasErrors('registered_app_id');
});

it('no deja mover un juego a otra app en pausa', function (): void {
    $user = User::factory()->create();
    $game = Game::factory()->submittedBy($user)->forApp(gameFormApp($user))->create();

    actingAs($user)->put(
        route('developers.games.update', $game),
        gameFormPayload(gameFormApp($user, active: false)),
    )->assertSessionHasErrors('registered_app_id');
});

it('explica los errores con el nombre del campo, no con el interno', function (): void {
    $user = User::factory()->create();

    $response = withSession(['locale' => 'es'])->actingAs($user)
        ->post(route('developers.games.store'), [
            'name' => '',
            'description' => 'corta',
            'registered_app_id' => null,
            'embed_url' => '',
            'cover_image' => 'no es una url',
            'repo_url' => 'tampoco',
            'release_date' => now()->addYear()->toDateString(),
            'category_ids' => [],
        ]);

    $errors = $response->getSession()->get('errors')->getBag('default');

    expect($errors->all())->not->toBeEmpty()
        ->each->not->toMatch('/[a-z]_[a-z]|today|tomorrow|description/')
        ->and($errors->first('category_ids'))->toBe('Elige al menos una categoría.')
        ->and($errors->first('registered_app_id'))->toBe('Elige la app a la que pertenece el juego.');
});

it('acepta como fecha de lanzamiento el día de hoy en cualquier zona horaria', function (): void {
    $user = User::factory()->create();
    $this->travelTo('2026-12-26 23:30:00');

    // Las 00:30 del 27 en Madrid: para quien rellena el formulario, es hoy.
    actingAs($user)->post(route('developers.games.store'), gameFormPayload(gameFormApp($user), [
        'release_date' => '2026-12-27',
    ]))->assertSessionHasNoErrors();
});
