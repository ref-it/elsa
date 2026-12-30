<?php

namespace App\Livewire\Head;

use App\Auth\Realm;

/**
 * The navbar of the public pages, where a guest is a prospective candidate.
 */
class HeadPublic extends Head
{
    /**
     * @return view-string
     */
    protected function view(): string
    {
        return 'livewire.head.head-public';
    }

    protected function realm(): ?Realm
    {
        return null;
    }
}
