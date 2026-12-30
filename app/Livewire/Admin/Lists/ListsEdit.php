<?php

namespace App\Livewire\Admin\Lists;

use App\Support\AuditLog;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class ListsEdit extends Component
{
    #[Locked]
    public int $id;

    public string $nameDE;

    public string $nameEN;

    public string $infotextDE;

    public string $infotextEN;

    public ?int $election = null;

    public ?int $committee = null;

    public ?int $seats = null;

    public ?int $seatsDeputy = null;

    public function mount(int $id): void
    {
        $this->id = $id;

        $list = DB::table('lists')->where('id', $this->id)->firstOrFail();
        $this->nameDE = json_decode($list->name)[0];
        $this->nameEN = json_decode($list->name)[1];
        $this->infotextDE = json_decode($list->description)[0];
        $this->infotextEN = json_decode($list->description)[1];
        $this->election = $list->election;
        $this->committee = $list->committee;
        $this->seats = $list->seats;
        $this->seatsDeputy = $list->seats_deputy;
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.lists.lists-edit', [
            'elections' => $elections,
            'committees' => $committees,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'election' => 'required|integer|exists:elections,id',
            'committee' => 'required|integer|exists:committees,id',
            'nameDE' => 'required|string|max:255',
            'nameEN' => 'required|string|max:255',
            'infotextDE' => 'nullable|string',
            'infotextEN' => 'nullable|string',
            'seats' => 'nullable|integer|min:0',
            'seatsDeputy' => 'nullable|integer|min:0',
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

        AuditLog::update('lists', $this->id, [
            'name' => json_encode($name),
            'description' => json_encode($infotext),
            'election' => $this->election,
            'committee' => $this->committee,
            'seats' => $this->seats,
            'seats_deputy' => $this->seatsDeputy,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
