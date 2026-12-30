<?php

namespace App\Livewire\Head;

use App\Auth\Realm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * The navbar every layout carries. The four of them differ only in which
 * realm they belong to: the administration shows the admin session, the
 * public pages show whichever session happens to be open and send guests to
 * the student login.
 */
abstract class Head extends Component
{
    /**
     * @return view-string
     */
    abstract protected function view(): string;

    /**
     * The realm this navbar belongs to, or null to show whichever realm is
     * signed in.
     */
    abstract protected function realm(): ?Realm;

    /**
     * The realm a guest is sent to sign in at.
     */
    protected function loginRealm(): Realm
    {
        return $this->realm() ?? Realm::Student;
    }

    public function render(): View
    {
        $realm = $this->realm() ?? Realm::current();
        $user = $realm?->user();

        return view($this->view(), [
            'user' => $user,
            // The administrator label belongs to the admin realm alone - the
            // gates would turn a student account down in any case.
            'isAdmin' => $realm === Realm::Admin && Gate::forUser($user)->allows('admin'),
            'loginUrl' => $this->loginRealm()->loginUrl(),
            'logoutUrl' => $realm?->logoutUrl(),
        ]);
    }
}
