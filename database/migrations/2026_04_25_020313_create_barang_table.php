<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 200);
            $table->string('kategori', 100)->index();
            $table->string('satuan', 50);
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->integer('stok_saat_ini')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->integer('stok_maksimum')->default(0);
            $table->string('lokasi_rak', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['kategori', 'deleted_at'], 'idx_kategori_deleted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
