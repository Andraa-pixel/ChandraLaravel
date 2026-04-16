<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    public $incrementing = false;
    protected $fillable = ['id_transaksi', 'tanggal', 'total_harga'];

    public function details()
    {
        return $this->hasMany(detail_transaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
