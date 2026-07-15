<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->morphs('referensi'); // Creates referensi_type and referensi_id
            $table->enum('jenis_transaksi', ['masuk', 'keluar', 'penyesuaian']);
            $table->integer('jumlah');
            $table->integer('stok_awal');
            $table->integer('stok_akhir');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            
            $table->index(['barang_id', 'created_at'], 'idx_ts_barang_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_stok');
    }
};
