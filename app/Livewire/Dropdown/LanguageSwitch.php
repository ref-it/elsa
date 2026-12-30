<?php

namespace App\Livewire\Dropdown;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Component;

class LanguageSwitch extends Component
{
    public function render(): View
    {
        return view('livewire.dropdown.language-switch');
    }

    public function switchLanguage(string $language): RedirectResponse
    {
        abort_unless(array_key_exists($language, (array) config('app.locales')), 404);

        session()->put('language', $language);

        return redirect()->back();
    }
}
