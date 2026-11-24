<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Category;
use App\Models\LoanItem;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'category', 'status', 'sort', 'view']);

        $books = Book::with('category')
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category_id', $category))
            ->when($filters['status'] ?? null, function ($q, $status) {
                match ($status) {
                    'tersedia' => $q->where('status', Book::STATUS_ACTIVE)->where('available_stock', '>', 0),
                    'dipinjam' => $q->where('status', Book::STATUS_ACTIVE)->where('available_stock', 0)->where('stock', '>', 0),
                    'habis' => $q->where('status', Book::STATUS_ACTIVE)->where('stock', 0),
                    'hilang' => $q->where('status', Book::STATUS_LOST),
                    'nonaktif' => $q->where('status', Book::STATUS_INACTIVE),
                    default => null,
                };
            }, fn ($q) => $q->where('status', Book::STATUS_ACTIVE))
            ->when(($filters['sort'] ?? null) === 'judul', fn ($q) => $q->orderBy('title'))
            ->when(($filters['sort'] ?? null) === 'populer', fn ($q) => $q->withCount('loanItems')->orderByDesc('loan_items_count'))
            ->when(! in_array($filters['sort'] ?? null, ['judul', 'populer'], true), fn ($q) => $q->latest())
            ->paginate(12)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $view = ($filters['view'] ?? 'grid') === 'list' ? 'list' : 'grid';

        $user = $request->user();
        $activeCount = LoanItem::where('status', LoanItem::STATUS_ACTIVE)
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->count();

        $heldBookIds = BookReservation::whereIn('book_id', $books->pluck('id'))
            ->where('status', BookReservation::STATUS_FULFILLED)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', today());
            })
            ->where('user_id', '!=', $user->id)
            ->pluck('book_id')
            ->all();

        $myHeldBookIds = BookReservation::whereIn('book_id', $books->pluck('id'))
            ->where('status', BookReservation::STATUS_FULFILLED)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', today());
            })
            ->where('user_id', $user->id)
            ->pluck('book_id')
            ->all();

        return view('catalog.index', compact('books', 'categories', 'filters', 'view', 'activeCount', 'heldBookIds', 'myHeldBookIds'));
    }

    public function show(Book $book)
    {
        $book->load('category');

        $related = Book::available()
            ->where('category_id', $book->category_id)
            ->whereKeyNot($book->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        $user = request()->user();
        $activeCount = LoanItem::where('status', LoanItem::STATUS_ACTIVE)
            ->whereHas('loan', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->count();

        $alreadyBorrowed = $user->loans()
            ->where('status', 'active')
            ->whereHas('items', fn ($q) => $q->where('book_id', $book->id)->where('status', LoanItem::STATUS_ACTIVE))
            ->exists();

        $activeReservation = $user
            ? BookReservation::where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
                ->first()
            : null;

        $heldByOther = $user
            ? BookReservation::where('book_id', $book->id)
                ->where('status', BookReservation::STATUS_FULFILLED)
                ->where('user_id', '!=', $user->id)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>=', today());
                })
                ->exists()
            : false;

        return view('catalog.show', compact('book', 'related', 'activeCount', 'alreadyBorrowed', 'activeReservation', 'heldByOther'));
    }
}
