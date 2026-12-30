<?php

namespace App\Livewire\Sidebar;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class SidebarAdmin extends Component
{
    public function render(): View
    {
        return view('livewire.sidebar.sidebar-admin');
    }
}
