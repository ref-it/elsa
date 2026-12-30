<?php

use App\Auth\Realm;
use App\Models\User;

it('sends a visitor to the login of the realm they were headed for', function (string $route, array $parameters, Realm $realm): void {
    $this->get(route($route, $parameters))
        ->assertRedirect($realm->loginUrl());
})->with([
    'administration' => ['admin-elections-index', [], Realm::Admin],
    'candidacy' => ['candidacy', ['election' => 1], Realm::Student],
    'own candidacies' => ['candidacy-my', ['election' => 1], Realm::Student],
]);

it('keeps an admin session out of the candidacy pages', function (): void {
    $this->actingAs(adminUser())
        ->get(route('candidacy', ['election' => 1]))
        ->assertRedirect(Realm::Student->loginUrl());
});

it('keeps a student session out of the administration', function (): void {
    $this->actingAs(studentUser(), Realm::Student->guard())
        ->get(route('admin-elections-index'))
        ->assertRedirect(Realm::Admin->loginUrl());
});

/*
 * The two guards read different keys out of the session, so neither login can
 * stand in for the other - not even for an account that claims the admin
 * group, which the gates refuse on the grounds of the model alone.
 */
it('does not let one realm authenticate the other guard', function (): void {
    $this->actingAs(studentUser(), Realm::Student->guard());

    expect(Realm::Student->check())->toBeTrue()
        ->and(Realm::Admin->check())->toBeFalse()
        ->and(Realm::current())->toBe(Realm::Student);
});

it('keeps the two tables apart', function (): void {
    $admin = adminUser();
    $student = studentUser();

    expect($admin->getTable())->toBe('users')
        ->and($student->getTable())->toBe('students')
        ->and(User::where('email', $student->email)->exists())->toBeFalse();
});

it('knows no realm beyond the two', function (): void {
    $this->get('/auth/supervisor/login')->assertNotFound();
});
