<?php

namespace App\Livewire\Admin\Elections;

use App\Rules\RichTextMax;
use App\Support\AuditLog;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class ElectionsEdit extends Component
{
    #[Locked]
    public int $id;

    public string $nameDE;

    public string $nameEN;

    public string $infotextDE;

    public string $infotextEN;

    public bool $public;

    public bool $candidatesExist;

    public bool $allVotesCounted;

    public ?string $candidacyBegin = null;

    public ?string $candidacyEnd = null;

    public ?string $candidacyEditBegin = null;

    public ?string $candidacyEditEnd = null;

    public function mount(int $id): void
    {
        $this->id = $id;

        $election = DB::table('elections')->where('id', $this->id)->firstOrFail();
        $this->nameDE = json_decode($election->name)[0];
        $this->nameEN = json_decode($election->name)[1];
        $this->infotextDE = json_decode($election->infotext)[0];
        $this->infotextEN = json_decode($election->infotext)[1];
        $this->public = $election->public;
        $this->candidatesExist = $election->candidates_exist;
        $this->allVotesCounted = $election->all_votes_counted;
        $this->candidacyBegin = $election->candidacy_begin;
        $this->candidacyEnd = $election->candidacy_end;
        $this->candidacyEditBegin = $election->candidacy_edit_begin;
        $this->candidacyEditEnd = $election->candidacy_edit_end;
    }

    public function render(): View
    {
        return view('livewire.admin.elections.elections-edit');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nameDE' => 'required|string|max:255',
            'nameEN' => 'required|string|max:255',
            'infotextDE' => ['nullable', 'string', new RichTextMax(10000)],
            'infotextEN' => ['nullable', 'string', new RichTextMax(10000)],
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
        array_push($infotext, RichText::clean($this->infotextDE));
        array_push($infotext, RichText::clean($this->infotextEN));

        AuditLog::update('elections', $this->id, [
            'name' => json_encode($name),
            'infotext' => json_encode($infotext),
            'public' => $this->public,
            'candidates_exist' => $this->candidatesExist,
            'all_votes_counted' => $this->allVotesCounted,
            'candidacy_begin' => $this->candidacyBegin ?: null,
            'candidacy_end' => $this->candidacyEnd ?: null,
            'candidacy_edit_begin' => $this->candidacyEditBegin ?: null,
            'candidacy_edit_end' => $this->candidacyEditEnd ?: null,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
