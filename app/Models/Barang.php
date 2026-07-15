<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    use SoftDeletes;

    protected $table = 'barang';
    protected $guarded = ['id'];
    
    public function transaksi_stok(): HasMany
    {
        return $this->hasMany(TransaksiStok::class);
    }
}