<?php

namespace App\Livewire\Candidacy;

use App\Auth\Realm;
use App\Rules\RichTextMax;
use App\Support\CandidatePicture;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use stdClass;

#[Layout('layouts.form')]
class CandidacyEdit extends Component
{
    #[Locked]
    public int $id;

    #[Locked]
    public int $electionID;

    public string $firstname;

    public string $lastname;

    public string $email;

    public int $faculty;

    public int $course;

    public int $election;

    public int $committee;

    public ?int $list = null;

    /** @var array<int, string|null> */
    public array $answersDE = [];

    /** @var array<int, string|null> */
    public array $answersEN = [];

    public ?int $votes;

    public bool $resigned;

    public ?string $pictureUrl = null;

    /** The cropped picture as a JPEG data URI, set by the cropper in app.js. */
    public ?string $imageCropped = null;

    public function mount(int $id, int $election): void
    {
        $this->id = $id;
        $this->electionID = $election;

        $candidate = $this->authorizeEdit();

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
            $questions = DB::table('questions')
                ->select('questions')
                ->where('election', $this->election)
                ->where('committee', $this->committee)
                ->firstOrFail();

            for ($i = 0; $i < count(json_decode($questions->questions)[0]); $i++) {
                array_push($this->answersDE, '');
                array_push($this->answersEN, '');
            }
        }

        $this->votes = $candidate->votes;
        $this->resigned = $candidate->resigned;
        if ($candidate->picture) {
            $this->pictureUrl = CandidatePicture::temporaryUrl($candidate->picture);
        }
    }

    /**
     * A candidacy may be edited only by the person behind it, and only between
     * candidacy_edit_begin and candidacy_edit_end of the election. Checked on
     * mount and again by every action, so that a form left open past the
     * deadline cannot be submitted.
     */
    protected function authorizeEdit(): stdClass
    {
        $student = Realm::Student->student() ?? abort(403);
        $student->claimCandidacies();

        $candidate = DB::table('candidates')->where('id', $this->id)->firstOrFail();

        // The URL names the election; a candidacy from another one is not here.
        abort_if($candidate->election != $this->electionID, 404);

        $candidateElection = DB::table('elections')->where('id', $candidate->election)->firstOrFail();

        $now = date('Y-m-d H:i:s');
        if (! ($now > $candidateElection->candidacy_edit_begin && $now < $candidateElection->candidacy_edit_end)) {
            abort(403);
        }

        if ($candidate->student_id !== $student->id) {
            abort(403);
        }

        return $candidate;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'answersDE' => 'array',
            'answersDE.*' => ['nullable', 'string', new RichTextMax(5000)],
            'answersEN' => 'array',
            'answersEN.*' => ['nullable', 'string', new RichTextMax(5000)],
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

        $questions = DB::table('questions')
            ->select('questions')
            ->where('election', $this->election)
            ->where('committee', $this->committee)
            ->firstOrFail();

        return view('livewire.candidacy.candidacy-edit', [
            'faculties' => $faculties,
            'courses' => $courses,
            'elections' => $elections,
            'committees' => $committees,
            'lists' => $lists,
            'questions' => json_decode($questions->questions),
            'pictureUrl' => $this->pictureUrl,
        ]);
    }

    public function save(): void
    {
        $this->authorizeEdit();

        $this->validate();

        $answers = [];
        array_push($answers, array_map(RichText::clean(...), $this->answersDE));
        array_push($answers, array_map(RichText::clean(...), $this->answersEN));

        DB::table('candidates')->where('id', $this->id)->update([
            'answers' => json_encode($answers),
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }

    public function saveImage(): void
    {
        $this->authorizeEdit();

        $picture = CandidatePicture::store($this->imageCropped);

        if (! $picture) {
            Flux::toast(variant: 'danger', text: __('admin.invalidImage'));

            return;
        }

        $previous = DB::table('candidates')->where('id', $this->id)->value('picture');

        DB::table('candidates')->where('id', $this->id)->update([
            'picture' => $picture,
        ]);

        CandidatePicture::delete($previous);

        $this->pictureUrl = CandidatePicture::temporaryUrl($picture);

        Flux::toast(variant: 'success', text: __('admin.pictureAdded'));
    }

    public function removeImage(): void
    {
        $this->authorizeEdit();

        $picture = DB::table('candidates')->where('id', $this->id)->value('picture');

        DB::table('candidates')->where('id', $this->id)->update([
            'picture' => null,
        ]);

        CandidatePicture::delete($picture);

        $this->pictureUrl = null;

        Flux::toast(variant: 'success', text: __('admin.pictureRemoved'));
    }
}
