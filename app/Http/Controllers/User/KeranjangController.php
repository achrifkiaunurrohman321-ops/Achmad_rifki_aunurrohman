<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Keranjang;
use App\Models\Alat;
use Illuminate\Support\Facades\Auth;

class KeranjangController extends Controller
{
    /**
     * ===============================
     * HALAMAN KERANJANG
     * ===============================
     */
    public function index()
    {
        // Ambil semua item keranjang milik user, baik yang belum booking maupun yang sudah
        $items = Keranjang::with('alat')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        $booking = session('booking_preview');

        return view('user.keranjang.index', compact('items', 'booking'));
    }

    /**
     * ===============================
     * TAMBAH KE KERANJANG
     * ===============================
     */
    public function tambah(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1'
        ]);

        $alat = Alat::findOrFail($id);

        Keranjang::create([
            'user_id' => Auth::id(),
            'alat_id' => $alat->id,
            'jumlah'  => $request->jumlah,
        ]);

        return redirect()->route('user.keranjang.index');
    }

    /**
     * ===============================
     * HAPUS KERANJANG
     * ===============================
     */
    public function destroy($id)
    {
        Keranjang::where('id', $id)
            ->where('user_id', Auth::id())
            ->delete();

        return back();
    }

    /**
     * ===============================
     * SIMPAN PREVIEW (INI KUNCI)
     * ===============================
     */
    public function simpanPreview(Request $request)
    {
        session([
            'booking_preview' => [
                'nama'            => $request->nama,
                'no_hp'           => $request->no_hp,
                'pengambilan'     => $request->pengambilan,
                'alamat'          => $request->pengambilan === 'antar'
                    ? $request->alamat
                    : '-',
                'payment_method'  => $request->payment_method ?? 'cod',
                'tanggal_sewa'    => $request->tanggal_sewa,
                'tanggal_kembali' => $request->tanggal_kembali,
            ]
        ]);

        return response()->json(['status' => 'ok']);
    }

    /**
     * ===============================
     * CHECKOUT
     * ===============================
     */
    public function prosesCheckout(Request $request)
    {
        $request->validate([
            'pengambilan'     => 'required',
            'nama'            => 'required',
            'no_hp'           => 'required',
            'tanggal_sewa'    => 'required|date',
            'tanggal_kembali' => 'required|date|after:tanggal_sewa',
            'payment_method'  => 'required|in:cod,transfer,qris',
        ]);

        $items = Keranjang::with('alat')
            ->where('user_id', Auth::id())
            ->whereNull('tanggal_sewa')
            ->get();

        if ($items->isEmpty()) {
            return redirect()->route('user.keranjang.index')
                ->with('error', 'Keranjang kosong, tidak bisa membuat booking.');
        }

        // Calculate total price
        $totalHarga = $items->reduce(function($carry, $item) {
            return $carry + (($item->alat->harga_sewa ?? 0) * $item->jumlah);
        }, 0);

        // Add delivery fee if pengambilan is 'antar'
        $ongkir = $request->pengambilan === 'antar' ? 10000 : 0;

        // Set payment status: unpaid for transfer, paid for others
        $paymentStatus = $request->payment_method === 'transfer' ? 'unpaid' : 'paid';

        // Update keranjang items with booking details
        foreach ($items as $item) {
            $item->update([
                'nama_penyewa'    => $request->nama,
                'no_hp'           => $request->no_hp,
                'metode_pengambilan' => $request->pengambilan,
                'alamat_pengantaran' => $request->pengambilan === 'antar' ? $request->alamat : null,
                'tanggal_sewa'    => $request->tanggal_sewa,
                'tanggal_kembali' => $request->tanggal_kembali,
                'total_harga'     => $totalHarga,
                'ongkir'          => $ongkir,
                'payment_method'  => $request->payment_method,
                'payment_status'  => $paymentStatus,
                'status'          => 'pending',
            ]);
        }

        // Clear preview session so preview text does not remain after checkout
        session()->forget('booking_preview');

        // Redirect to struk (receipt) page showing the newly created booking
        return redirect()->route('user.keranjang.struk');
    }

    /**
     * TAMPILKAN STRUK (RECEIPT) UNTUK SEMUA BOOKING PENGGUNA
     */
    public function struk()
    {
        // Ambil semua booking yang sudah di-checkout (memiliki tanggal_sewa)
        $bookings = Keranjang::with('alat')
            ->where('user_id', Auth::id())
            ->whereNotNull('tanggal_sewa')
            ->orderBy('tanggal_sewa', 'desc')
            ->get();

        if ($bookings->isEmpty()) {
            return redirect()->route('user.keranjang.index')
                ->with('error', 'Tidak ditemukan booking.');
        }

        // Group items by booking (nama_penyewa dan tanggal_sewa)
        $groupedBookings = $bookings->groupBy(function ($item) {
            return $item->nama_penyewa . '|' . $item->tanggal_sewa;
        });

        return view('user.struk', compact('groupedBookings'));
    }

    /**
     * HAPUS RIWAYAT STRUK
     */
    public function hapusStruk($id)
    {
        $item = Keranjang::findOrFail($id);
        
        // Pastikan item milik user yang login
        if ($item->user_id !== Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki akses untuk menghapus item ini');
        }

        // Hapus semua items dengan nama_penyewa dan tanggal_sewa yang sama
        Keranjang::where('user_id', Auth::id())
            ->where('nama_penyewa', $item->nama_penyewa)
            ->where('tanggal_sewa', $item->tanggal_sewa)
            ->delete();

        return back()->with('success', 'Riwayat struk berhasil dihapus');
    }

    /**
     * UPLOAD BUKTI PEMBAYARAN DI STRUK
     */
    public function uploadBuktiStruk(Request $request, $id)
    {
        $request->validate([
            'bukti' => 'required|image|max:2048'
        ]);

        $item = Keranjang::findOrFail($id);
        
        // Pastikan item milik user yang login
        if ($item->user_id !== Auth::id()) {
            return back()->with('error', 'Anda tidak memiliki akses');
        }

        // Upload file
        $file = $request->file('bukti');
        $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
        $file->storeAs('public/bukti', $filename);

        // Update all items in the same booking with the proof
        Keranjang::where('user_id', Auth::id())
            ->where('nama_penyewa', $item->nama_penyewa)
            ->where('tanggal_sewa', $item->tanggal_sewa)
            ->update(['bukti_pembayaran' => $filename]);

        return back()->with('success', 'Bukti pembayaran berhasil diupload');
    }
}
