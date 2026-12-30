<?php

namespace App\Livewire\Head;

use App\Auth\Realm;

/**
 * The administration navbar: pinned to the admin realm.
 */
class HeadAdmin extends Head
{
    /**
     * @return view-string
     */
    protected function view(): string
    {
        return 'livewire.head.head-admin';
    }

    protected function realm(): ?Realm
    {
        return Realm::Admin;
    }
}
