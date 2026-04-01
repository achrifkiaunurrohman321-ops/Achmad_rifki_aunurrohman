<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Keranjang;
use Carbon\Carbon;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', Carbon::now()->year);
        $selectedMonth = $request->query('month', null); // numeric 1..12 or null

        // Basis query untuk status transaksi yang dihitung
        $baseStatusQuery = function($q){
            $q->where('status', 'sukses')
              ->orWhere('status', 'selesai');
        };

        // Ambil semua transaksi untuk tahun yang dipilih (digunakan untuk menghitung pemasukan per bulan)
        $yearTransactions = Keranjang::where($baseStatusQuery)
            ->where(function($q) use ($year){
                $q->whereYear('tanggal_sewa', $year)
                  ->orWhereYear('created_at', $year);
            })
            ->with('alat')
            ->get();

        // Siapkan array nama bulan
        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        // Inisialisasi pemasukan bulanan untuk tahun ini
        $monthlyIncome = [];
        foreach ($monthNames as $num => $name) {
            $monthlyIncome[$num] = 0;
        }

        foreach ($yearTransactions as $t) {
            $harga = (float) ($t->total_harga ?? 0);
            $ongkir = (float) ($t->ongkir ?? 0);
            $amount = $harga + $ongkir;

            $date = $t->tanggal_sewa ?? ($t->created_at ?? null);
            if ($date) {
                try {
                    $m = Carbon::parse($date)->month;
                    $monthlyIncome[$m] += $amount;
                } catch (\Exception $e) {
                    // skip invalid dates
                }
            }
        }

        // Query untuk menampilkan transaksi (dapat difilter berdasarkan bulan/tahun)
        $query = Keranjang::where($baseStatusQuery);

        if ($selectedMonth) {
            $m = (int) $selectedMonth;
            $query->where(function($q) use ($m, $year){
                $q->where(function($q2) use ($m, $year){
                    $q2->whereMonth('tanggal_sewa', $m)->whereYear('tanggal_sewa', $year);
                })->orWhere(function($q3) use ($m, $year){
                    $q3->whereMonth('created_at', $m)->whereYear('created_at', $year);
                });
            });
        }

        $transactions = $query->with('alat')->orderBy('tanggal_sewa', 'desc')->get();

        $totalPendapatan = 0;
        $codTotal = 0;
        $transferTotal = 0;

        foreach ($transactions as $t) {
            $harga = (float) ($t->total_harga ?? 0);
            $ongkir = (float) ($t->ongkir ?? 0);
            $amount = $harga + $ongkir;

            if (($t->payment_method ?? 'cod') === 'transfer') {
                $transferTotal += $amount;
            } else {
                $codTotal += $amount;
            }

            $totalPendapatan += $amount;
        }

        $jumlahTransaksi = $transactions->count();

        return view('admin.laporan.index', compact('totalPendapatan', 'jumlahTransaksi', 'transactions', 'codTotal', 'transferTotal', 'monthlyIncome', 'monthNames', 'selectedMonth', 'year'));
    }
}
