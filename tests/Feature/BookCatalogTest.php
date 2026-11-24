<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function category(): Category
    {
        return Category::create([
            'name' => 'Teknologi',
            'slug' => 'teknologi',
            'description' => 'Buku teknologi.',
        ]);
    }

    private function book(array $overrides = []): Book
    {
        return Book::create(array_merge([
            'category_id' => $this->category()->id,
            'title' => 'Clean Code',
            'slug' => 'clean-code',
            'author' => 'Robert C. Martin',
            'isbn' => '9780132350884',
            'publisher' => 'Prentice Hall',
            'publish_year' => 2008,
            'price' => 285000,
            'stock' => 3,
            'available_stock' => 3,
            'cover_url' => null,
            'description' => 'Panduan menulis kode.',
            'status' => Book::STATUS_ACTIVE,
        ], $overrides));
    }

    public function test_admin_can_create_a_category(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Sejarah Nusantara',
                'description' => 'Buku sejarah Indonesia.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Sejarah Nusantara',
            'slug' => 'sejarah-nusantara',
        ]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Category::create(['name' => 'Sejarah', 'slug' => 'sejarah']);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Sejarah'])
            ->assertSessionHasErrors('name');
    }

    public function test_category_with_books_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $book = $this->book();

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $book->category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $book->category_id]);
    }

    public function test_admin_can_create_and_update_a_book(): void
    {
        $admin = User::factory()->admin()->create();
        $category = $this->category();

        $this->actingAs($admin)
            ->post(route('admin.books.store'), [
                'title' => 'The Pragmatic Programmer',
                'author' => 'Andrew Hunt & David Thomas',
                'isbn' => '9780135957035',
                'category_id' => $category->id,
                'publisher' => 'Pearson',
                'publish_year' => 1999,
                'price' => 295000,
                'stock' => 4,
                'description' => 'Panduan pengembangan perangkat lunak.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.books.index'));

        $book = Book::where('isbn', '9780135957035')->firstOrFail();
        $this->assertSame(4, $book->available_stock);

        $this->actingAs($admin)
            ->put(route('admin.books.update', $book), [
                'title' => 'The Pragmatic Programmer (Edisi 20 Tahun)',
                'author' => 'Andrew Hunt & David Thomas',
                'isbn' => '9780135957035',
                'category_id' => $category->id,
                'publisher' => 'Pearson',
                'publish_year' => 2019,
                'price' => 325000,
                'stock' => 5,
                'description' => 'Edisi diperbarui.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.books.index'));

        $book->refresh();
        $this->assertSame('The Pragmatic Programmer (Edisi 20 Tahun)', $book->title);
        $this->assertSame(5, $book->available_stock);
        $this->assertSame('325000.00', $book->price);
    }

    public function test_book_validation_rejects_missing_fields_and_bad_isbn(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.books.store'), [
                'title' => '',
                'author' => '',
                'category_id' => 999,
                'price' => -1,
                'stock' => -2,
                'status' => 'invalid',
                'isbn' => 'abc',
            ])
            ->assertSessionHasErrors(['title', 'author', 'category_id', 'price', 'stock', 'status', 'isbn']);
    }

    public function test_admin_can_delete_a_book_without_active_loans(): void
    {
        $admin = User::factory()->admin()->create();
        $book = $this->book();

        $this->actingAs($admin)
            ->delete(route('admin.books.destroy', $book))
            ->assertRedirect(route('admin.books.index'));

        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    public function test_book_with_active_loan_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->book();

        $loan = Loan::create([
            'code' => 'PJM-TEST-0001',
            'user_id' => $member->id,
            'borrowed_at' => today(),
            'due_at' => today()->addDays(7),
            'status' => Loan::STATUS_ACTIVE,
        ]);

        LoanItem::create([
            'loan_id' => $loan->id,
            'book_id' => $book->id,
            'title_snapshot' => $book->title,
            'price_snapshot' => $book->price,
            'status' => LoanItem::STATUS_ACTIVE,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.books.destroy', $book))
            ->assertSessionHasErrors('book');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'deleted_at' => null]);
    }

    public function test_admin_can_lookup_isbn_metadata_from_open_library(): void
    {
        Http::fake([
            'openlibrary.org/*' => Http::response([
                'ISBN:9780132350884' => [
                    'title' => 'Clean Code',
                    'authors' => [['name' => 'Robert C. Martin']],
                    'publishers' => [['name' => 'Prentice Hall']],
                    'publish_date' => '2008',
                    'cover' => ['large' => 'https://covers.openlibrary.org/b/id/123-L.jpg'],
                    'url' => 'https://openlibrary.org/works/OL17618370W',
                ],
            ]),
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson(route('admin.books.lookup', ['isbn' => '9780132350884']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('data.title', 'Clean Code')
            ->assertJsonPath('data.author', 'Robert C. Martin')
            ->assertJsonPath('data.source', 'Open Library');
    }

    public function test_invalid_isbn_returns_not_found_response(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson(route('admin.books.lookup', ['isbn' => '12345']))
            ->assertNotFound()
            ->assertJsonPath('found', false);
    }

    public function test_catalog_is_visible_and_searchable_to_members(): void
    {
        $member = User::factory()->create();
        $book = $this->book();

        $this->actingAs($member)
            ->get(route('catalog.index', ['q' => 'Clean']))
            ->assertOk()
            ->assertSee($book->title);

        $this->actingAs($member)
            ->get(route('catalog.show', $book))
            ->assertOk()
            ->assertSee('Clean Code');
    }
}
