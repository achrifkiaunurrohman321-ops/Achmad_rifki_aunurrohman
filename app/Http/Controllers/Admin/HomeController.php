<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use Illuminate\Support\Facades\DB;
use App\Models\Alat;

class HomeController extends Controller
{

    public function konfirmasi($id)
    {
        $booking = Keranjang::with('alat')->findOrFail($id);
        // Ambil semua items dengan kriteria yang sama (belum sukses)
        $items = Keranjang::with('alat')
            ->where('user_id', $booking->user_id)
            ->where('nama_penyewa', $booking->nama_penyewa)
            ->where('tanggal_sewa', $booking->tanggal_sewa)
            ->where('status', '!=', 'sukses')
            ->get();

        if ($items->isEmpty()) {
            return back()->with('info', 'Tidak ada item yang perlu dikonfirmasi.');
        }

        // Lakukan pengurangan stok secara atomik dalam transaksi
        DB::beginTransaction();
        try {
            foreach ($items as $item) {
                $affected = Alat::where('id', $item->alat_id)
                    ->where('stok', '>=', $item->jumlah)
                    ->decrement('stok', $item->jumlah);

                if ($affected === 0) {
                    throw new \Exception('Stok tidak cukup untuk: ' . ($item->alat->nama_alat ?? 'Alat'));
                }
            }

            Keranjang::where('user_id', $booking->user_id)
                ->where('nama_penyewa', $booking->nama_penyewa)
                ->where('tanggal_sewa', $booking->tanggal_sewa)
                ->update(['status' => 'sukses']);

            DB::commit();
            return back()->with('success', 'Booking berhasil dikonfirmasi dan stok diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Konfirmasi gagal: ' . $e->getMessage());
        }
    }

    public function selesai($id)
    {
        $booking = Keranjang::findOrFail($id);

        $items = Keranjang::with('alat')
            ->where('user_id', $booking->user_id)
            ->where('nama_penyewa', $booking->nama_penyewa)
            ->where('tanggal_sewa', $booking->tanggal_sewa)
            ->where('status', 'sukses')
            ->get();

        if ($items->isEmpty()) {
            Keranjang::where('user_id', $booking->user_id)
                ->where('nama_penyewa', $booking->nama_penyewa)
                ->where('tanggal_sewa', $booking->tanggal_sewa)
                ->update(['status' => 'selesai']);

            return back()->with('info', 'Tidak ada stok yang perlu dikembalikan. Booking ditandai selesai.');
        }

        DB::beginTransaction();
        try {
            foreach ($items as $item) {
                Alat::where('id', $item->alat_id)->increment('stok', $item->jumlah);
            }

            Keranjang::where('user_id', $booking->user_id)
                ->where('nama_penyewa', $booking->nama_penyewa)
                ->where('tanggal_sewa', $booking->tanggal_sewa)
                ->update(['status' => 'selesai']);

            DB::commit();
            return back()->with('success', 'Booking ditandai sudah dikembalikan dan stok dikembalikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Proses gagal: ' . $e->getMessage());
        }
    }
}
