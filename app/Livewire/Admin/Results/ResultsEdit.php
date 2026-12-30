<?php

namespace App\Livewire\Admin\Results;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class ResultsEdit extends Component
{
    #[Locked]
    public int $id;

    public ?int $election = null;

    public ?int $committee = null;

    public ?int $eligibleVoters = null;

    public ?int $ballotsCast = null;

    public ?int $ballotsInvalid = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'election' => 'required|integer|exists:elections,id',
            'committee' => 'required|integer|exists:committees,id',
            'eligibleVoters' => 'required|integer|min:0',
            'ballotsCast' => 'required|integer|min:0|lte:eligibleVoters',
            'ballotsInvalid' => 'required|integer|min:0|lte:ballotsCast',
        ];
    }

    public function mount(int $id): void
    {
        $this->id = $id;

        $results = DB::table('results')->where('id', $this->id)->firstOrFail();
        $this->election = $results->election;
        $this->committee = $results->committee;
        $this->eligibleVoters = $results->eligible_voters;
        $this->ballotsCast = $results->ballots_cast;
        $this->ballotsInvalid = $results->ballots_invalid;
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.results.results-edit', [
            'elections' => $elections,
            'committees' => $committees,
        ]);
    }

    public function save(): void
    {
        $this->validate();

        AuditLog::update('results', $this->id, [
            'election' => $this->election,
            'committee' => $this->committee,
            'eligible_voters' => $this->eligibleVoters,
            'ballots_cast' => $this->ballotsCast,
            'ballots_invalid' => $this->ballotsInvalid,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
