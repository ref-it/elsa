<?php

namespace App\Livewire\Admin\Results;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ResultsIndex extends Component
{
    use WithPagination;

    public ?string $election = '';

    public ?string $committee = '';

    public function render(): View
    {
        $query = DB::table('results')
            ->join('elections', 'results.election', '=', 'elections.id')
            ->join('committees', 'results.committee', '=', 'committees.id')
            ->select('results.id', 'elections.name as election', 'committees.name as committee');

        if ($this->election != '') {
            $query->where('election', $this->election);
        }
        if ($this->committee != '') {
            $query->where('committee', $this->committee);
        }
        $results = $query->orderBy('results.id')->paginate(10);

        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.results.results-index', [
            'elections' => $elections,
            'committees' => $committees,
            'results' => $results,
        ]);
    }
}
