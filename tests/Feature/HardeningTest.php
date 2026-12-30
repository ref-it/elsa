<?php

use App\Auth\Realm;
use App\Livewire\Admin\Candidates\CandidatesAdd;
use App\Livewire\Admin\Candidates\CandidatesEdit;
use App\Livewire\Admin\Candidates\CandidatesIndex;
use App\Livewire\Admin\Results\ResultsEdit;
use App\Livewire\Candidacy\Candidacy;
use App\Livewire\Candidacy\CandidacyEdit;
use App\Livewire\Candidacy\CandidacyMy;
use App\Models\Student;
use App\Support\CandidatePicture;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use LdapRecord\Container;
use Livewire\Livewire;
use SocialiteProviders\OpenIDConnect\Provider;

beforeEach(function (): void {
    $name = json_encode(['DE', 'EN']);

    DB::table('elections')->insert([
        'id' => 1,
        'name' => $name,
        'infotext' => $name,
        'public' => true,
        'candidates_exist' => true,
        'all_votes_counted' => false,
        'candidacy_begin' => now()->subDay(),
        'candidacy_end' => now()->addDay(),
        'candidacy_edit_begin' => now()->subDay(),
        'candidacy_edit_end' => now()->addDay(),
    ]);

    DB::table('committees')->insert([
        'id' => 1,
        'name' => $name,
        'description' => $name,
        'seats' => 5,
        'seats_deputy' => 5,
        'elections' => json_encode([1]),
        'lists' => true,
        'lists_quoted' => false,
        'active' => true,
        'priority' => 1,
    ]);

    foreach (['faculties', 'courses'] as $table) {
        DB::table($table)->insert(['id' => 1, 'name' => $name, 'elections' => json_encode([1]), 'active' => true]);
    }

    DB::table('lists')->insert(['id' => 1, 'election' => 1, 'committee' => 1, 'name' => $name, 'description' => $name]);

    DB::table('questions')->insert(['election' => 1, 'committee' => 1, 'questions' => json_encode([['Frage'], ['Question']])]);

    DB::table('results')->insert([
        'id' => 1,
        'election' => 1,
        'committee' => 1,
        'eligible_voters' => 100,
        'ballots_cast' => 50,
        'ballots_invalid' => 1,
    ]);

    DB::table('candidates')->insert([
        'id' => 1,
        'election' => 1,
        'committee' => 1,
        'list' => 1,
        'lastname' => 'Musterperson',
        'firstname' => 'Kim',
        'email' => 'muller@example.org',
        'course' => 1,
        'faculty' => 1,
        'resigned' => false,
        'approved' => false,
    ]);
});

function jpegImage(): string
{
    ob_start();
    imagejpeg(imagecreatetruecolor(40, 30));

    return (string) ob_get_clean();
}

function studentWithEmail(string $email): Student
{
    return Student::factory()->create(['email' => $email]);
}

// Foreign keys

it('deletes an election together with everything belonging to it', function (): void {
    DB::table('elections')->delete();

    foreach (['candidates', 'lists', 'questions', 'results'] as $table) {
        expect(DB::table($table)->count())->toBe(0);
    }

    expect(DB::table('committees')->count())->toBe(1);
});

it('refuses to delete what candidates still refer to', function (string $table): void {
    expect(fn () => DB::table($table)->delete())->toThrow(QueryException::class);
})->with(['committees', 'courses', 'faculties']);

it('keeps the candidates of a deleted list', function (): void {
    DB::table('lists')->delete();

    expect(DB::table('candidates')->sole()->list)->toBeNull();
});

// Ownership of a candidacy

it('hands a candidacy to the account with its address once, and for good', function (): void {
    $owner = studentWithEmail('Muller@example.org');
    $this->actingAs($owner, 'student');
    Livewire::test(CandidacyMy::class, ['election' => 1])->assertSee('candidacy/1/edit');

    // The address changes hands.
    $owner->update(['email' => 'renamed@example.org']);
    $successor = studentWithEmail('muller@example.org');

    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])->assertOk();

    $this->actingAs($successor, 'student');
    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])->assertForbidden();
    Livewire::test(CandidacyMy::class, ['election' => 1])->assertDontSee('candidacy/1/edit');
});

it('does not mistake one address for another the database considers equal', function (): void {
    $this->actingAs(studentWithEmail('müller@example.org'), 'student');

    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])->assertForbidden();
});

it('updates the own candidacy when it is submitted again', function (): void {
    Mail::fake();
    $student = studentWithEmail('muller@example.org');
    $this->actingAs($student, 'student');

    Livewire::test(Candidacy::class, ['election' => 1])
        ->set('faculty', 1)->set('course', 1)->set('committee', 1)
        ->call('save')
        ->assertHasNoErrors();

    expect(DB::table('candidates')->sole()->student_id)->toBe($student->id);
});

it('releases a candidacy when the commission corrects its address', function (): void {
    $student = studentWithEmail('muller@example.org');
    $student->claimCandidacies();
    $this->actingAs(adminUser());

    $form = Livewire::test(CandidatesEdit::class, ['id' => 1])->set('approved', true)->call('save')->assertHasNoErrors();
    expect(DB::table('candidates')->value('student_id'))->toBe($student->id);

    $form->set('email', 'right@example.org')->call('save')->assertHasNoErrors();
    expect(DB::table('candidates')->value('student_id'))->toBeNull();
});

// Audit log

it('records who changed a result, and from what to what', function (): void {
    $admin = adminUser();
    $this->actingAs($admin);

    // The second save changes nothing and leaves no entry.
    Livewire::test(ResultsEdit::class, ['id' => 1])
        ->set('ballotsCast', 60)->call('save')->assertHasNoErrors()
        ->call('save');

    $entry = DB::table('audit_log')->sole();

    expect($entry->username)->toBe($admin->username)
        ->and($entry->record_table)->toBe('results')
        ->and(json_decode($entry->changes, true))->toBe(['ballots_cast' => ['old' => 50, 'new' => 60]]);
});

it('keeps personal data of candidates out of the log', function (): void {
    $this->actingAs(adminUser());

    Livewire::test(CandidatesEdit::class, ['id' => 1])
        ->set('lastname', 'Geheim')->set('votes', 7)
        ->call('save')->assertHasNoErrors();

    $changes = DB::table('audit_log')->sole()->changes;

    expect($changes)->not->toContain('Geheim')->not->toContain('Musterperson')
        ->and(json_decode($changes, true))
        ->toMatchArray(['lastname' => 'changed', 'votes' => ['old' => null, 'new' => 7]]);
});

// Pictures

it('deletes the previous picture when a new one is saved', function (): void {
    $disk = Storage::fake('local');
    $disk->put(CandidatePicture::path('old'), 'x');
    DB::table('candidates')->update(['picture' => 'old']);
    $this->actingAs(studentWithEmail('muller@example.org'), 'student');

    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])
        ->set('imageCropped', 'data:image/jpeg;base64,'.base64_encode(jpegImage()))
        ->call('saveImage');

    $picture = DB::table('candidates')->value('picture');

    expect($picture)->not->toBe('old')
        ->and($disk->files(CandidatePicture::DIRECTORY))->toBe([CandidatePicture::path($picture)]);
});

it('turns down images it should not decode', function (string $data): void {
    Storage::fake('local');

    expect(CandidatePicture::store('data:image/jpeg;base64,'.base64_encode($data)))->toBeNull();
})->with([
    'no image' => ['nonsense'],
    'another format' => [base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')],
    // Rewrites the size in the header, right after the start-of-frame marker.
    'enormous dimensions' => [preg_replace('/(\xFF\xC0\x00\x11\x08).{4}/s', "\$1\xFF\xDC\xFF\xDC", jpegImage(), 1)],
]);

it('prunes only old pictures nobody uses, and only when told to', function (): void {
    $disk = Storage::fake('local');
    DB::table('candidates')->update(['picture' => 'used']);

    foreach (['used' => 7200, 'orphan' => 7200, 'fresh' => 0] as $id => $age) {
        $disk->put(CandidatePicture::path($id), 'x');
        touch($disk->path(CandidatePicture::path($id)), time() - $age);
    }

    $this->artisan('candidates:prune-pictures')->assertSuccessful();
    expect($disk->files(CandidatePicture::DIRECTORY))->toHaveCount(3);

    $this->artisan('candidates:prune-pictures --force')->assertSuccessful();
    expect($disk->files(CandidatePicture::DIRECTORY))
        ->toEqualCanonicalizing([CandidatePicture::path('used'), CandidatePicture::path('fresh')]);
});

// Sessions and tokens

it('asks administrators to sign in again after a while', function (): void {
    $this->actingAs(adminUser());

    $this->withSession(['login_at_admin' => now()->subMinutes(119)->getTimestamp()])
        ->get(route('admin-elections-index'))->assertOk();

    $this->withSession(['login_at_admin' => now()->subMinutes(121)->getTimestamp()])
        ->get(route('admin-elections-index'))->assertRedirect(Realm::Admin->loginUrl());

    expect(Realm::Admin->check())->toBeFalse();
});

it('ends only the sessions a logout token names', function (array $claims, array $remaining): void {
    $account = studentWithEmail('a@example.org');
    $account->update(['oidc_sub' => 'subject']);
    $unlinked = studentWithEmail('b@example.org');
    $unlinked->update(['oidc_sub' => null]);

    $key = auth()->guard('student')->getName();

    foreach (['one' => [$account, 'sid-1'], 'two' => [$account, 'sid-2'], 'other' => [$unlinked, 'sid-3']] as $id => [$owner, $sid]) {
        $payload = [$key => $owner->id, Realm::Student->sidKey() => $sid];

        DB::table('sessions')->insert([
            'id' => $id,
            'payload' => base64_encode(config('session.serialization') === 'json' ? (string) json_encode($payload) : serialize($payload)),
            'last_activity' => time(),
        ]);
    }

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('verifyLogoutToken')->andReturn($claims);
    Socialite::shouldReceive('driver')->andReturn($provider);

    $this->post('/auth/student/backchannel-logout', ['logout_token' => 'x'])->assertOk();

    expect(DB::table('sessions')->orderBy('id')->pluck('id')->all())->toBe($remaining);
})->with([
    'by session' => [['sid' => 'sid-1'], ['other', 'two']],
    'by account' => [['sub' => 'subject'], ['other']],
]);

it('stores the id token encrypted', function (): void {
    $student = studentWithEmail('a@example.org');
    $student->update(['oidc_id_token' => 'plain-token']);

    expect(DB::table('students')->value('oidc_id_token'))->not->toContain('plain-token')
        ->and($student->refresh()->oidc_id_token)->toBe('plain-token');
});

// Transport

it('sends the security headers', function (): void {
    $this->get('http://localhost/1/infos')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    $this->get('https://localhost/1/infos')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

it('adds nobody and says so when the directory cannot be reached', function (): void {
    $connection = Container::getConnection('default');

    expect($connection->getConfiguration()->get('use_starttls'))->toBeTrue();

    $connection->getConfiguration()->set('hosts', ['127.0.0.1']);
    $connection->getConfiguration()->set('port', 1);
    $connection->initialize();
    $this->actingAs(adminUser());

    Livewire::test(CandidatesAdd::class)
        ->set('election', '1')->set('committee', '1')
        ->set('candidates.0.email', 'new@example.org')
        ->set('candidates.0.faculty', 1)->set('candidates.0.course', 1)
        ->call('save')
        ->assertHasNoErrors()
        ->assertNoRedirect();

    expect(DB::table('candidates')->count())->toBe(1);
});

// Formatted texts

it('cleans an answer before it is stored', function (): void {
    $this->actingAs(studentWithEmail('muller@example.org'), 'student');

    Livewire::test(CandidacyEdit::class, ['id' => 1, 'election' => 1])
        ->set('answersDE.0', '<p onclick="x()">Ja, <strong>gern</strong></p><script>x()</script>')
        ->set('answersEN.0', '<p></p>')
        ->call('save')
        ->assertHasNoErrors();

    expect(json_decode(DB::table('candidates')->value('answers'), true))
        ->toBe([['<p>Ja, <strong>gern</strong></p>'], ['']]);
});

it('converts the texts written in Markdown', function (): void {
    DB::table('elections')->update(['infotext' => json_encode(["# Titel\n\n**fett**", ''])]);
    DB::table('candidates')->update(['answers' => json_encode([['- eins', null], ['<script>x()</script>', '']])]);

    (require database_path('migrations/2026_12_30_140000_convert_markdown_to_html.php'))->up();

    expect(json_decode(DB::table('elections')->value('infotext'), true))
        ->toBe(["<h1>Titel</h1>\n<p><strong>fett</strong></p>", ''])
        ->and(json_decode(DB::table('candidates')->value('answers'), true)[0])
        ->toBe(["<ul>\n<li>eins</li>\n</ul>", null])
        ->and(DB::table('candidates')->value('answers'))->not->toContain('<script');
});

// The same on every database

it('finds candidates whatever the case', function (): void {
    $this->actingAs(adminUser());

    Livewire::test(CandidatesIndex::class)->set('lastname', 'MUSTER')->assertSee('Musterperson')
        ->set('lastname', 'nobody')->assertDontSee('Musterperson');
});

it('lists candidates without a count after those with one', function (): void {
    $row = Arr::except((array) DB::table('candidates')->first(), ['id']);
    DB::table('candidates')->delete();

    foreach (['Ohne' => null, 'Wenig' => 1, 'Viel' => 9] as $lastname => $votes) {
        DB::table('candidates')->insert(['list' => null, 'approved' => true, 'lastname' => $lastname, 'votes' => $votes] + $row);
    }

    DB::table('committees')->update(['lists' => false]);
    DB::table('elections')->update(['all_votes_counted' => true]);

    $this->get('/1/committee/1/results')->assertOk()->assertSeeInOrder(['Viel', 'Wenig', 'Ohne']);
});

it('finds nothing at an address without a valid id', function (string $path): void {
    $this->get($path)->assertNotFound();
})->with(['/abc/infos', '/99999999999999999999/infos', '/1/committee/x', '/1/committee/1/candidate/x']);
