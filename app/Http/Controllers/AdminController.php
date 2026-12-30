<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class AdminController extends Controller
{
    public function forwardToElectionsIndex(): RedirectResponse
    {
        return redirect()->route('admin-elections-index');
    }
}
