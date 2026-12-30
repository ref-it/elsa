<?php

namespace App\Livewire\Dropdown;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ElectionSwitch extends Component
{
    public function render(Request $request): View
    {
        $elections = DB::table('elections')
            ->select('id', 'name')
            ->where('public', true)
            ->orderByDesc('id')
            ->get();

        return view('livewire.dropdown.election-switch', [
            'elections' => $elections,
            'electionID' => $request->election,
        ]);
    }

    public function switchElection(string $election): RedirectResponse
    {
        return redirect()->route('public-infos', ['election' => $election]);
    }
}
