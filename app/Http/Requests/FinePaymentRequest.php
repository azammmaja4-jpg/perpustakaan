<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in(['transfer', 'cash'])],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048', 'required_if:method,transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'proof.required_if' => 'Bukti transfer wajib diunggah.',
            'proof.mimes' => 'Bukti pembayaran harus berupa gambar atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ];
    }
}
