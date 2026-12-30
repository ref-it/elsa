<?php

namespace App\Livewire\Head;

use App\Auth\Realm;

/**
 * The navbar of the form layout.
 */
class HeadForm extends Head
{
    /**
     * @return view-string
     */
    protected function view(): string
    {
        return 'livewire.head.head-form';
    }

    protected function realm(): ?Realm
    {
        return null;
    }
}
