<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('supplier')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nomor_referensi', 50)->unique();
            $table->date('tanggal_masuk');
            $table->enum('status', ['draft', 'proses', 'selesai', 'batal'])->default('draft');
            $table->decimal('total_nilai', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'tanggal_masuk'], 'idx_bm_status_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_masuk');
    }
};
