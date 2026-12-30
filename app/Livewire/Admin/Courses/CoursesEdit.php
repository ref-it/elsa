<?php

namespace App\Livewire\Admin\Courses;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class CoursesEdit extends Component
{
    #[Locked]
    public int $id;

    public string $nameDE;

    public string $nameEN;

    /** @var array<int, int|string> */
    public array $courseElections;

    public bool $active;

    public function mount(int $id): void
    {
        $this->id = $id;

        $course = DB::table('courses')->where('id', $this->id)->firstOrFail();
        $this->nameDE = json_decode($course->name)[0];
        $this->nameEN = json_decode($course->name)[1];
        $this->courseElections = json_decode($course->elections);
        $this->active = $course->active;
    }

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();

        return view('livewire.admin.courses.courses-edit', [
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
            'courseElections' => 'array',
            'courseElections.*' => 'exists:elections,id',
            'active' => 'boolean',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $name = [];
        array_push($name, $this->nameDE);
        array_push($name, $this->nameEN);

        AuditLog::update('courses', $this->id, [
            'name' => json_encode($name),
            'elections' => json_encode(array_map('intval', $this->courseElections)),
            'active' => $this->active,
        ]);

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
