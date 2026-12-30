<?php

namespace App\Livewire\Public;

use App\Support\CandidatePicture;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class Candidate extends Component
{
    public function render(Request $request): View
    {
        $electionID = $request->election;
        $candidateID = $request->id;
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

        $candidate = DB::table('candidates')
            ->select('lastname', 'firstname', 'picture', 'course', 'faculty', 'list', 'election', 'committee', 'approved', 'answers')
            ->where('id', $candidateID)
            ->firstOrFail();

        if (! $candidate->approved) {
            abort(403);
        }

        if ($electionID != $candidate->election || $committeeID != $candidate->committee) {
            abort(404);
        }

        $pictureUrl = CandidatePicture::temporaryUrl($candidate->picture);

        $courseName = DB::table('courses')
            ->select('name')
            ->where('id', $candidate->course)
            ->firstOrFail();

        $facultyName = DB::table('faculties')
            ->select('name')
            ->where('id', $candidate->faculty)
            ->firstOrFail();

        $committee = DB::table('committees')
            ->select('name', 'lists')
            ->where('id', $committeeID)
            ->firstOrFail();

        // The list may have been deleted since; the page then shows none.
        $listName = $candidate->list
            ? DB::table('lists')->select('name')->where('id', $candidate->list)->first()
            : null;

        // Questions are optional: without them there is nothing to answer.
        $questionsDB = DB::table('questions')
            ->select('questions')
            ->where('election', $electionID)
            ->where('committee', $candidate->committee)
            ->first();

        $questions = json_decode($questionsDB->questions ?? '', true);
        if (! is_array($questions)) {
            $questions = [[], []];
        }

        $answers = json_decode($candidate->answers ?? '', true);
        if (! is_array($answers)) {
            $answers = [[], []];
        }

        return view('livewire.public.candidate', [
            'electionID' => $electionID,
            'electionName' => json_decode($election->name),
            'committeeID' => $committeeID,
            'committeeName' => json_decode($committee->name, true),
            'candidate' => $candidate,
            'pictureUrl' => $pictureUrl,
            'courseName' => json_decode($courseName->name, true),
            'facultyName' => json_decode($facultyName->name, true),
            'listName' => $listName,
            'committeeHasLists' => $committee->lists,
            'questions' => $questions,
            'answers' => $answers,
            'candidatesExist' => $election->candidates_exist,
            'allVotesCounted' => $election->all_votes_counted,
        ]);
    }
}
