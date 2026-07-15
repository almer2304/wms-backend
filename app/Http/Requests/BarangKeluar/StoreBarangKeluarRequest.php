<?php

namespace App\Http\Requests\BarangKeluar;

use Illuminate\Foundation\Http\FormRequest;

class StoreBarangKeluarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor_referensi' => 'required|unique:barang_keluar,nomor_referensi',
            'jenis' => 'required|in:penjualan,pemakaian,transfer,retur',
            'tanggal_keluar' => 'required|date',
            'details' => 'required|array|min:1',
            'details.*.barang_id' => 'required|exists:barang,id',
            'details.*.jumlah' => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_referensi.required' => 'Nomor referensi wajib diisi',
            'nomor_referensi.unique' => 'Nomor referensi ini sudah pernah digunakan',
            'jenis.in' => 'Pilihan jenis barang keluar tidak valid',
            'details.required' => 'Minimal ada 1 daftar barang yang dikeluarkan',
            'details.*.jumlah.min' => 'Jumlah barang keluar minimal 1'
        ];
    }
}
