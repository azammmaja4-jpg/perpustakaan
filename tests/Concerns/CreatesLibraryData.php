<?php

namespace Tests\Concerns;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Str;

trait CreatesLibraryData
{
    protected function createCategory(?string $name = null): Category
    {
        $name ??= 'Kategori '.Str::upper(Str::random(5));

        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
        ]);
    }

    protected function createBook(array $overrides = []): Book
    {
        $title = $overrides['title'] ?? 'Buku '.Str::upper(Str::random(6));

        return Book::create(array_merge([
            'category_id' => $this->createCategory()->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'author' => 'Penulis Uji',
            'isbn' => null,
            'publisher' => 'Penerbit Uji',
            'publish_year' => 2024,
            'price' => 100000,
            'stock' => 3,
            'available_stock' => 3,
            'description' => 'Deskripsi buku uji.',
            'status' => Book::STATUS_ACTIVE,
        ], $overrides));
    }
}
