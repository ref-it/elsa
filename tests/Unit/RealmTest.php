<?php

use App\Auth\Realm;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

uses(TestCase::class);

it('keeps guard, provider and table apart', function (): void {
    $guards = collect(Realm::cases())->map(fn (Realm $realm): string => $realm->guard());
    $models = collect(Realm::cases())->map(fn (Realm $realm): string => $realm->model());

    expect($guards->unique())->toHaveCount(count(Realm::cases()))
        ->and($models->unique())->toHaveCount(count(Realm::cases()));

    foreach (Realm::cases() as $realm) {
        $provider = config('auth.guards.'.$realm->guard().'.provider');

        expect($provider)->not->toBeNull()
            ->and(config('auth.providers.'.$provider.'.model'))->toBe($realm->model());
    }
});

it('gives every realm an identity provider of its own', function (): void {
    $drivers = collect(Realm::cases())->map(fn (Realm $realm): string => $realm->driver());

    expect($drivers->unique())->toHaveCount(count(Realm::cases()));

    foreach (Realm::cases() as $realm) {
        expect(config('oidc.connections.'.$realm->connection()))->toBeArray()
            ->toHaveKeys(['client_id', 'client_secret', 'redirect', 'base_url']);
    }
});

it('sends each realm to its own login and logout', function (Realm $realm): void {
    expect($realm->loginUrl())->toContain('/auth/'.$realm->value.'/login')
        ->and($realm->logoutUrl())->toContain('/auth/'.$realm->value.'/logout');
})->with(Realm::cases());

it('reports nobody as signed in without a session', function (): void {
    expect(Realm::current())->toBeNull()
        ->and(Realm::currentUser())->toBeNull();
});

/*
 * The whole point of the split: the student provider must not be able to mint
 * an administrator by putting the admin group into its groups claim.
 */
it('refuses a student the admin gates whatever groups it claims', function (string $ability): void {
    $groups = json_encode([config('app.group_admin'), config('app.group_election_commission')]);

    expect(Gate::forUser(new Student(['groups' => $groups]))->allows($ability))->toBeFalse()
        ->and(Gate::forUser(new User(['groups' => $groups]))->allows($ability))->toBeTrue();
})->with(['admin', 'election-commission']);

it('reads a missing or malformed groups claim as no groups', function (?string $groups): void {
    expect(Gate::forUser(new User(['groups' => $groups]))->allows('admin'))->toBeFalse();
})->with([
    'null' => null,
    'empty string' => '',
    'not json' => 'ldap-groups',
    'json, but not a list' => '{"admin":true}',
]);
