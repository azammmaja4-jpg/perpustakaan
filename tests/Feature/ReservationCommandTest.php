<?php

namespace Tests\Feature;

use App\Models\BookReservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class ReservationCommandTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_expire_stale_reservations_command_updates_expired_reservations(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        BookReservation::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'reserved_at' => today()->subDays(10),
            'expires_at' => today()->subDay(),
            'status' => BookReservation::STATUS_FULFILLED,
            'fulfilled_at' => now()->subDays(2),
        ]);

        $this->artisan('reservations:expire-stale')
            ->expectsOutput('1 reservasi kedaluwarsa diperbarui.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('book_reservations', [
            'user_id' => $member->id,
            'book_id' => $book->id,
            'status' => BookReservation::STATUS_EXPIRED,
        ]);
    }
}
