<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Route middleware owns authentication/role checks.
    public function rules(): array
    {
        return [
            'confirmation' => ['accepted'],
            'title' => ['required', 'string', 'min:2', 'max:100', 'regex:/^(?=.*\\pL)[\\pL\\pN\\s().-]+$/u'],
            'location' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:300'],
            'photo' => [
                request()->routeIs('user.reports.found.store') ? 'required' : 'nullable',
                'image', 'mimes:jpg,jpeg,png,webp', 'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.regex' => 'Nama barang wajib mengandung huruf dan hanya boleh menggunakan huruf, angka, spasi, titik, tanda hubung, atau kurung.',
            
            'description.max' => 'Deskripsi barang maksimal 300 karakter.',
            'photo.required' => 'Foto barang wajib diunggah untuk laporan Barang Ditemukan.',
            'photo.image' => 'File foto harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }

}
