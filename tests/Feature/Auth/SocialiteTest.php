<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

function mockGoogleUser(array $overrides = [], bool $emailVerified = true): SocialiteUser
{
    $defaults = [
        'getId' => 'google-12345',
        'getName' => 'Test User',
        'getNickname' => 'testuser',
        'getEmail' => 'test@google.com',
        'getAvatar' => 'https://lh3.googleusercontent.com/a/avatar.jpg',
    ];

    $abstractUser = Mockery::mock(SocialiteUser::class);
    foreach (array_merge($defaults, $overrides) as $method => $value) {
        $abstractUser->shouldReceive($method)->andReturn($value);
    }
    $abstractUser->user = ['email_verified' => $emailVerified];

    $provider = Mockery::mock(GoogleProvider::class);
    $provider->shouldReceive('user')->andReturn($abstractUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

    return $abstractUser;
}

it('redirects to google provider', function () {
    $response = $this->get('/auth/google/redirect');

    $response->assertRedirect();
    $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
});

it('keeps the "remember me" choice in the session while the user is at google', function (bool $remember) {
    $this->get('/auth/google/redirect'.($remember ? '?remember=1' : ''))
        ->assertRedirect()
        ->assertSessionHas('socialite.remember', $remember);
})->with([true, false]);

it('remembers the google login only when the user asked for it', function (bool $remember) {
    $user = User::factory()->create(['google_id' => 'google-12345', 'remember_token' => null]);
    mockGoogleUser(['getAvatar' => null]);

    $response = $this->withSession(['socialite.remember' => $remember])
        ->get('/auth/google/callback')
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertSessionMissing('socialite.remember');

    $this->assertAuthenticatedAs($user);

    $remember
        ? $response->assertCookie(Auth::guard()->getRecallerName())
        : $response->assertCookieMissing(Auth::guard()->getRecallerName());
})->with([true, false]);

it('does not remember a google login that arrives without a stored choice', function () {
    User::factory()->create(['google_id' => 'google-12345']);
    mockGoogleUser(['getAvatar' => null]);

    $this->get('/auth/google/callback')
        ->assertRedirect(route('dashboard', absolute: false))
        ->assertCookieMissing(Auth::guard()->getRecallerName());
});

it('creates a new user, downloads avatar locally, and redirects to consent interstitial', function () {
    Storage::fake('public');
    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            fakePngBytes(),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    mockGoogleUser(['getEmail' => 'test@google.com']);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('auth.google.complete'));

    $user = User::where('email', 'test@google.com')->firstOrFail();
    expect($user->google_id)->toBe('google-12345')
        ->and($user->avatar)->toStartWith('/storage/avatars/')
        ->and($user->avatar)->toEndWith('.png')
        ->and($user->terms_accepted_at)->toBeNull();

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $user->avatar));
    $this->assertAuthenticated();
});

it('creates a new user with null avatar when google download fails', function () {
    Storage::fake('public');
    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response('', 429),
    ]);

    mockGoogleUser(['getEmail' => 'ratelimited@google.com']);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('auth.google.complete'));

    $this->assertDatabaseHas('users', [
        'email' => 'ratelimited@google.com',
        'avatar' => null,
    ]);
});

it('links existing native account and downloads google avatar locally', function () {
    Storage::fake('public');
    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            fakePngBytes(),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    $user = User::factory()->create([
        'email' => 'existing@test.com',
        'google_id' => null,
        'avatar' => null,
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);

    mockGoogleUser([
        'getId' => 'google-67890',
        'getEmail' => 'existing@test.com',
    ]);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();
    expect($user->google_id)->toBe('google-67890')
        ->and($user->avatar)->toStartWith('/storage/avatars/');

    $this->assertAuthenticatedAs($user);
});

it('preserves user-uploaded local avatar when linking google', function () {
    Storage::fake('public');
    Http::fake();

    $user = User::factory()->create([
        'email' => 'existing@test.com',
        'google_id' => null,
        'avatar' => '/storage/avatars/user-uploaded.png',
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);

    mockGoogleUser(['getEmail' => 'existing@test.com']);

    $this->get('/auth/google/callback');

    expect($user->fresh()->avatar)->toBe('/storage/avatars/user-uploaded.png');
    Http::assertNothingSent();
});

it('migrates legacy external avatar to local copy on next google login', function () {
    Storage::fake('public');
    Http::fake([
        'lh3.googleusercontent.com/*' => Http::response(
            fakePngBytes(),
            200,
            ['Content-Type' => 'image/png']
        ),
    ]);

    $user = User::factory()->create([
        'email' => 'legacy@test.com',
        'google_id' => 'google-legacy',
        'avatar' => 'https://lh3.googleusercontent.com/a/old-url.jpg',
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);

    mockGoogleUser([
        'getId' => 'google-legacy',
        'getEmail' => 'legacy@test.com',
    ]);

    $this->get('/auth/google/callback');

    $fresh = $user->fresh();
    expect($fresh->avatar)->toStartWith('/storage/avatars/')
        ->and($fresh->avatar)->not->toStartWith('http');
});

it('shows interstitial for newly created google user', function () {
    $user = User::factory()->withGoogle()->create([
        'terms_accepted_at' => null,
        'privacy_version_accepted' => null,
    ]);

    $response = $this->actingAs($user)->get(route('auth.google.complete'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('auth/google-complete')
        ->where('email', $user->email)
    );
});

it('redirects already-consented user away from interstitial', function () {
    $user = User::factory()->create([
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);

    $response = $this->actingAs($user)->get(route('auth.google.complete'));

    $response->assertRedirect(route('dashboard', absolute: false));
});

it('persists consent from interstitial', function () {
    $user = User::factory()->withGoogle()->create([
        'terms_accepted_at' => null,
        'privacy_version_accepted' => null,
    ]);

    $response = $this->actingAs($user)->post(route('auth.google.complete.store'), [
        'accept_terms' => true,
        'confirm_age' => true,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();
    expect($user->terms_accepted_at)->not->toBeNull();
    expect($user->privacy_version_accepted)->toBe(config('vout.legal.current_privacy_version'));
});

it('rejects interstitial submission without terms', function () {
    $user = User::factory()->withGoogle()->create([
        'terms_accepted_at' => null,
        'privacy_version_accepted' => null,
    ]);

    $response = $this->actingAs($user)
        ->from(route('auth.google.complete'))
        ->post(route('auth.google.complete.store'), [
            'accept_terms' => false,
            'confirm_age' => true,
        ]);

    $response->assertRedirect(route('auth.google.complete'));
    $response->assertSessionHasErrors('accept_terms');

    $user->refresh();
    expect($user->terms_accepted_at)->toBeNull();
});

it('cancel deletes the unconsented user and logs them out', function () {
    $user = User::factory()->withGoogle()->create([
        'terms_accepted_at' => null,
        'privacy_version_accepted' => null,
    ]);
    $userId = $user->id;

    $response = $this->actingAs($user)->post(route('auth.google.cancel'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
    expect(User::find($userId))->toBeNull();
});

it('cancel does not delete an already-consented user', function () {
    $user = User::factory()->create([
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);
    $userId = $user->id;

    $this->actingAs($user)->post(route('auth.google.cancel'));

    expect(User::find($userId))->not->toBeNull();
});

it('linking google to an unconfirmed account confirms the email and drops the previous password', function () {
    $squatter = User::factory()->unverified()->create([
        'email' => 'victim@test.com',
        'google_id' => null,
        'avatar' => '/storage/avatars/squatter.png',
        'password' => 'squatter-password',
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);

    mockGoogleUser(['getId' => 'google-victim', 'getEmail' => 'victim@test.com']);

    $this->get('/auth/google/callback')
        ->assertRedirect(route('dashboard', absolute: false));

    $squatter->refresh();
    expect($squatter->google_id)->toBe('google-victim')
        ->and($squatter->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('squatter-password', $squatter->password))->toBeFalse();

    $this->assertAuthenticatedAs($squatter);
});

it('linking google to a confirmed account keeps its password', function () {
    $user = User::factory()->create([
        'email' => 'owner@test.com',
        'google_id' => null,
        'avatar' => '/storage/avatars/owner.png',
        'password' => 'owner-password',
        'terms_accepted_at' => now(),
        'privacy_version_accepted' => '1.0.0',
    ]);
    $verifiedAt = $user->email_verified_at;

    mockGoogleUser(['getId' => 'google-owner', 'getEmail' => 'owner@test.com']);

    $this->get('/auth/google/callback');

    $user->refresh();
    expect(Hash::check('owner-password', $user->password))->toBeTrue()
        ->and($user->email_verified_at->equalTo($verifiedAt))->toBeTrue();
});

it('does not create an account when google has not confirmed the email', function () {
    mockGoogleUser(['getEmail' => 'unconfirmed@example.com'], emailVerified: false);

    $this->get('/auth/google/callback')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::where('email', 'unconfirmed@example.com')->exists())->toBeFalse();
});

it('does not link an existing account when google has not confirmed the email', function () {
    $user = User::factory()->unverified()->create(['email' => 'test@google.com', 'google_id' => null]);
    mockGoogleUser(emailVerified: false);

    $this->get('/auth/google/callback')->assertRedirect(route('login'));

    $this->assertGuest();
    expect($user->fresh()->google_id)->toBeNull()
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('still logs in an already linked account', function () {
    $user = User::factory()->create(['google_id' => 'google-12345']);
    mockGoogleUser(['getAvatar' => null], emailVerified: false);

    $this->get('/auth/google/callback')->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});
