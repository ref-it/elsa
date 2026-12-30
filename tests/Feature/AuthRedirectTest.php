<?php

use App\Auth\Realm;
use App\Auth\ReturnUrl;
use Illuminate\Support\Facades\Cache;

/**
 * Seeds the discovery document the OIDC provider would otherwise fetch.
 */
function fakeOidcProvider(): void
{
    // The package mirrors config/oidc.php into services.* while booting, so by
    // now that is the copy that counts.
    config(['services.'.Realm::Student->driver() => [
        'base_url' => 'https://idp.example.org',
        'client_id' => 'elsa',
        'client_secret' => 'secret',
        'redirect' => '/auth/student/callback',
    ]]);

    Cache::put('openidconnect_discovery_'.md5('https://idp.example.org/.well-known/openid-configuration'), [
        'issuer' => 'https://idp.example.org',
        'authorization_endpoint' => 'https://idp.example.org/authorize',
        'token_endpoint' => 'https://idp.example.org/token',
        'end_session_endpoint' => 'https://idp.example.org/logout',
    ]);
}

it('remembers only addresses of its own to return to', function (string $referer, string $expected): void {
    fakeOidcProvider();

    $this->get(Realm::Student->loginUrl(), ['Referer' => $referer])
        ->assertRedirectContains('https://idp.example.org/authorize')
        ->assertSessionHas('intended_url', $expected);
})->with([
    'own page' => fn (): array => [url('/1/infos?a=b'), url('/1/infos?a=b')],
    'foreign page' => fn (): array => ['https://evil.example/phish', url('/')],
    'own host as a prefix' => fn (): array => ['http://'.parse_url(url('/'), PHP_URL_HOST).'.evil.example/', url('/')],
    'own host as credentials' => fn (): array => ['http://'.parse_url(url('/'), PHP_URL_HOST).'@evil.example/', url('/')],
]);

it('does not hand a foreign address to the provider on logout', function (): void {
    fakeOidcProvider();

    $location = $this->actingAs(studentUser(), Realm::Student->guard())
        ->get(Realm::Student->logoutUrl(), ['Referer' => 'https://evil.example/phish'])
        ->assertRedirectContains('https://idp.example.org/logout')
        ->headers->get('Location');

    expect($location)->not->toContain('evil.example');
});

it('accepts its own host over either scheme', function (): void {
    $host = request()->getHttpHost();

    expect(ReturnUrl::isLocal("https://{$host}/admin"))->toBeTrue()
        ->and(ReturnUrl::isLocal("http://{$host}"))->toBeTrue()
        ->and(ReturnUrl::isLocal('//evil.example/'))->toBeFalse();
});

it('refuses a callback that this browser did not start', function (array $session, string $query): void {
    fakeOidcProvider();

    $this->withSession($session)
        ->get('/auth/student/callback?'.$query)
        ->assertStatus(419);

    expect(Realm::Student->check())->toBeFalse();
})->with([
    'no login under way' => [[], 'code=foreign&state=foreign'],
    'state missing' => [['state' => 'own'], 'code=foreign'],
    'state of another login' => [['state' => 'own'], 'code=foreign&state=foreign'],
]);
