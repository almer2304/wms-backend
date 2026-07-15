<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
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
                Rule::unique('supplier', 'kode')
                    ->ignore($this->route('supplier'))
                    ->whereNull('deleted_at')
            ],
            'nama' => 'required|string|max:150',
            'kontak' => 'nullable|string|max:100',
            'telepon' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'rekening' => 'nullable|string|max:100',
            'alamat' => 'nullable|string'
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode Supplier wajib disi',
            'kode.unique' => 'Kode Supplier ini sudah dipakai',
            'nama.required' => 'Nama instansi/supplier tidak boleh kosong',
            'email.email' => 'Format email yang dimasukkan tidak valid',
        ];
    }
}
