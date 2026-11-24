<?php

namespace App\Policies;

use App\Models\Fine;
use App\Models\User;

class FinePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Fine $fine): bool
    {
        return $user->isAdmin() || $fine->user_id === $user->id;
    }

    public function pay(User $user, Fine $fine): bool
    {
        return $fine->user_id === $user->id && $fine->status === Fine::STATUS_UNPAID;
    }

    public function verify(User $user): bool
    {
        return $user->isAdmin();
    }
}
