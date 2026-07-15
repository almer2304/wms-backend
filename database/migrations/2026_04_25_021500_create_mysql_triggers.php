<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop existing to ensure idempotency
        $this->down();

        DB::unprepared("
            CREATE TRIGGER before_barang_update
            BEFORE UPDATE ON barang
            FOR EACH ROW
            BEGIN
                IF NEW.stok_saat_ini < 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Stok barang tidak boleh negatif!';
                END IF;
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER before_detail_barang_masuk_insert
            BEFORE INSERT ON detail_barang_masuk
            FOR EACH ROW
            BEGIN
                SET NEW.subtotal = NEW.jumlah * NEW.harga_satuan;
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER before_detail_barang_keluar_insert
            BEFORE INSERT ON detail_barang_keluar
            FOR EACH ROW
            BEGIN
                SET NEW.subtotal = NEW.jumlah * NEW.harga_satuan;
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER after_barang_soft_delete
            AFTER UPDATE ON barang
            FOR EACH ROW
            BEGIN
                IF NEW.deleted_at IS NOT NULL AND OLD.deleted_at IS NULL THEN
                    INSERT INTO log_aktivitas (user_id, modul, aksi, keterangan, data_lama, data_baru, created_at, updated_at)
                    VALUES (
                        NULL, 
                        'Barang', 
                        'Soft Delete', 
                        CONCAT('Menghapus barang: ', NEW.kode), 
                        JSON_OBJECT('kode', OLD.kode, 'nama', OLD.nama), 
                        JSON_OBJECT('kode', NEW.kode, 'nama', NEW.nama, 'deleted_at', NEW.deleted_at), 
                        NOW(), 
                        NOW()
                    );
                END IF;
            END;
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS before_barang_update');
        DB::unprepared('DROP TRIGGER IF EXISTS before_detail_barang_masuk_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS before_detail_barang_keluar_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS after_barang_soft_delete');
    }
};
