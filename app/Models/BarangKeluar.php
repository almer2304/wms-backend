<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BarangKeluar extends Model
{
    protected $table = 'barang_keluar';
    protected $guarded = ['id'];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailBarangKeluar::class);
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaksi_stok(): MorphMany
    {
        return $this->morphMany(TransaksiStok::class, 'referensi');
    }
}