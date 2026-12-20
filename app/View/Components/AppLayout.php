<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// This file lets pages use <x-app-layout>, the layout for logged-in pages.
// It came with Laravel Breeze.
class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        // Use the layout in resources/views/layouts/app.blade.php.
        return view('layouts.app');
    }
}
