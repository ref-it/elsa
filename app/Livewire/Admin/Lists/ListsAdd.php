<?php

namespace App\Livewire\Admin\Lists;

use App\Support\AuditLog;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ListsAdd extends Component
{
    public string $nameDE = '';

    public string $nameEN = '';

    public string $infotextDE = '';

    public string $infotextEN = '';

    public ?int $election = null;

    public ?int $committee = null;

    public ?int $seats = 0;

    public ?int $seatsDeputy = 0;

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();
        $committees = DB::table('committees')->orderBy('id')->get();

        return view('livewire.admin.lists.lists-add', [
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

        $name[] = $this->nameDE;
        $name[] = $this->nameEN;

        $infotext[] = RichText::clean($this->infotextDE);
        $infotext[] = RichText::clean($this->infotextEN);

        AuditLog::insert('lists', [
            'name' => json_encode($name),
            'description' => json_encode($infotext),
            'election' => $this->election,
            'committee' => $this->committee,
            'seats' => $this->seats,
            'seats_deputy' => $this->seatsDeputy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/lists', navigate: true);
    }
}
