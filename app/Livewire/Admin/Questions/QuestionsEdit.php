<?php

namespace App\Livewire\Admin\Questions;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class QuestionsEdit extends Component
{
    #[Locked]
    public int $id;

    public ?int $election = null;

    public ?int $committee = null;

    /** @var array<int, string|null> */
    public array $questionsDE = [];

    /** @var array<int, string|null> */
    public array $questionsEN = [];

    public function mount(int $id): void
    {
        $this->id = $id;

        $questions = DB::table('questions')
            ->select('questions', 'election', 'committee')
            ->where('id', $this->id)
            ->firstOrFail();

        $this->election = $questions->election;
        $this->committee = $questions->committee;

        if ($questions->questions) {
            $this->questionsDE = json_decode($questions->questions)[0];
            $this->questionsEN = json_decode($questions->questions)[1];
        }
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.questions.questions-edit', [
            'elections' => $elections,
            'committees' => $committees,
        ]);
    }

    public function addQuestion(): void
    {
        array_push($this->questionsDE, '');
        array_push($this->questionsEN, '');
    }

    public function removeQuestion(int $index): void
    {
        array_splice($this->questionsDE, $index, 1);
        array_splice($this->questionsEN, $index, 1);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'election' => 'required|integer|exists:elections,id',
            'committee' => 'required|integer|exists:committees,id',
            'questionsDE' => 'array',
            'questionsDE.*' => 'nullable|string|max:1000',
            'questionsEN' => 'array',
            'questionsEN.*' => 'nullable|string|max:1000',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $questions = [];
        array_push($questions, $this->questionsDE);
        array_push($questions, $this->questionsEN);

        AuditLog::update('questions', $this->id, [
            'questions' => json_encode($questions),
            'election' => $this->election,
            'committee' => $this->committee,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
