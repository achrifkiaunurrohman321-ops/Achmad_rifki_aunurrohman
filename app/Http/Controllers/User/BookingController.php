<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Alat;

class BookingController extends Controller
{
    public function index()
    {
        // hanya tampilkan alat yang tersedia
        $alat = Alat::where('status', 'tersedia')->get();

        return view('user.booking.index', compact('alat'));
    }
}
