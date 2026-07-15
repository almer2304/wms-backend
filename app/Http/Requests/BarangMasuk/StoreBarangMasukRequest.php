<?php

namespace App\Http\Requests\BarangMasuk;

use Illuminate\Foundation\Http\FormRequest;

class StoreBarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => 'required|exists:supplier,id',
            'nomor_referensi' => 'required|unique:barang_masuk,nomor_referensi',
            'tanggal_masuk' => 'required|date',
            'keterangan' => 'nullable|string',
            'details' => 'required|array|min:1',
            'details.*.barang_id' => 'required|exists:barang,id',
            'details.*.jumlah' => 'required|integer|min:1',
            'details.*.harga_satuan' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Pemasok (Supplier) wajib diisi',
            'supplier_id.exists' => 'Pemasok tidak ditemukan di database',
            'nomor_referensi.unique' => 'Nomor referensi sudah digunakan',
            'details.required' => 'Minimal harus ada 1 barang yang dimasukkan',
            'details.*.jumlah.min' => 'Jumlah barang minimal 1',
        ];
    }
}
