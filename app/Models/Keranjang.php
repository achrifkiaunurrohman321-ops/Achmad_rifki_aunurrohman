<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Keranjang extends Model
{
    use HasFactory;

    protected $table = 'keranjang';

    protected $fillable = [
        'user_id',
        'alat_id',
        'jumlah',
        'nama_penyewa',
        'no_hp',
        'metode_pengambilan',
        'alamat_pengantaran',
        'tanggal_sewa',
        'tanggal_kembali',
        'total_harga',
        'ongkir',
        'payment_method',
        'payment_status',
        'bukti_pembayaran',
        'status',
    ];

    /**
     * ===============================
     * RELASI KE USER
     * ===============================
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * ===============================
     * RELASI KE ALAT
     * ===============================
     */
    public function alat()
    {
        return $this->belongsTo(Alat::class, 'alat_id');
    }

    /**
     * ===============================
     * METHOD UNTUK MENGURANGI STOK
     * ===============================
     */
    public function kurangiStok()
    {
        $alat = $this->alat;
        
        if ($alat && $alat->stok >= $this->jumlah) {
            $alat->decrement('stok', $this->jumlah);
            return true;
        }
        
        return false;
    }
}
