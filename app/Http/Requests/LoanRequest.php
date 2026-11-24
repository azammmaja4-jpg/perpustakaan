<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $bookIds = $this->input('book_ids');

        if (is_string($bookIds)) {
            $bookIds = [$bookIds];
        }

        if ((! is_array($bookIds) || $bookIds === []) && $this->filled('book_id')) {
            $bookIds = [$this->input('book_id')];
        }

        if (is_array($bookIds)) {
            $bookIds = array_values(array_map('intval', array_filter($bookIds, fn ($id) => $id !== null && $id !== '')));
        }

        $this->merge(['book_ids' => $bookIds]);
    }

    public function rules(): array
    {
        return [
            'book_ids' => ['required', 'array', 'min:1', 'max:10'],
            'book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'book_ids.required' => 'Pilih minimal satu buku yang ingin dipinjam.',
            'book_ids.min' => 'Pilih minimal satu buku yang ingin dipinjam.',
            'book_ids.max' => 'Terlalu banyak buku dipilih dalam satu transaksi.',
            'book_ids.*.distinct' => 'Buku yang sama tidak boleh dipilih dua kali.',
            'book_ids.*.exists' => 'Buku tidak ditemukan.',
        ];
    }
}
