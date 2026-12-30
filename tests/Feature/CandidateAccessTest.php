<?php

use App\Auth\Realm;
use App\Livewire\Candidacy\CandidacyEdit;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $name = json_encode(['DE', 'EN']);

    DB::table('elections')->insert([
        'id' => 1,
        'name' => $name,
        'infotext' => $name,
        'public' => true,
        'candidates_exist' => false,
        'all_votes_counted' => false,
        'candidacy_begin' => now()->subDays(3),
        'candidacy_end' => now()->subDays(2),
        'candidacy_edit_begin' => now()->subDay(),
        'candidacy_edit_end' => now()->addHour(),
    ]);

    DB::table('committees')->insert([
        'id' => 1,
        'name' => $name,
        'description' => $name,
        'seats' => 5,
        'seats_deputy' => 5,
        'elections' => json_encode([1]),
        'lists' => false,
        'lists_quoted' => false,
        'active' => true,
        'priority' => 1,
    ]);

    foreach (['faculties', 'courses'] as $table) {
        DB::table($table)->insert(['id' => 1, 'name' => $name, 'elections' => json_encode([1]), 'active' => true]);
    }

    DB::table('questions')->insert([
        'election' => 1,
        'committee' => 1,
        'questions' => json_encode([['Frage'], ['Question']]),
    ]);

    DB::table('candidates')->insert([
        'id' => 1,
        'election' => 1,
        'committee' => 1,
        'lastname' => 'Musterperson',
        'firstname' => 'Kim',
        'email' => 'kim@example.org',
        'course' => 1,
        'faculty' => 1,
        'picture' => 'existing',
        'resigned' => false,
        'approved' => true,
    ]);

    $this->actingAs(Student::factory()->create(['email' => 'kim@example.org']), Realm::Student->guard());
});

it('saves a candidacy while editing is open', function (): void {
    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])
        ->set('answersDE.0', 'Antwort')
        ->call('save')
        ->assertOk();

    expect(DB::table('candidates')->value('answers'))->toContain('Antwort');
});

it('refuses every change from a form left open past the deadline', function (string $action): void {
    $form = Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1]);
    $before = DB::table('candidates')->first();

    // Moves the deadline rather than the clock: the check reads date(), which
    // Carbon's time travel does not reach.
    DB::table('elections')->update(['candidacy_edit_end' => now()->subMinute()]);

    $form->set('answersDE.0', 'Zu spät')->call($action)->assertForbidden();

    expect(DB::table('candidates')->first())->toEqual($before);
})->with(['save', 'saveImage', 'removeImage']);

it('refuses to edit the candidacy of somebody else', function (): void {
    DB::table('candidates')->update(['email' => 'other@example.org', 'student_id' => null]);

    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])->assertForbidden();
});

it('hides the candidates until they are published', function (string $route, array $parameters): void {
    $this->get(route($route, $parameters))->assertNotFound();

    DB::table('elections')->update(['candidates_exist' => true]);

    $this->get(route($route, $parameters))->assertOk()->assertSee('Musterperson');
})->with([
    'candidate list' => ['public-candidates', ['election' => 1, 'committee' => 1]],
    'candidate' => ['public-candidate', ['election' => 1, 'committee' => 1, 'id' => 1]],
]);

it('keeps showing a candidate once the votes are counted', function (): void {
    DB::table('elections')->update(['all_votes_counted' => true]);

    $this->get(route('public-candidate', ['election' => 1, 'committee' => 1, 'id' => 1]))
        ->assertOk()
        ->assertSee('Musterperson');
});
