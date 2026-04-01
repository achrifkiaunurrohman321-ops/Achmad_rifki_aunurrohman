<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Keranjang;

class HomeController extends Controller
{
    public function index()
    {
        // Default kosong (biar user tidak error)
        $bookings = collect();

        // Jika admin → ambil data booking user
        if (Auth::user()->role === 'admin') {
            $bookings = Keranjang::with(['user', 'alat'])
                ->whereNotNull('tanggal_sewa')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('home', compact('bookings'));
    }
}
