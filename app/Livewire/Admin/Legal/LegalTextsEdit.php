<?php

namespace App\Livewire\Admin\Legal;

use App\Support\AuditLog;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LegalTextsEdit extends Component
{
    public string $imprintDE = '';

    public string $imprintEN = '';

    public string $privacyDE = '';

    public string $privacyEN = '';

    public string $accessibilityDE = '';

    public string $accessibilityEN = '';

    public function mount(): void
    {
        // The row is created on first save, so it may not exist yet.
        $legalTexts = DB::table('legal_texts')->where('id', 1)->first();
        if ($legalTexts !== null) {
            $this->imprintDE = json_decode($legalTexts->imprint)[0];
            $this->imprintEN = json_decode($legalTexts->imprint)[1];
            $this->privacyDE = json_decode($legalTexts->privacy)[0];
            $this->privacyEN = json_decode($legalTexts->privacy)[1];
            $this->accessibilityDE = json_decode($legalTexts->accessibility)[0];
            $this->accessibilityEN = json_decode($legalTexts->accessibility)[1];
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'imprintDE' => 'nullable|string|max:20000',
            'imprintEN' => 'nullable|string|max:20000',
            'privacyDE' => 'nullable|string|max:20000',
            'privacyEN' => 'nullable|string|max:20000',
            'accessibilityDE' => 'nullable|string|max:20000',
            'accessibilityEN' => 'nullable|string|max:20000',
        ];
    }

    public function render(): View
    {
        return view('livewire.admin.legal.legal-texts-edit');
    }

    public function save(): void
    {
        $this->validate();

        $imprint = [];
        array_push($imprint, $this->imprintDE);
        array_push($imprint, $this->imprintEN);

        $privacy = [];
        array_push($privacy, $this->privacyDE);
        array_push($privacy, $this->privacyEN);

        $accessibility = [];
        array_push($accessibility, $this->accessibilityDE);
        array_push($accessibility, $this->accessibilityEN);

        $legalTexts = [
            'imprint' => json_encode($imprint),
            'privacy' => json_encode($privacy),
            'accessibility' => json_encode($accessibility),
        ];

        if (DB::table('legal_texts')->where('id', 1)->exists()) {
            AuditLog::update('legal_texts', 1, $legalTexts);
        } else {
            AuditLog::insert('legal_texts', ['id' => 1] + $legalTexts);
        }

        Flux::toast(variant: 'success', text: __('admin.updated'));
    }
}
