<?php

namespace App\Livewire\Admin\Courses;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CoursesAdd extends Component
{
    public string $nameDE = '';

    public string $nameEN = '';

    /** @var array<int, int|string> */
    public array $courseElections = [];

    public bool $active = true;

    public function render(): View
    {
        $elections = DB::table('elections')->orderByDesc('id')->get();

        return view('livewire.admin.courses.courses-add', [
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

        AuditLog::insert('courses', [
            'name' => json_encode($name),
            'elections' => json_encode(array_map('intval', $this->courseElections)),
            'active' => $this->active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: __('admin.added'));
        $this->redirect('/admin/courses', navigate: true);
    }
}
