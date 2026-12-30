<?php

namespace App\Livewire\Head;

use App\Auth\Realm;

/**
 * The navbar of the legal pages, which either realm may be reading.
 */
class HeadLegal extends Head
{
    /**
     * @return view-string
     */
    protected function view(): string
    {
        return 'livewire.head.head-legal';
    }

    protected function realm(): ?Realm
    {
        return null;
    }
}
