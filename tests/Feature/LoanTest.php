<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_member_can_borrow_an_available_book(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 3, 'available_stock' => 3]);

        $response = $this->actingAs($member)
            ->post(route('loans.store'), ['book_id' => $book->id]);

        $loan = Loan::firstOrFail();

        $response->assertRedirect(route('loans.show', $loan));
        $this->assertSame($member->id, $loan->user_id);
        $this->assertSame(Loan::STATUS_ACTIVE, $loan->status);
        $this->assertSame(today()->addDays(7)->toDateString(), $loan->due_at->toDateString());
        $this->assertSame(2, $book->fresh()->available_stock);
        $this->assertDatabaseHas('loan_items', [
            'loan_id' => $loan->id,
            'book_id' => $book->id,
            'status' => LoanItem::STATUS_ACTIVE,
        ]);
    }

    public function test_regular_member_cannot_exceed_two_active_loans(): void
    {
        $member = User::factory()->create();
        $first = $this->createBook();
        $second = $this->createBook();
        $third = $this->createBook();

        $this->actingAs($member)->post(route('loans.store'), ['book_id' => $first->id])->assertRedirect();
        $this->actingAs($member)->post(route('loans.store'), ['book_id' => $second->id])->assertRedirect();

        $this->actingAs($member)
            ->post(route('loans.store'), ['book_id' => $third->id])
            ->assertSessionHasErrors('book');

        $this->assertSame(2, $member->loans()->count());
        $this->assertSame(3, $third->fresh()->available_stock);
    }

    public function test_vvip_borrow_limit_is_five(): void
    {
        $vvip = User::factory()->vvip()->create();
        $this->assertSame(5, $vvip->borrowLimit());

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($vvip)->post(route('loans.store'), ['book_id' => $this->createBook()->id])->assertRedirect();
        }

        $extra = $this->createBook();

        $this->actingAs($vvip)
            ->post(route('loans.store'), ['book_id' => $extra->id])
            ->assertSessionHasErrors('book');

        $this->assertSame(5, $vvip->loans()->count());
    }

    public function test_member_cannot_borrow_the_same_book_twice(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook();

        $this->actingAs($member)->post(route('loans.store'), ['book_id' => $book->id])->assertRedirect();

        $this->actingAs($member)
            ->post(route('loans.store'), ['book_id' => $book->id])
            ->assertSessionHasErrors('book');

        $this->assertSame(1, $member->loans()->count());
    }

    public function test_member_cannot_borrow_when_stock_is_empty(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 1, 'available_stock' => 0]);

        $this->actingAs($member)
            ->post(route('loans.store'), ['book_id' => $book->id])
            ->assertSessionHasErrors('book');

        $this->assertSame(0, $member->loans()->count());
    }

    public function test_admin_can_create_a_loan_for_a_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook();

        $this->actingAs($admin)
            ->post(route('admin.loans.store'), [
                'user_id' => $member->id,
                'book_id' => $book->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('loans', [
            'user_id' => $member->id,
            'processed_by' => $admin->id,
            'status' => Loan::STATUS_ACTIVE,
        ]);
        $this->assertSame(2, $book->fresh()->available_stock);
    }

    public function test_admin_can_return_a_book_and_stock_is_restored(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook(['stock' => 2, 'available_stock' => 2]);

        $loan = app(LoanService::class)->borrow($member, $book, $admin);
        $this->assertSame(1, $book->fresh()->available_stock);

        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan), ['notes' => 'Dikembalikan tepat waktu.'])
            ->assertRedirect();

        $loan->refresh();
        $this->assertSame(Loan::STATUS_RETURNED, $loan->status);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame(2, $book->fresh()->available_stock);
        $this->assertSame(0, $loan->fines()->count());
    }

    public function test_late_return_creates_a_late_fine_for_regular_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook();

        $loan = app(LoanService::class)->borrow($member, $book, $admin);
        $loan->update([
            'borrowed_at' => today()->subDays(12),
            'due_at' => today()->subDays(5),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan))
            ->assertRedirect();

        $fine = Fine::where('loan_id', $loan->id)->firstOrFail();

        $this->assertSame(Fine::TYPE_LATE, $fine->type);
        $this->assertSame(5, $fine->days_late);
        $this->assertSame('15000.00', $fine->amount);
        $this->assertSame(Fine::STATUS_UNPAID, $fine->status);
        $this->assertSame(5, $loan->fresh()->lateDays());
    }

    public function test_vvip_late_return_is_waived_and_creates_no_fine(): void
    {
        $admin = User::factory()->admin()->create();
        $vvip = User::factory()->vvip()->create();
        $book = $this->createBook();

        $loan = app(LoanService::class)->borrow($vvip, $book, $admin);
        $loan->update([
            'borrowed_at' => today()->subDays(14),
            'due_at' => today()->subDays(7),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan))
            ->assertRedirect();

        $this->assertSame(0, Fine::where('loan_id', $loan->id)->count());
        $this->assertSame(7, $loan->fresh()->lateDays());
    }

    public function test_lost_book_creates_compensation_fine_from_price_snapshot(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook(['price' => 150000, 'stock' => 3, 'available_stock' => 3]);

        $loan = app(LoanService::class)->borrow($member, $book, $admin);
        $book->update(['price' => 999000]);

        $this->actingAs($admin)
            ->post(route('admin.loans.lost', $loan), ['notes' => 'Hilang di perjalanan.'])
            ->assertRedirect();

        $fine = Fine::where('loan_id', $loan->id)->where('type', Fine::TYPE_LOST)->firstOrFail();

        $this->assertSame('150000.00', $fine->amount);
        $this->assertSame(Loan::STATUS_LOST, $loan->fresh()->status);
        $this->assertSame(LoanItem::STATUS_LOST, $loan->items()->first()->status);
        $this->assertSame(2, $book->fresh()->stock);
        $this->assertSame(2, $book->fresh()->available_stock);
    }

    public function test_member_can_borrow_multiple_books_in_one_transaction(): void
    {
        $member = User::factory()->create();
        $first = $this->createBook(['stock' => 2, 'available_stock' => 2]);
        $second = $this->createBook(['stock' => 4, 'available_stock' => 4]);

        $response = $this->actingAs($member)
            ->post(route('loans.store'), ['book_ids' => [$first->id, $second->id]]);

        $loan = Loan::firstOrFail();

        $response->assertRedirect(route('loans.show', $loan));
        $this->assertSame(1, Loan::count());
        $this->assertSame(2, $loan->items()->count());
        $this->assertSame(1, $first->fresh()->available_stock);
        $this->assertSame(3, $second->fresh()->available_stock);
        $this->assertDatabaseHas('loan_items', ['loan_id' => $loan->id, 'book_id' => $first->id]);
        $this->assertDatabaseHas('loan_items', ['loan_id' => $loan->id, 'book_id' => $second->id]);
    }

    public function test_multi_book_request_over_quota_is_rejected_atomically(): void
    {
        $member = User::factory()->create();
        $books = [$this->createBook(), $this->createBook(), $this->createBook()];

        $this->actingAs($member)
            ->post(route('loans.store'), ['book_ids' => array_map(fn ($book) => $book->id, $books)])
            ->assertSessionHasErrors('book');

        $this->assertSame(0, Loan::count());
        foreach ($books as $book) {
            $this->assertSame(3, $book->fresh()->available_stock);
        }
    }

    public function test_duplicate_books_in_one_request_are_rejected(): void
    {
        $member = User::factory()->create();
        $book = $this->createBook();

        $this->actingAs($member)
            ->post(route('loans.store'), ['book_ids' => [$book->id, $book->id]])
            ->assertSessionHasErrors('book_ids.1');

        $this->assertSame(0, Loan::count());
        $this->assertSame(3, $book->fresh()->available_stock);
    }

    public function test_admin_can_create_a_multi_book_loan_for_a_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->vvip()->create();
        $books = [$this->createBook(), $this->createBook(), $this->createBook()];

        $this->actingAs($admin)
            ->post(route('admin.loans.store'), [
                'user_id' => $member->id,
                'book_ids' => array_map(fn ($book) => $book->id, $books),
            ])
            ->assertRedirect();

        $loan = Loan::firstOrFail();
        $this->assertSame(3, $loan->items()->count());
        $this->assertSame($admin->id, $loan->processed_by);
        $this->assertSame($member->id, $loan->user_id);
    }

    public function test_member_can_open_the_multi_book_borrow_page(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('loans.create'))
            ->assertOk()
            ->assertSee('Pilih Buku')
            ->assertSee('Simpan Peminjaman');
    }

    public function test_member_cannot_view_another_members_loan(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = $this->createBook();

        $loan = app(LoanService::class)->borrow($owner, $book, $admin);

        $this->actingAs($owner)->get(route('loans.show', $loan))->assertOk();
        $this->actingAs($other)->get(route('loans.show', $loan))->assertForbidden();
    }

    public function test_returning_an_already_returned_loan_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook();

        $loan = app(LoanService::class)->borrow($member, $book, $admin);
        app(LoanService::class)->returnLoan($loan, $admin);

        $this->actingAs($admin)
            ->post(route('admin.loans.return', $loan))
            ->assertSessionHasErrors('loan');
    }
}
