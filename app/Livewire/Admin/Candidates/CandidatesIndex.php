<?php

namespace App\Livewire\Admin\Candidates;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CandidatesIndex extends Component
{
    use WithPagination;

    public string $lastname = '';

    public string $firstname = '';

    public ?string $election = null;

    public ?string $faculty = null;

    public ?string $committee = null;

    public function render(): View
    {
        $query = DB::table('candidates')
            ->join('elections', 'candidates.election', '=', 'elections.id')
            ->join('faculties', 'candidates.faculty', '=', 'faculties.id')
            ->join('committees', 'candidates.committee', '=', 'committees.id')
            ->select(
                'candidates.id',
                'candidates.lastname',
                'candidates.firstname',
                'elections.name as election',
                'faculties.name as faculty',
                'committees.name as committee',
                'candidates.approved',
            );

        if ($this->lastname != '') {
            $query->whereLike('lastname', '%'.$this->lastname.'%');
        }
        if ($this->firstname != '') {
            $query->whereLike('firstname', '%'.$this->firstname.'%');
        }
        if ($this->election != '') {
            $query->where('candidates.election', $this->election);
        }
        if ($this->faculty != '') {
            $query->where('candidates.faculty', $this->faculty);
        }
        if ($this->committee != '') {
            $query->where('candidates.committee', $this->committee);
        }

        $candidates = $query->orderBy('candidates.lastname')->orderBy('candidates.id')->paginate(10);

        $elections = DB::table('elections')->orderByDesc('id')->get();
        $faculties = DB::table('faculties')->orderBy('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.candidates.candidates-index', [
            'elections' => $elections,
            'faculties' => $faculties,
            'committees' => $committees,
            'candidates' => $candidates,
        ]);
    }
}
