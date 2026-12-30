<?php

namespace App\Livewire\Public;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class Results extends Component
{
    public function render(Request $request): View
    {
        $election = DB::table('elections')
            ->select('name', 'public', 'all_votes_counted')
            ->where('id', $request->election)
            ->firstOrFail();

        if (! $election->public) {
            abort(403);
        }

        // Results are published only once every vote has been counted.
        if (! $election->all_votes_counted) {
            abort(404);
        }

        $committee = DB::table('committees')
            ->select('name', 'lists', 'seats', 'seats_deputy')
            ->where('id', $request->committee)
            ->firstOrFail();

        $lists = DB::table('lists')
            ->select('id', 'name', 'seats', 'seats_deputy')
            ->where('committee', $request->committee)
            ->where('election', $request->election)
            ->orderBy('id')
            ->get();

        $candidates = DB::table('candidates')
            ->join('courses', 'candidates.course', '=', 'courses.id')
            ->select('candidates.id', 'candidates.lastname', 'candidates.firstname', 'candidates.list', 'candidates.votes', 'candidates.resigned', 'courses.name')
            ->where('candidates.election', $request->election)
            ->where('candidates.committee', $request->committee)
            ->where('candidates.approved', true)
            // PostgreSQL would put those without a count first.
            ->orderByRaw('candidates.votes IS NULL')
            ->orderBy('candidates.votes', 'desc')
            ->orderBy('candidates.id')
            ->get();

        $results = DB::table('results')
            ->select('eligible_voters', 'ballots_cast', 'ballots_invalid')
            ->where('election', $request->election)
            ->where('committee', $request->committee)
            ->firstOrFail();

        return view('livewire.public.results', [
            'electionID' => $request->election,
            'electionName' => json_decode($election->name),
            'committeeID' => $request->committee,
            'candidates' => $candidates,
            'results' => $results,
            'validBallots' => $results->ballots_cast - $results->ballots_invalid,
            'lists' => $lists,
            'committee' => $committee,
        ]);
    }
}
