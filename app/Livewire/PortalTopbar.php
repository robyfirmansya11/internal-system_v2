<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;

class PortalTopbar extends \Filament\Livewire\Topbar
{
    public function render(): View
    {
        return view('portal.partials.workspace-topbar');
    }
}
