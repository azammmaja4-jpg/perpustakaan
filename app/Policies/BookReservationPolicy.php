<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\User;

class BookReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function reserve(User $user, Book $book): bool
    {
        return $user->isActive() && ! $user->isAdmin();
    }

    public function cancel(User $user, BookReservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }
}
