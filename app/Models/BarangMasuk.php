<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';
    protected $guarded = ['id'];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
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