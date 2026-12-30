<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isPatch = $this->isMethod('PATCH') || $this->isMethod('PUT');
        $required = $isPatch ? 'sometimes' : 'required';

        return [
            'title' => [
                $required, 'string', 'max:255',
                // Saat update, abaikan baris media itu sendiri agar judul tidak dianggap duplikat
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type' => [$required, Rule::in(['film', 'series', 'anime'])],
            'genre' => ['sometimes', 'nullable', 'string', 'max:100'],
            'release_year' => ['sometimes', 'nullable', 'integer', 'between:1888,2100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'thumbnail_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'thumbnail' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi',
            'title.unique' => 'Judul media sudah terdaftar',
            'type.required' => 'Jenis media wajib diisi',
            'type.in' => 'Jenis media harus salah satu dari: film, series, anime',
            'release_year.integer' => 'Tahun rilis harus berupa angka',
        ];
    }
}
