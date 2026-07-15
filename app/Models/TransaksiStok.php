<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiStok extends Model
{
    protected $table = 'transaksi_stok';
    protected $guarded = ['id'];

    public function referensi(): MorphTo
    {
        return $this->morphTo();
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }
}