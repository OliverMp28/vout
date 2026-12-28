<?php

use App\Models\Game;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Api\Webpage;
use Pest\Browser\ServerManager;

// -----------------------------------------------------------------------
// La página de juego en pantallas pequeñas: el juego recibe casi toda la
// ventana, del portal queda una barra (arriba o, con el móvil tumbado, a un
// lado) y girar el móvil no recarga la partida.
// -----------------------------------------------------------------------

beforeEach(function (): void {
    $this->setUpPassport();

    registerEngineGameRoutes();
});

dataset('small_screens', [
    'móvil pequeño' => [320, 568, false],
    'móvil' => [390, 664, false],
    'móvil tumbado' => [740, 360, true],
    'móvil grande tumbado' => [932, 380, true],
    'tablet' => [768, 1024, false],
]);

/** Juego de cuenta opcional que un invitado puede abrir en el servidor de test. */
function guestGame(): Game
{
    $port = parse_url(ServerManager::instance()->http()->rewrite('/'), PHP_URL_PORT);

    return Game::factory()->accountOptional()->compatibleWithFace()->create([
        'name' => 'Un juego con un nombre bastante largo',
        'is_active' => true,
        'embed_url' => 'http://localhost:'.$port.'/__engine-ready-game',
    ]);
}

/**
 * Cómo está repartida la ventana.
 *
 * @return array{share: float, overlap: bool, scrolls: bool, clipped: list<string>, portal: bool}
 */
function playScreen(PendingAwaitablePage|Webpage $page, string $bar = '#play-bar'): array
{
    $selector = json_encode($bar);

    return $page->script(<<<JS
        (() => {
            const game = document.querySelector('#game-frame').getBoundingClientRect();
            const bar = document.querySelector({$selector});
            const box = bar.getBoundingClientRect();
            const shown = (element) => element !== null && element.getClientRects().length > 0;

            return {
                share: (game.width * game.height) / (innerWidth * innerHeight),
                overlap: box.left < game.right - 1 && box.right > game.left + 1
                    && box.top < game.bottom - 1 && box.bottom > game.top + 1,
                scrolls: document.documentElement.scrollHeight > innerHeight + 1
                    || document.documentElement.scrollWidth > innerWidth + 1,
                // Botones de la barra que se salen de la ventana.
                clipped: [...bar.querySelectorAll('a, button')].filter((button) => {
                    const rect = button.getBoundingClientRect();

                    return rect.width > 0 && (rect.left < 0 || rect.right > innerWidth || rect.top < 0 || rect.bottom > innerHeight);
                }).map((button) => button.id || button.textContent),
                portal: shown(document.querySelector('header')) || shown(document.querySelector('footer')),
            };
        })()
    JS);
}

test('el juego ocupa casi toda la pantalla y nada lo tapa', function (int $width, int $height, bool $onItsSide): void {
    $page = visit('/play/'.guestGame()->slug);
    $page->resize($width, $height);

    expect(waitForGameFrame($page, 'handshakeStatus', ['connected']))->toBe('connected');

    $screen = playScreen($page);

    expect($screen['share'])->toBeGreaterThan(0.75)
        ->and($screen['overlap'])->toBeFalse()
        ->and($screen['scrolls'])->toBeFalse()
        ->and($screen['clipped'])->toBe([])
        ->and($screen['portal'])->toBeFalse();

    // Entrar con la cuenta sigue a mano: en la tira o, tumbado, en la barra.
    $place = $onItsSide ? '#play-bar' : '[data-play-guest-notice]';

    $page->assertVisible($place.' a[href$="/sign-in"]')
        ->assertVisible('#play-back-to-catalog')
        ->assertVisible('#play-panel-trigger')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
})->with('small_screens');

test('girar el móvil recoloca la página sin recargar el juego', function (): void {
    $page = visit('/play/'.guestGame()->slug);
    $page->resize(390, 664);

    expect(waitForGameFrame($page, 'handshakeStatus', ['connected']))->toBe('connected');

    $page->script(<<<'JS'
        (() => {
            window.__iframe = document.querySelector('#game-frame iframe');
            window.__loads = 0;
            window.__iframe.addEventListener('load', () => window.__loads++);
        })()
    JS);

    $page->resize(740, 360);
    pauseFor($page, 400);
    $page->resize(1280, 800);
    pauseFor($page, 400);
    $page->resize(390, 664);
    pauseFor($page, 400);

    expect($page->script('window.__loads'))->toBe(0)
        ->and($page->script('window.__iframe === document.querySelector("#game-frame iframe")'))->toBeTrue()
        ->and(playScreen($page)['share'])->toBeGreaterThan(0.75);
});

test('el aviso de jugar sin cuenta se cierra y deja su sitio al juego', function (): void {
    $page = visit('/play/'.guestGame()->slug);
    $page->resize(390, 664);

    expect(waitForGameFrame($page, 'handshakeStatus', ['connected']))->toBe('connected');

    $before = playScreen($page)['share'];

    $page->click('[data-play-guest-notice] button');

    expect(playScreen($page)['share'])->toBeGreaterThan($before);
});

test('con la cámara encendida, la barra cabe y la cámara se puede apagar', function (int $width, int $height): void {
    $game = engineTestGame(usage: 'primary', announcesReady: true);

    $page = visit('/play/'.$game->slug);
    $page->resize($width, $height);

    useSyntheticCamera($page, 30);
    $page->click('#play-camera-start');

    expect(waitForEngineStatus($page, 'running'))->toBe('running');

    $page->assertVisible('#play-camera-stop');

    $screen = playScreen($page);

    expect($screen['clipped'])->toBe([])
        ->and($screen['overlap'])->toBeFalse()
        ->and($screen['share'])->toBeGreaterThan(0.75);

    // A pantalla completa la barra tampoco tapa el juego y se puede salir
    // con el dedo: en un móvil no hay tecla Esc.
    $page->click('#play-fullscreen');

    expect(waitForSelector($page, '#play-fullscreen-toolbar'))->toBeTrue();

    $fullscreen = playScreen($page, '#play-fullscreen-toolbar');

    expect($fullscreen['overlap'])->toBeFalse()
        ->and($fullscreen['clipped'])->toBe([])
        ->and($fullscreen['share'])->toBeGreaterThan(0.75);

    $page->click('#play-fullscreen-exit');

    expect(waitForSelector($page, '#play-fullscreen-toolbar', present: false))->toBeTrue();

    $page->click('#play-camera-stop');

    expect(waitForGameFrame($page, 'engineStatus', ['idle', 'ready']))->toBeIn(['idle', 'ready']);

    $page->assertNoJavaScriptErrors();
})->with([
    'móvil' => [360, 640],
    'móvil tumbado' => [740, 360],
]);

test('en escritorio el juego cabe entero en la ventana, también con el aviso', function (): void {
    $page = visit('/play/'.guestGame()->slug);
    $page->resize(1280, 720);

    expect(waitForGameFrame($page, 'handshakeStatus', ['connected']))->toBe('connected')
        ->and($page->script('document.querySelector("#game-frame").getBoundingClientRect().bottom <= innerHeight'))->toBeTrue()
        ->and(playScreen($page)['portal'])->toBeTrue();
});
