<?php

use App\Models\Category;
use App\Models\Game;
use App\Models\RegisteredApp;
use App\Models\User;
use App\Models\UserSetting;
use Pest\Browser\ServerManager;

// -----------------------------------------------------------------------
// Los formularios del portal de desarrolladores, rellenados como lo haría
// una persona. Lo que falla aquí no lo ve ningún test del servidor: el
// campo de la ruta que obligaba a escribir "/", el error en una sección
// plegada o el botón que parece no hacer nada.
// -----------------------------------------------------------------------

function actingAsDeveloper(): User
{
    $user = User::factory()->create();
    UserSetting::factory()->for($user)->create(['show_mascot' => false, 'locale' => 'es']);
    test()->actingAs($user);

    return $user;
}

/**
 * @param  list<string>  $origins
 */
function developerApp(User $user, array $origins, string $name = 'Dino'): RegisteredApp
{
    return RegisteredApp::factory()->forUser($user)->create([
        'name' => $name,
        'allowed_origins' => $origins,
        'requires_auth' => false,
    ]);
}

test('se envía un juego sin escribir ninguna ruta', function () {
    $user = actingAsDeveloper();
    developerApp($user, ['https://dino.test']);
    $category = Category::factory()->create(['name' => 'Plataformas']);

    visit('/developers/dashboard/games/create')
        ->assertSee('https://dino.test/')
        ->type('#game-name', 'Dino Runner')
        ->type('#game-description', 'Un dinosaurio que corre y salta cactus.')
        ->click("label[for=category-{$category->id}]")
        ->click('Enviar a revisión')
        ->assertPathIs('/developers/dashboard/games/dino-runner')
        ->assertNoJavaScriptErrors();

    expect(Game::query()->sole()->embed_url)->toBe('https://dino.test/');
});

test('la ruta se conserva al cambiar de app y admite una URL pegada', function () {
    $user = actingAsDeveloper();
    developerApp($user, ['https://dino.test'], 'Dino');
    $other = developerApp($user, ['https://otra.test', 'https://cdn.otra.test'], 'Otra');

    $page = visit('/developers/dashboard/games/create');

    $page->select('#game-app', 'Dino')
        ->type('#game-embed-url', 'juego')
        ->assertVisible('a[href="https://dino.test/juego"]')
        ->select('#game-app', (string) $other->id)
        ->assertVisible('a[href="https://otra.test/juego"]')
        // Entera y de otro de los dominios de la app: se reparte sola.
        ->fill('#game-embed-url', 'https://cdn.otra.test/v2/')
        ->assertValue('#game-embed-url', 'v2/')
        ->assertVisible('a[href="https://cdn.otra.test/v2/"]')
        // De un dominio que no es de la app: se avisa y se ofrece el arreglo.
        ->fill('#game-embed-url', 'https://ajena.test/v3')
        ->assertSee('El dominio https://ajena.test no está entre los autorizados de esta app.')
        ->click('div[role=status] button')
        ->assertDontSee('no está entre los autorizados')
        ->assertValue('#game-embed-url', 'v3')
        ->assertVisible('a[href="https://otra.test/v3"]')
        ->assertNoJavaScriptErrors();
});

test('al fallar, el formulario lleva al primer campo con error y lo borra al corregirlo', function () {
    $user = actingAsDeveloper();
    developerApp($user, ['https://dino.test']);
    Category::factory()->create();

    visit('/developers/dashboard/games/create')
        ->type('#game-name', 'Dino Runner')
        ->click('Enviar a revisión')
        ->assertPresent('#game-description-error')
        ->assertScript('document.activeElement.id', 'game-description')
        ->assertSee('Elige al menos una categoría.')
        ->type('#game-description', 'Un dinosaurio que corre y salta cactus.')
        ->assertNotPresent('#game-description-error')
        ->assertSee('Elige al menos una categoría.')
        ->assertNoJavaScriptErrors();
});

test('al llegar al máximo de categorías se bloquean las demás', function () {
    $user = actingAsDeveloper();
    developerApp($user, ['https://dino.test']);
    $categories = Category::factory()->count(6)->create();

    $page = visit('/developers/dashboard/games/create');
    $categories->take(5)->each(fn (Category $category) => $page->click("label[for=category-{$category->id}]"));

    $page->assertSee('5/5 · máximo alcanzado')
        ->assertDisabled("#category-{$categories->last()->id}")
        ->click("label[for=category-{$categories->first()->id}]")
        ->assertEnabled("#category-{$categories->last()->id}");
});

test('se crea una app sin login y el dominio sale del sitio web', function () {
    actingAsDeveloper();

    visit('/developers/apps/create')
        ->click('Solo embebido')
        ->type('#name', 'Tetris')
        ->type('#app_url', 'tetris.test/jugar')
        ->assertValue('#allowed-origin-primary', 'https://tetris.test')
        ->click('Crear aplicación')
        ->assertPathIs('/developers/apps/tetris')
        ->assertNoJavaScriptErrors();

    expect(RegisteredApp::query()->sole())
        ->app_url->toBe('https://tetris.test/jugar')
        ->allowed_origins->toBe(['https://tetris.test']);
});

test('un error en los dominios extra los despliega aunque estén plegados', function () {
    actingAsDeveloper();

    visit('/developers/apps/create')
        ->click('Solo embebido')
        ->type('#name', 'Tetris')
        ->type('#app_url', 'https://tetris.test')
        ->click('[data-slot=collapsible-trigger]')
        ->click('Añadir')
        ->type('#allowed-origin-extra-0', 'https://cdn.tetris.test/assets')
        ->click('[data-slot=collapsible-trigger]')
        ->assertMissing('#allowed-origin-extra-0')
        ->click('Crear aplicación')
        ->assertVisible('#allowed-origin-extra-0-error')
        ->assertScript('document.activeElement.id', 'allowed-origin-extra-0')
        ->assertNoJavaScriptErrors();
});

test('se guardan el sitio web y los dominios de una app sin login', function () {
    $user = actingAsDeveloper();
    $app = developerApp($user, ['https://dino.test']);

    visit("/developers/apps/{$app->slug}")
        ->fill('#app-url', 'nuevo.dino.test')
        ->click('Guardar cambios')
        // Queda como lo ha guardado el servidor.
        ->assertValue('#app-url', 'https://nuevo.dino.test')
        ->click('Dominios')
        ->click('Añadir')
        ->type('#origins-allowed-1', 'https://CDN.dino.test/')
        ->click('Guardar cambios')
        ->assertValue('#origins-allowed-1', 'https://cdn.dino.test')
        ->assertNoJavaScriptErrors();

    expect($app->fresh())
        ->app_url->toBe('https://nuevo.dino.test')
        ->allowed_origins->toBe(['https://dino.test', 'https://cdn.dino.test']);
});

test('el logo de la ficha se ve aunque antes se escribiera una URL a medias', function () {
    actingAsDeveloper();

    visit('/developers/dashboard/profile')
        ->fill('#profile-logo', 'https://no-existe.invalid/logo.pn')
        ->assertNotPresent('aside img')
        ->fill('#profile-logo', ServerManager::instance()->http()->rewrite('/favicon-32.png'))
        ->assertScript(<<<'JS'
            new Promise((resolve) => {
                const logo = document.querySelector('aside img');
                const isShown = () => resolve(logo.naturalWidth > 0 && logo.checkVisibility());
                logo.complete ? isShown() : (logo.onload = isShown);
            })
            JS, true)
        ->assertNoJavaScriptErrors();
});
