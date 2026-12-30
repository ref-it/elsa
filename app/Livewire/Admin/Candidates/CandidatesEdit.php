<?php

namespace App\Livewire\Admin\Candidates;

use App\Support\AuditLog;
use App\Support\CandidatePicture;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class CandidatesEdit extends Component
{
    #[Locked]
    public int $id;

    public string $firstname;

    public string $lastname;

    public string $email;

    public ?int $faculty = null;

    public ?int $course = null;

    public ?int $election = null;

    public ?int $committee = null;

    public ?int $list = null;

    /** @var array<int, string|null> */
    public array $answersDE = [];

    /** @var array<int, string|null> */
    public array $answersEN = [];

    public ?int $votes = null;

    public bool $resigned;

    public ?string $candidacyReceived = null;

    public bool $approved;

    public ?string $pictureUrl = null;

    public string $imageCropped = '';

    public function mount(int $id): void
    {
        $this->id = $id;

        $candidate = DB::table('candidates')->where('id', $this->id)->firstOrFail();
        $this->firstname = $candidate->firstname;
        $this->lastname = $candidate->lastname;
        $this->email = $candidate->email;
        $this->faculty = $candidate->faculty;
        $this->course = $candidate->course;
        $this->election = $candidate->election;
        $this->committee = $candidate->committee;
        $this->list = $candidate->list;

        if ($candidate->answers != null) {
            $this->answersDE = json_decode($candidate->answers)[0];
            $this->answersEN = json_decode($candidate->answers)[1];
        } else {
            $questionsDE = $this->questions()[0] ?? [];
            $questionCount = is_array($questionsDE) ? count($questionsDE) : 0;
            for ($i = 0; $i < $questionCount; $i++) {
                array_push($this->answersDE, '');
                array_push($this->answersEN, '');
            }
        }

        $this->votes = $candidate->votes;
        $this->resigned = $candidate->resigned;
        $this->candidacyReceived = $candidate->candidacy_received;
        $this->approved = $candidate->approved;
        if ($candidate->picture) {
            $this->pictureUrl = CandidatePicture::temporaryUrl($candidate->picture);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'faculty' => 'required|integer|exists:faculties,id',
            'course' => 'required|integer|exists:courses,id',
            'election' => 'required|integer|exists:elections,id',
            'committee' => 'required|integer|exists:committees,id',
            'list' => 'nullable|integer|exists:lists,id',
            'answersDE' => 'array',
            'answersDE.*' => 'nullable|string',
            'answersEN' => 'array',
            'answersEN.*' => 'nullable|string',
            'votes' => 'nullable|integer|min:0',
            'resigned' => 'boolean',
            'candidacyReceived' => 'nullable|date',
            'approved' => 'boolean',
        ];
    }

    public function render(): View
    {
        $faculties = DB::table('faculties')->orderBy('id')->get();
        $courses = DB::table('courses')->orderBy('id')->get();
        $elections = DB::table('elections')->orderBy('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();
        $lists = DB::table('lists')
            ->where('election', $this->election)
            ->where('committee', $this->committee)
            ->orderBy('id')
            ->get();

        return view('livewire.admin.candidates.candidates-edit', [
            'faculties' => $faculties,
            'courses' => $courses,
            'elections' => $elections,
            'committees' => $committees,
            'lists' => $lists,
            'questions' => $this->questions(),
            'pictureUrl' => $this->pictureUrl,
        ]);
    }

    public function save(): void
    {
        if ($this->candidacyReceived == '') {
            $this->candidacyReceived = null;
        }

        $this->validate();

        $answers = [];
        array_push($answers, array_map(RichText::clean(...), $this->answersDE));
        array_push($answers, array_map(RichText::clean(...), $this->answersEN));

        // A different address means a different person: whoever signs in with
        // it takes the candidacy over, and the previous account loses it.
        $previousEmail = DB::table('candidates')->where('id', $this->id)->value('email');
        $owner = mb_strtolower((string) $previousEmail) === mb_strtolower($this->email) ? [] : ['student_id' => null];

        AuditLog::update('candidates', $this->id, $owner + [
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'faculty' => $this->faculty,
            'course' => $this->course,
            'election' => $this->election,
            'committee' => $this->committee,
            'list' => $this->list,
            'answers' => json_encode($answers),
            'votes' => $this->votes,
            'resigned' => $this->resigned,
            'candidacy_received' => $this->candidacyReceived,
            'approved' => $this->approved,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }

    public function saveImage(): void
    {
        $picture = CandidatePicture::store($this->imageCropped);

        if (! $picture) {
            Flux::toast(variant: 'danger', text: __('admin.invalidImage'));

            return;
        }

        $previous = DB::table('candidates')->where('id', $this->id)->value('picture');

        AuditLog::update('candidates', $this->id, [
            'picture' => $picture,
        ]);

        CandidatePicture::delete($previous);

        $this->pictureUrl = CandidatePicture::temporaryUrl($picture);

        Flux::toast(variant: 'success', text: __('admin.pictureAdded'));
    }

    public function removeImage(): void
    {
        $picture = DB::table('candidates')->where('id', $this->id)->value('picture');

        AuditLog::update('candidates', $this->id, [
            'picture' => null,
        ]);

        CandidatePicture::delete($picture);

        $this->pictureUrl = null;

        Flux::toast(variant: 'success', text: __('admin.pictureRemoved'));
    }

    /**
     * The questions configured for the selected election and committee as
     * [questionsDE, questionsEN], or two empty lists if there are none.
     *
     * @return array<mixed>
     */
    private function questions(): array
    {
        $questions = DB::table('questions')
            ->where('election', $this->election)
            ->where('committee', $this->committee)
            ->value('questions');

        $decoded = is_string($questions) ? json_decode($questions) : null;

        return is_array($decoded) ? $decoded : [[], []];
    }
}
