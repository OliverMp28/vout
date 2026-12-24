<?php

use App\Models\RegisteredApp;
use App\Models\User;
use Laravel\Passport\ClientRepository;
use Pest\Browser\Api\PendingAwaitablePage;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\Process\Process;

/*
 * Volver a la app después de un formulario de Vout.
 *
 * Los formularios se envían por XHR y la última redirección va a otro
 * origen: solo un navegador aplica CORS, así que solo aquí se ve si el
 * usuario llega a la app o se queda en Vout. La "app" es un servidor PHP
 * mínimo en otro puerto, sin cabeceras CORS, como el callback de Daino.
 */

beforeEach(function (): void {
    $this->setUpPassport();

    $this->appPort = freeLocalPort();
    $this->appServer = new Process([PHP_BINARY, '-S', "127.0.0.1:{$this->appPort}", __DIR__.'/Support/oauth-app.php']);
    $this->appServer->start();
    $this->appServer->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'started'));
});

afterEach(function (): void {
    $this->appServer->stop(0);
});

function freeLocalPort(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr((string) strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);

    return $port;
}

/**
 * Entra en Vout desde la app propia, como el botón "Entrar con Vout".
 */
function visitAuthorizeFromApp(int $appPort): PendingAwaitablePage
{
    $callback = "http://127.0.0.1:{$appPort}/auth/callback";

    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        name: 'App de prueba',
        redirectUris: [$callback],
        confidential: true,
    );

    RegisteredApp::factory()->create([
        'oauth_client_id' => $client->id,
        'allowed_origins' => ["http://127.0.0.1:{$appPort}"],
        'app_url' => "http://127.0.0.1:{$appPort}",
        'is_first_party' => true,
    ]);

    return visit('/oauth/authorize?'.http_build_query([
        'client_id' => $client->id,
        'redirect_uri' => $callback,
        'response_type' => 'code',
        'scope' => 'user:read',
        'state' => 'estado-app',
        'code_challenge' => str_repeat('a', 43),
        'code_challenge_method' => 'S256',
    ]));
}

test('con correo y contraseña se vuelve a la app', function (): void {
    $user = User::factory()->create();

    visitAuthorizeFromApp($this->appPort)
        ->type('#email', $user->email)
        ->type('#password', 'password')
        ->click('[data-test="login-button"]')
        ->assertSee('App: code recibido, state estado-app');
});

test('con doble factor se vuelve a la app', function (): void {
    $google2fa = app(Google2FA::class);
    $secret = $google2fa->generateSecretKey();
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    visitAuthorizeFromApp($this->appPort)
        ->type('#email', $user->email)
        ->type('#password', 'password')
        ->click('[data-test="login-button"]')
        ->type('[name="code"]', $google2fa->getCurrentOtp($secret))
        ->click('button[type="submit"]')
        ->assertSee('App: code recibido, state estado-app');
});

test('al aceptar las condiciones pendientes se vuelve a la app', function (): void {
    $this->actingAs(User::factory()->create(['terms_accepted_at' => null]));

    visitAuthorizeFromApp($this->appPort)
        ->click('#accept_terms')
        ->click('form[action$="/auth/google/complete"] button[type="submit"]')
        ->assertSee('App: code recibido, state estado-app');
});
