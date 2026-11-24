<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireStaleReservations extends Command
{
    protected $signature = 'reservations:expire-stale';

    protected $description = 'Tandai reservasi aktif/siap diambil yang telah kedaluwarsa';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireStale();

        $this->info("{$count} reservasi kedaluwarsa diperbarui.");

        return self::SUCCESS;
    }
}
