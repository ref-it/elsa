<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ElectionsController extends Controller
{
    public function forwardToCurrentElection(): RedirectResponse
    {
        return redirect()->route('public-infos', ['election' => $this->latestElectionID()]);
    }

    public function forwardToCurrentCandidacy(): RedirectResponse
    {
        return redirect()->route('candidacy', ['election' => $this->latestElectionID()]);
    }

    private function latestElectionID(): int
    {
        $id = DB::table('elections')->max('id');

        abort_if($id === null, 404);

        return (int) $id;
    }
}
