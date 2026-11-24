<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_member(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.members.store'), [
                'name' => 'Anggota Baru',
                'username' => 'anggota_baru',
                'email' => 'baru@example.test',
                'role' => 'vvip',
                'status' => 'active',
                'phone' => '08123456789',
                'address' => 'Jl. Uji No. 1',
                'password' => 'Rahasia#123',
                'password_confirmation' => 'Rahasia#123',
            ])
            ->assertRedirect(route('admin.members.index'));

        $member = User::where('username', 'anggota_baru')->firstOrFail();

        $this->assertSame('vvip', $member->role);
        $this->assertTrue(Hash::check('Rahasia#123', $member->password));
    }

    public function test_member_creation_validates_unique_username_and_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['username' => 'sudah_ada']);

        $this->actingAs($admin)
            ->post(route('admin.members.store'), [
                'name' => 'Duplikat',
                'username' => 'sudah_ada',
                'email' => 'duplikat@example.test',
                'role' => 'pengguna',
                'status' => 'active',
                'password' => 'Rahasia#123',
                'password_confirmation' => 'Berbeda#123',
            ])
            ->assertSessionHasErrors(['username', 'password']);
    }

    public function test_admin_can_update_a_member_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['password' => 'Rahasia#123']);
        $oldPassword = $member->password;

        $this->actingAs($admin)
            ->put(route('admin.members.update', $member), [
                'name' => 'Nama Diperbarui',
                'username' => $member->username,
                'email' => $member->email,
                'role' => 'vvip',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.members.show', $member));

        $member->refresh();
        $this->assertSame('Nama Diperbarui', $member->name);
        $this->assertSame('vvip', $member->role);
        $this->assertSame($oldPassword, $member->password);
    }

    public function test_admin_cannot_downgrade_or_deactivate_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.members.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'pengguna',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)
            ->put(route('admin.members.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'role' => 'admin',
                'status' => 'inactive',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_cannot_delete_self_or_member_with_history(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBookFor($member);

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', $admin))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', $member))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $member->id]);
        $this->assertNotNull($book);
    }

    public function test_member_can_update_own_profile(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'username' => 'username_baru',
                'email' => 'baru@example.test',
                'phone' => '0899999999',
                'address' => 'Jl. Baru No. 2',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame('Nama Baru', $member->name);
        $this->assertSame('username_baru', $member->username);
        $this->assertSame('baru@example.test', $member->email);
    }

    public function test_member_can_change_password_with_current_password(): void
    {
        $member = User::factory()->create(['password' => 'Rahasia#123']);

        $this->actingAs($member)
            ->put(route('profile.update'), [
                'name' => $member->name,
                'username' => $member->username,
                'email' => $member->email,
                'current_password' => 'Rahasia#123',
                'password' => 'PasswordBaru#456',
                'password_confirmation' => 'PasswordBaru#456',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('PasswordBaru#456', $member->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $member = User::factory()->create(['password' => 'Rahasia#123']);

        $this->actingAs($member)
            ->put(route('profile.update'), [
                'name' => $member->name,
                'username' => $member->username,
                'email' => $member->email,
                'current_password' => 'Salah#123',
                'password' => 'PasswordBaru#456',
                'password_confirmation' => 'PasswordBaru#456',
            ])
            ->assertSessionHasErrors('current_password');
    }

    private function createBookFor(User $member)
    {
        $book = $this->makeBook();
        $loan = $member->loans()->create([
            'code' => 'PJM-HISTORY-'.uniqid(),
            'borrowed_at' => today(),
            'due_at' => today()->addDays(7),
            'status' => 'returned',
            'returned_at' => today(),
        ]);
        $loan->items()->create([
            'book_id' => $book->id,
            'title_snapshot' => $book->title,
            'price_snapshot' => $book->price,
            'status' => 'returned',
            'returned_at' => today(),
        ]);

        return $book;
    }

    private function makeBook()
    {
        $category = \App\Models\Category::create([
            'name' => 'Kategori Riwayat',
            'slug' => 'kategori-riwayat',
        ]);

        return \App\Models\Book::create([
            'category_id' => $category->id,
            'title' => 'Buku Riwayat',
            'slug' => 'buku-riwayat',
            'author' => 'Penulis',
            'price' => 100000,
            'stock' => 1,
            'available_stock' => 1,
            'status' => 'active',
        ]);
    }
}
