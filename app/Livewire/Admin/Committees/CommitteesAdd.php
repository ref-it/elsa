<?php

namespace App\Livewire\Admin\Committees;

use App\Support\AuditLog;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CommitteesAdd extends Component
{
    public string $nameDE = '';

    public string $nameEN = '';

    public string $infotextDE = '';

    public string $infotextEN = '';

    public ?int $seats = 0;

    public ?int $seatsDeputy = 0;

    /** @var array<int, int|string> */
    public array $committeeElections = [];

    public bool $lists = false;

    public bool $listsQuoted = false;

    public bool $active = true;

    public ?int $priority = 10;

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

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();

        return view('livewire.admin.committees.committees-add', [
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

        AuditLog::insert('committees', [
            'name' => json_encode($name),
            'description' => json_encode($infotext),
            'seats' => $this->seats,
            'seats_deputy' => $this->seatsDeputy,
            'elections' => json_encode(array_map('intval', $this->committeeElections)),
            'lists' => $this->lists,
            'lists_quoted' => $this->listsQuoted,
            'active' => $this->active,
            'priority' => $this->priority,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/committees', navigate: true);
    }
}
