<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nomor_referensi', 50)->unique();
            $table->enum('jenis', ['penjualan', 'pemakaian', 'transfer', 'retur'])->default('penjualan');
            $table->date('tanggal_keluar');
            $table->enum('status', ['draft', 'proses', 'selesai', 'batal'])->default('draft');
            $table->decimal('total_nilai', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'tanggal_keluar'], 'idx_bk_status_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_keluar');
    }
};
