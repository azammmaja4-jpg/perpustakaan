<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    /**
     * Member: reserve a book.
     */
    public function store(Request $request, Book $book)
    {
        Gate::authorize('reserve', $book);

        $reservation = $this->reservations->reserve($request->user(), $book);

        return redirect()->route('catalog.show', $book)
            ->with('success', 'Reservasi berhasil dibuat. Anda akan diberi tahu ketika buku tersedia.');
    }

    /**
     * Member: cancel own reservation.
     */
    public function destroy(Request $request, BookReservation $reservation)
    {
        Gate::authorize('cancel', $reservation);

        $this->reservations->cancel($reservation, $request->user());

        return back()->with('success', 'Reservasi dibatalkan.');
    }

    /**
     * Admin: list all active reservations.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', BookReservation::class);

        $reservations = BookReservation::with(['user', 'book.category'])
            ->whereIn('status', [BookReservation::STATUS_ACTIVE, BookReservation::STATUS_FULFILLED])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->q;
                $q->where(function ($x) use ($term) {
                    $x->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")
                        ->orWhere('username', 'like', "%{$term}%"))
                        ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$term}%"));
                });
            })
            ->oldest('reserved_at')
            ->paginate(15);

        return view('admin.reservations.index', compact('reservations'));
    }

    /**
     * Admin: cancel a reservation.
     */
    public function adminCancel(Request $request, BookReservation $reservation)
    {
        Gate::authorize('cancel', $reservation);

        $this->reservations->cancel($reservation, $request->user());

        return back()->with('success', 'Reservasi dibatalkan oleh admin.');
    }

    /**
     * Admin: expire stale reservations.
     */
    public function expire(Request $request)
    {
        Gate::authorize('viewAny', BookReservation::class);

        $count = $this->reservations->expireStale();

        return back()->with('success', "{$count} reservasi kedaluwarsa telah diperbarui.");
    }
}
