<?php

use App\Models\Game;
use App\Models\RegisteredApp;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

/*
 * Los juegos de una app pausada por su desarrollador o suspendida por un
 * admin salen del portal, y vuelven solos al reactivarla.
 */

dataset('unavailable_apps', [
    'pausada' => [fn (): RegisteredApp => RegisteredApp::factory()->inactive()->create()],
    'suspendida' => [fn (): RegisteredApp => RegisteredApp::factory()->suspended()->create()],
]);

it('no enseña sus juegos en el catálogo ni en la portada', function (RegisteredApp $app): void {
    Game::factory()->forApp($app)->featured()->designedForFace()->create();
    $visible = Game::factory()->forApp(RegisteredApp::factory()->create())->featured()->designedForFace()->create();
    $withoutApp = Game::factory()->create();

    get(route('catalog.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('games.data', 2)
        ->where('games.data', fn ($games): bool => collect($games)->pluck('slug')->sort()->values()->all()
            === collect([$visible->slug, $withoutApp->slug])->sort()->values()->all()));

    get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('featured.data', 1)
        ->has('popular.data', 2)
        ->has('gestureGames.data', 1)
        ->has('newest.data', 2));
})->with('unavailable_apps');

it('no deja abrir sus juegos', function (RegisteredApp $app): void {
    $game = Game::factory()->forApp($app)->withoutAccount()->create();
    $user = User::factory()->create();

    get(route('catalog.show', $game))->assertNotFound();
    get(route('play.show', $game))->assertNotFound();
    actingAs($user)->get(route('play.show', $game))->assertNotFound();
    post(route('play.token.store', $game), ['vout_id' => $user->vout_id])->assertNotFound();
})->with('unavailable_apps');

it('los quita de la biblioteca sin perder que eran favoritos', function (RegisteredApp $app): void {
    $user = User::factory()->create();
    $game = Game::factory()->forApp($app)->create();
    $user->games()->attach($game, ['is_favorite' => true, 'is_saved' => true, 'last_played_at' => now()]);
    actingAs($user);

    get(route('library.favorites'))->assertInertia(fn (AssertableInertia $page) => $page->has('games.data', 0));
    get(route('library.saved'))->assertInertia(fn (AssertableInertia $page) => $page->has('games.data', 0));
    get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page->has('recentGames.data', 0));

    $app->update(['is_active' => true, 'suspended_at' => null]);

    get(route('library.favorites'))->assertInertia(fn (AssertableInertia $page) => $page->has('games.data', 1));
    get(route('library.saved'))->assertInertia(fn (AssertableInertia $page) => $page->has('games.data', 1));
    get(route('catalog.show', $game))->assertOk();
})->with('unavailable_apps');
