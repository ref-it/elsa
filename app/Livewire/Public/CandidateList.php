<?php

namespace App\Livewire\Public;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class CandidateList extends Component
{
    /**
     * Once all votes are counted, the results replace the candidate list.
     */
    public function mount(int $election, int $committee): void
    {
        $allVotesCounted = DB::table('elections')->where('id', $election)->value('all_votes_counted');

        if ($allVotesCounted) {
            $this->redirectRoute('public-results', [
                'election' => $election,
                'committee' => $committee,
            ]);
        }
    }

    public function render(Request $request): View
    {
        $electionID = $request->election;
        $committeeID = $request->committee;

        $election = DB::table('elections')
            ->select('name', 'public', 'candidates_exist', 'all_votes_counted')
            ->where('id', $electionID)
            ->firstOrFail();

        if (! $election->public) {
            abort(403);
        }

        // Until they are published, the candidates are not here - the sidebar
        // hiding the link does not keep anyone from the address.
        abort_unless($election->candidates_exist || $election->all_votes_counted, 404);

        $committee = DB::table('committees')
            ->select('name', 'lists', 'seats', 'seats_deputy')
            ->where('id', $committeeID)
            ->firstOrFail();

        $lists = DB::table('lists')
            ->select('id', 'name', 'seats', 'seats_deputy')
            ->where('committee', $committeeID)
            ->where('election', $electionID)
            ->orderBy('id')
            ->get();

        $candidates = DB::table('candidates')
            ->join('courses', 'candidates.course', '=', 'courses.id')
            ->select('candidates.id', 'candidates.lastname', 'candidates.firstname', 'candidates.list', 'courses.name')
            ->where('candidates.election', $electionID)
            ->where('candidates.committee', $committeeID)
            ->where('candidates.approved', true)
            ->orderBy('candidates.lastname', 'asc')
            ->get();

        return view('livewire.public.candidate-list', [
            'electionID' => $electionID,
            'electionName' => json_decode($election->name),
            'committeeID' => $committeeID,
            'candidates' => $candidates,
            'lists' => $lists,
            'committee' => $committee,
        ]);
    }
}
