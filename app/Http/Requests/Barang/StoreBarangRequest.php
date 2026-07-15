<?php

namespace App\Http\Requests\Barang;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode' => [
                'required',
                Rule::unique('barang', 'kode')
                    ->ignore($this->route('barang'))
                    ->whereNull('deleted_at')
            ],
            'nama' => 'required|string|max:200',
            'kategori' => 'required|string|max:100',
            'satuan' => 'required|string|max:50',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'stok_minimum' => 'required|integer|min:0',
            'stok_maksimum' => 'required|integer|min:0',
            'stok_saat_ini' => 'nullable|integer|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode SKU wajib diisi',
            'kode.unique' => 'Kode SKU ini sudah dipakai oleh barang lain',
            'nama.required' => 'Nama Barang wajib diisi',
            'kategori.required' => 'Kategori Barang wajib dipilih',
            'harga_beli.numeric' => 'Harga Beli harus berupa angka (rupiah)',
            'stok_minimum.integer' => 'Batas minimum peringatan harus angka bulat',
        ];
    }
}
