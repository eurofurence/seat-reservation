<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function show()
    {
        return redirect()->route('bookings.index');
    }
}
