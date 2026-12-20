<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// This file lets pages use <x-guest-layout>, the layout for pages like login and sign up.
// It came with Laravel Breeze.
class GuestLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        // Use the layout in resources/views/layouts/guest.blade.php.
        return view('layouts.guest');
    }
}
