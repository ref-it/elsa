<?php

namespace App\Livewire\Admin\Faculties;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class FacultiesEdit extends Component
{
    #[Locked]
    public int $id;

    public string $nameDE;

    public string $nameEN;

    /** @var array<int, int|string> */
    public array $facultyElections;

    public bool $active;

    public function mount(int $id): void
    {
        $this->id = $id;

        $faculty = DB::table('faculties')->where('id', $this->id)->firstOrFail();
        $this->nameDE = json_decode($faculty->name)[0];
        $this->nameEN = json_decode($faculty->name)[1];
        $this->facultyElections = json_decode($faculty->elections);
        $this->active = $faculty->active;
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();

        return view('livewire.admin.faculties.faculties-edit', [
            'elections' => $elections,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nameDE' => 'required|string|max:255',
            'nameEN' => 'required|string|max:255',
            'facultyElections' => 'array',
            'facultyElections.*' => 'exists:elections,id',
            'active' => 'boolean',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $name = [];
        array_push($name, $this->nameDE);
        array_push($name, $this->nameEN);

        AuditLog::update('faculties', $this->id, [
            'name' => json_encode($name),
            'elections' => json_encode(array_map('intval', $this->facultyElections)),
            'active' => $this->active,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
