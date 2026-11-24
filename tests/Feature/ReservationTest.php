<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Notifications\ReservationFulfilledNotification;
use App\Services\LoanService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_member_can_reserve_an_unavailable_book(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)
            ->post(route('reservations.store', $book))
            ->assertRedirect(route('catalog.show', $book));

        $this->assertDatabaseHas('book_reservations', [
            'user_id' => $member->id,
            'book_id' => $book->id,
            'status' => BookReservation::STATUS_ACTIVE,
        ]);
    }

    public function test_member_cannot_reserve_an_available_book(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 3, 'available_stock' => 3]);

        $this->actingAs($member)
            ->post(route('reservations.store', $book))
            ->assertSessionHasErrors('book');

        $this->assertDatabaseMissing('book_reservations', [
            'user_id' => $member->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_member_cannot_reserve_the_same_book_twice(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)
            ->post(route('reservations.store', $book))
            ->assertRedirect();

        $this->actingAs($member)
            ->post(route('reservations.store', $book))
            ->assertSessionHasErrors('book');

        $this->assertSame(1, BookReservation::where('book_id', $book->id)->where('status', BookReservation::STATUS_ACTIVE)->count());
    }

    public function test_member_cannot_exceed_borrow_limit_with_reservations(): void
    {
        $member = User::factory()->create();
        $book1 = $this->createBook(['stock' => 1, 'available_stock' => 1]);
        $book2 = $this->createBook(['stock' => 1, 'available_stock' => 1]);

        $this->actingAs($member)->post(route('loans.store'), ['book_id' => $book1->id])->assertRedirect();
        $this->actingAs($member)->post(route('loans.store'), ['book_id' => $book2->id])->assertRedirect();

        $book3 = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)
            ->post(route('reservations.store', $book3))
            ->assertSessionHasErrors('book');
    }

    public function test_member_can_cancel_own_reservation(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)->post(route('reservations.store', $book));
        $reservation = BookReservation::firstOrFail();

        $this->actingAs($member)
            ->delete(route('reservations.destroy', $reservation))
            ->assertRedirect();

        $this->assertSame(BookReservation::STATUS_CANCELLED, $reservation->fresh()->status);
    }

    public function test_another_member_cannot_cancel_reservation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($owner)->post(route('reservations.store', $book));
        $reservation = BookReservation::firstOrFail();

        $this->actingAs($other)
            ->delete(route('reservations.destroy', $reservation))
            ->assertForbidden();
    }

    public function test_admin_can_cancel_any_reservation(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)->post(route('reservations.store', $book));
        $reservation = BookReservation::firstOrFail();

        $this->actingAs($admin)
            ->delete(route('reservations.destroy', $reservation))
            ->assertRedirect();

        $this->assertSame(BookReservation::STATUS_CANCELLED, $reservation->fresh()->status);
    }

    public function test_reservation_is_fulfilled_when_book_is_returned(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $borrower = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 1]);

        // Admin creates a loan for another member (making the book unavailable).
        $loan = app(LoanService::class)->borrow($borrower, $book, $admin);
        $this->assertSame(0, $book->fresh()->available_stock);

        // Member reserves the now-unavailable book.
        $this->actingAs($member)->post(route('reservations.store', $book));
        $reservation = BookReservation::firstOrFail();
        $this->assertSame(BookReservation::STATUS_ACTIVE, $reservation->status);

        // Admin returns the book.
        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan))
            ->assertRedirect();

        // Reservation should be fulfilled.
        $this->assertSame(BookReservation::STATUS_FULFILLED, $reservation->fresh()->status);
        $this->assertNotNull($reservation->fresh()->fulfilled_at);
        Notification::assertSentTo($member, ReservationFulfilledNotification::class);
    }

    public function test_admin_can_view_reservations_page(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        app(ReservationService::class)->reserve($member, $book);

        $this->actingAs($admin)
            ->get(route('admin.reservations.index'))
            ->assertOk()
            ->assertSee('Reservasi Buku');
    }

    public function test_member_cannot_access_admin_reservations_page(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.reservations.index'))
            ->assertForbidden();
    }

    public function test_fulfilled_reservation_is_held_for_owner(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $other = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 1]);

        $loan = app(LoanService::class)->borrow($borrower, $book, $admin);
        $this->actingAs($owner)->post(route('reservations.store', $book))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.loans.return', $loan))->assertRedirect();

        $reservation = BookReservation::firstOrFail();
        $this->assertSame(BookReservation::STATUS_FULFILLED, $reservation->status);

        $this->actingAs($other)
            ->post(route('loans.store'), ['book_ids' => [$book->id]])
            ->assertSessionHasErrors('book');

        $this->actingAs($owner)
            ->post(route('loans.store'), ['book_ids' => [$book->id]])
            ->assertRedirect();

        $this->assertSame(BookReservation::STATUS_CLAIMED, $reservation->fresh()->status);
    }

    public function test_fulfilled_reservation_expires_and_releases_hold(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);
        $reservation = BookReservation::create([
            'user_id' => $member->id,
            'book_id' => $book->id,
            'reserved_at' => today()->subDays(10),
            'expires_at' => today()->subDay(),
            'status' => BookReservation::STATUS_FULFILLED,
            'fulfilled_at' => now()->subDays(2),
        ]);

        $count = app(ReservationService::class)->expireStale();

        $this->assertSame(1, $count);
        $this->assertSame(BookReservation::STATUS_EXPIRED, $reservation->fresh()->status);
    }
}
