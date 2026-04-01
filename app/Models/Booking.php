<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'penyewaan';

    protected $fillable = [
        'user_id',
        'alat_id',
        'jumlah',
        'tanggal_sewa',
        'tanggal_kembali',
        'total_harga',
        'status',
    ];
    
    public function alat()
    {
        return $this->belongsTo(Alat::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
