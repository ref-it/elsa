<?php

namespace App\Livewire\Admin\Committees;

use App\Support\AuditLog;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class CommitteesEdit extends Component
{
    #[Locked]
    public int $id;

    public string $nameDE;

    public string $nameEN;

    public string $infotextDE;

    public string $infotextEN;

    public ?int $seats = null;

    public ?int $seatsDeputy = null;

    /** @var array<int, int|string> */
    public array $committeeElections;

    public bool $lists;

    public bool $listsQuoted;

    public bool $active;

    public ?int $priority = null;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nameDE' => 'required|string|max:255',
            'nameEN' => 'required|string|max:255',
            'infotextDE' => 'nullable|string',
            'infotextEN' => 'nullable|string',
            'seats' => 'required|integer|min:0',
            'seatsDeputy' => 'required|integer|min:0',
            'committeeElections' => 'array',
            'committeeElections.*' => 'exists:elections,id',
            'lists' => 'boolean',
            'listsQuoted' => 'boolean',
            'active' => 'boolean',
            'priority' => 'required|integer|min:0',
        ];
    }

    public function mount(int $id): void
    {
        $this->id = $id;

        $committee = DB::table('committees')->where('id', $this->id)->firstOrFail();
        $this->nameDE = json_decode($committee->name)[0];
        $this->nameEN = json_decode($committee->name)[1];
        $this->infotextDE = json_decode($committee->description)[0];
        $this->infotextEN = json_decode($committee->description)[1];
        $this->seats = $committee->seats;
        $this->seatsDeputy = $committee->seats_deputy;
        $this->committeeElections = json_decode($committee->elections);
        $this->lists = $committee->lists;
        $this->listsQuoted = $committee->lists_quoted;
        $this->active = $committee->active;
        $this->priority = $committee->priority;
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();

        return view('livewire.admin.committees.committees-edit', [
            'elections' => $elections,
        ]);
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

        AuditLog::update('committees', $this->id, [
            'name' => json_encode($name),
            'description' => json_encode($infotext),
            'seats' => $this->seats,
            'seats_deputy' => $this->seatsDeputy,
            'elections' => json_encode(array_map('intval', $this->committeeElections)),
            'lists' => $this->lists,
            'lists_quoted' => $this->listsQuoted,
            'active' => $this->active,
            'priority' => $this->priority,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
