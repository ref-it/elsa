<?php

namespace App\Livewire\Candidacy;

use App\Auth\Realm;
use App\Mail\CandidacyReceived;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.form')]
class Candidacy extends Component
{
    #[Locked]
    public int $electionID;

    #[Locked]
    public string $lastname;

    #[Locked]
    public string $firstname;

    #[Locked]
    public string $email;

    public ?int $faculty = null;

    public ?int $course = null;

    public ?int $committee = null;

    public ?int $list = null;

    public function mount(int $election): void
    {
        $this->electionID = $election;

        $this->ensureCandidacyIsOpen();
    }

    /**
     * A list belongs to one committee, so a new committee voids the choice.
     */
    public function updatedCommittee(): void
    {
        $this->list = null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'faculty' => ['required', Rule::exists('faculties', 'id')->where('active', true)],
            'course' => ['required', Rule::exists('courses', 'id')->where('active', true)],
            'committee' => [
                'required',
                Rule::exists('committees', 'id')->where(
                    fn ($query) => $query->whereJsonContains('elections', $this->electionID)
                ),
            ],
            'list' => [
                'nullable',
                Rule::exists('lists', 'id')
                    ->where('election', $this->electionID)
                    ->where('committee', $this->committee),
            ],
        ];
    }

    /**
     * Candidacies are accepted only between candidacy_begin and candidacy_end
     * of the election. Checked on mount and again on save, so that a form
     * left open past the deadline cannot be submitted.
     */
    protected function ensureCandidacyIsOpen(): void
    {
        $election = DB::table('elections')->where('id', $this->electionID)->firstOrFail();

        $now = date('Y-m-d H:i:s');
        if (! ($now > $election->candidacy_begin && $now < $election->candidacy_end)) {
            abort(403);
        }
    }

    public function render(): View
    {
        $user = Realm::Student->user() ?? abort(403);

        $this->firstname = $user->firstname;
        $this->lastname = $user->lastname;
        $this->email = $user->email;

        $committees = DB::table('committees')
            ->select('id', 'name')
            ->whereJsonContains('elections', $this->electionID)
            ->orderBy('id', 'asc')
            ->get();

        $lists = DB::table('lists')
            ->where('election', $this->electionID)
            ->where('committee', $this->committee)
            ->orderBy('id')
            ->get();

        if (count($lists) == 0) {
            $this->list = null;
        }

        $faculties = DB::table('faculties')->where('active', true)->orderBy('id')->get();
        $courses = DB::table('courses')->where('active', true)->orderBy('id')->get();

        $elections = DB::table('elections')
            ->select('id', 'name')
            ->where('public', true)
            ->orderByDesc('id')
            ->get();

        $election = DB::table('elections')->where('id', $this->electionID)->firstOrFail();

        return view('livewire.candidacy.candidacy', [
            'election' => $election,
            'elections' => $elections,
            'electionID' => $this->electionID,
            'faculties' => $faculties,
            'courses' => $courses,
            'committees' => $committees,
            'lists' => $lists,
        ]);
    }

    public function save(): void
    {
        $this->ensureCandidacyIsOpen();

        $this->validate();

        $student = Realm::Student->student() ?? abort(403);
        $student->claimCandidacies();

        $now = now();

        // One candidacy per person and committee in an election: submitting
        // again updates the studies and the list instead of adding a
        // duplicate. Approval, answers and picture are left as they are.
        $match = [
            'election' => $this->electionID,
            'committee' => $this->committee,
            'student_id' => $student->id,
        ];

        $values = [
            'email' => $this->email,
            'lastname' => $this->lastname,
            'firstname' => $this->firstname,
            'course' => $this->course,
            'faculty' => $this->faculty,
            'list' => $this->list,
            'updated_at' => $now,
        ];

        if (DB::table('candidates')->where($match)->exists()) {
            DB::table('candidates')->where($match)->update($values);
        } else {
            DB::table('candidates')->insert($match + $values + [
                'resigned' => false,
                'approved' => false,
                'candidacy_received' => $now,
                'created_at' => $now,
            ]);
        }

        Flux::toast(variant: 'success', text: __('candidacy.candidacySubmitted'));

        Mail::to($this->email)->send(new CandidacyReceived($this->electionID));
    }
}
