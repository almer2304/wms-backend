<?php

namespace App\Http\Requests\Adjustment;

use Illuminate\Foundation\Http\FormRequest;

class StorePenyesuaianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor_referensi' => 'required|unique:penyesuaian_stok,nomor_referensi',
            'tanggal_penyesuaian' => 'required|date',
            'details' => 'required|array|min:1',
            'details.*.barang_id' => 'required|exists:barang,id',
            'details.*.stok_sistem' => 'required|integer|min:0',
            'details.*.stok_fisik' => 'required|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_referensi.required' => 'Nomor Referensi (ID Opname) wajib diisi',
            'nomor_referensi.unique' => 'Nomor Referensi ini sudah terekam di sistem',
            'details.required' => 'Harus ada barang yang disesuaikan',
            'details.*.stok_fisik.min' => 'Stok fisik tidak boleh bernilai negatif'
        ];
    }
}
