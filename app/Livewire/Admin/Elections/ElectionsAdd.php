<?php

namespace App\Livewire\Admin\Elections;

use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ElectionsAdd extends Component
{
    public string $nameDE = '';

    public string $nameEN = '';

    public string $infotextDE = '';

    public string $infotextEN = '';

    public bool $public = true;

    public bool $candidatesExist = false;

    public bool $allVotesCounted = false;

    public ?string $candidacyBegin = null;

    public ?string $candidacyEnd = null;

    public ?string $candidacyEditBegin = null;

    public ?string $candidacyEditEnd = null;

    public function render(): View
    {
        return view('livewire.admin.elections.elections-add');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nameDE' => 'required|string|max:255',
            'nameEN' => 'required|string|max:255',
            'infotextDE' => 'nullable|string|max:10000',
            'infotextEN' => 'nullable|string|max:10000',
            'public' => 'boolean',
            'candidatesExist' => 'boolean',
            'allVotesCounted' => 'boolean',
            'candidacyBegin' => 'nullable|date',
            'candidacyEnd' => 'nullable|date|after_or_equal:candidacyBegin',
            'candidacyEditBegin' => 'nullable|date',
            'candidacyEditEnd' => 'nullable|date|after_or_equal:candidacyEditBegin',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $name = [];
        array_push($name, $this->nameDE);
        array_push($name, $this->nameEN);

        $infotext = [];
        array_push($infotext, $this->infotextDE);
        array_push($infotext, $this->infotextEN);

        DB::table('elections')->insert([
            'name' => json_encode($name),
            'infotext' => json_encode($infotext),
            'public' => $this->public,
            'candidates_exist' => $this->candidatesExist,
            'all_votes_counted' => $this->allVotesCounted,
            'candidacy_begin' => $this->candidacyBegin ?: null,
            'candidacy_end' => $this->candidacyEnd ?: null,
            'candidacy_edit_begin' => $this->candidacyEditBegin ?: null,
            'candidacy_edit_end' => $this->candidacyEditEnd ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/elections', navigate: true);
    }
}
