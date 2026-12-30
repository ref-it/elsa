<?php

namespace App\Livewire\Candidacy;

use App\Auth\Realm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.form')]
class CandidacyMy extends Component
{
    #[Locked]
    public int $electionID;

    public function mount(int $election): void
    {
        $this->electionID = $election;
    }

    public function render(): View
    {
        $user = Realm::Student->user() ?? abort(403);

        $now = date('Y-m-d H:i:s');
        $candidacies = DB::table('candidates')
            ->join('elections', 'candidates.election', '=', 'elections.id')
            ->join('committees', 'candidates.committee', '=', 'committees.id')
            ->select(
                'candidates.id',
                'elections.name as election_name',
                'committees.name as committee_name',
                'elections.candidacy_edit_begin',
                'elections.candidacy_edit_end',
                'candidates.approved'
            )
            ->where('email', $user->email)
            ->where('elections.candidacy_edit_begin', '<', $now)
            ->where('elections.candidacy_edit_end', '>', $now)
            ->get();

        return view('livewire.candidacy.candidacy-my', [
            'candidacies' => $candidacies,
        ]);
    }
}
