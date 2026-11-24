<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_admin_can_export_books_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Fiksi', 'slug' => 'fiksi']);
        $this->createBook(['category_id' => $category->id, 'title' => 'Buku Fiksi 1']);
        $this->createBook(['category_id' => $category->id, 'title' => 'Buku Fiksi 2']);
        $this->createBook(['category_id' => $category->id, 'title' => 'Buku Fiksi 3']);

        $response = $this->actingAs($admin)
            ->get(route('admin.books.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Fiksi', $response->streamedContent());
    }

    public function test_member_cannot_export_books(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.books.export'))
            ->assertForbidden();
    }

    public function test_admin_can_import_books_from_csv(): void
    {
        $admin = User::factory()->admin()->create();
        Category::create(['name' => 'Fiksi', 'slug' => 'fiksi']);

        $csv = "kategori,judul,pengarang,isbn,penerbit,tahun_terbit,harga,stok,stok_tersedia,deskripsi,url_referensi,status\n";
        $csv .= "Fiksi,\"Laskar Pelangi\",\"Andrea Hirata\",\"9786028987001\",\"Bentang Pustaka\",2005,75000,5,5,\"Cerita Belitung\",\"https://openlibrary.org/...\",active\n";

        $response = $this->actingAs($admin)
            ->post(route('admin.books.import'), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('books.csv', $csv),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'title' => 'Laskar Pelangi',
            'isbn' => '9786028987001',
        ]);
    }

    public function test_admin_can_export_members_csv(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create(['role' => 'pengguna']);

        $response = $this->actingAs($admin)
            ->get(route('admin.members.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_member_cannot_export_members(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.members.export'))
            ->assertForbidden();
    }

    public function test_admin_can_import_members_from_csv(): void
    {
        $admin = User::factory()->admin()->create();

        $csv = "nama,username,email,password,role,status,telepon,alamat\n";
        $csv .= "Andi Saputra,andi01,andi@example.com,Andi#2026,pengguna,active,08123456789,\"Jl. Merdeka No. 1\"\n";

        $response = $this->actingAs($admin)
            ->post(route('admin.members.import'), [
                'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('members.csv', $csv),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'andi01',
            'email' => 'andi@example.com',
            'role' => 'pengguna',
        ]);
    }
}
