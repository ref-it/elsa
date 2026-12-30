<?php

namespace App\Livewire\Admin\Questions;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class QuestionsAdd extends Component
{
    public ?string $election = '';

    public ?string $committee = '';

    /** @var array<int, string|null> */
    public array $questionsDE = [''];

    /** @var array<int, string|null> */
    public array $questionsEN = [''];

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.questions.questions-add', [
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

        AuditLog::insert('questions', [
            'election' => $this->election,
            'committee' => $this->committee,
            'questions' => json_encode($questions),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/questions', navigate: true);
    }
}
