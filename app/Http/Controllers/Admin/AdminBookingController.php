<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;

class AdminBookingController extends Controller
{
    public function index()
    {
        $booking = Keranjang::with('alat','user')
            ->whereNotNull('tanggal_sewa')
            ->get();

        return view('admin.booking.index', compact('booking'));
    }

    public function konfirmasi($id)
    {
        $item = Keranjang::with('alat')->findOrFail($id);
        
        // Kurangi stok jika status diubah menjadi sukses
        if ($item->status != 'sukses') {
            $item->kurangiStok();
        }
        
        $item->update([
            'status' => 'sukses',
            'payment_status' => 'paid'
        ]);

        return back()->with('success', 'Booking dikonfirmasi');
    }
}
