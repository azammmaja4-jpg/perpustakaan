<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $book = $this->route('book');

        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => [
                'nullable', 'string', 'max:20',
                Rule::unique('books', 'isbn')->ignore($book?->id),
                'regex:/^(?:\d{9}[\dXx]|\d{13})$/',
            ],
            'category_id' => ['required', 'exists:categories,id'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_year' => ['nullable', 'integer', 'min:1400', 'max:'.(now()->year + 1)],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'cover_url' => ['nullable', 'url', 'max:2048'],
            'reference_url' => ['nullable', 'url', 'max:2048'],
            'status' => ['required', Rule::in(['active', 'inactive', 'lost'])],
            'remove_cover' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul buku wajib diisi.',
            'author.required' => 'Pengarang wajib diisi.',
            'isbn.unique' => 'ISBN sudah terdaftar pada buku lain.',
            'isbn.regex' => 'ISBN harus berupa 10 atau 13 digit dengan format yang valid.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'price.required' => 'Harga buku wajib diisi.',
            'stock.required' => 'Jumlah stok wajib diisi.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->isbn)) {
            $isbn = preg_replace('/[\s\-]+/', '', $this->isbn);

            $this->merge(['isbn' => $isbn === '' ? null : $isbn]);
        }

        $this->merge(['remove_cover' => $this->boolean('remove_cover')]);
    }
}
