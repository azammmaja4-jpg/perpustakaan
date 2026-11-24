<?php

namespace App\Services;

use App\Models\Book;
use App\Models\LoanItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookService
{
    public function create(array $data, ?UploadedFile $cover = null): Book
    {
        return DB::transaction(function () use ($data, $cover) {
            $data['slug'] = Book::makeSlug($data['title']);
            $data['available_stock'] = (int) $data['stock'];

            if ($cover) {
                $data['cover_url'] = $cover->store('covers', 'public');
            }

            return Book::create($data);
        });
    }

    public function update(Book $book, array $data, ?UploadedFile $cover = null): Book
    {
        return DB::transaction(function () use ($book, $data, $cover) {
            $book = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            $activeLoans = LoanItem::where('book_id', $book->id)
                ->where('status', LoanItem::STATUS_ACTIVE)
                ->count();

            if ((int) $data['stock'] < $activeLoans) {
                throw ValidationException::withMessages([
                    'stock' => "Stok tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam ({$activeLoans}).",
                ]);
            }

            $data['slug'] = Book::makeSlug($data['title'], $book->id);
            $data['available_stock'] = max(0, (int) $data['stock'] - $activeLoans);

            if ($cover) {
                $this->deleteCover($book);
                $data['cover_url'] = $cover->store('covers', 'public');
            }

            $book->update($data);

            return $book;
        });
    }

    public function delete(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $active = LoanItem::where('book_id', $book->id)
                ->where('status', LoanItem::STATUS_ACTIVE)
                ->exists();

            if ($active) {
                throw ValidationException::withMessages([
                    'book' => 'Buku masih dipinjam dan tidak dapat dihapus.',
                ]);
            }

            $this->deleteCover($book);
            $book->delete();
        });
    }

    public function deleteCover(Book $book): void
    {
        if ($book->cover_url && ! str_starts_with($book->cover_url, 'http')) {
            Storage::disk('public')->delete($book->cover_url);
        }
    }
}
