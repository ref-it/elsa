<?php

namespace App\Livewire\Public\Legal;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.legal')]
class Accessibility extends Component
{
    public function render(): View
    {
        $legalTexts = DB::table('legal_texts')->select('accessibility')->where('id', 1)->firstOrFail();

        return view('livewire.public.legal.accessibility', [
            'accessibility' => json_decode($legalTexts->accessibility),
        ]);
    }
}
