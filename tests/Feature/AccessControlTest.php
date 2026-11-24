<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.books.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.members.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk();
    }

    public function test_regular_member_cannot_access_admin_pages(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('admin.books.index'))
            ->assertForbidden();

        $this->actingAs($member)
            ->post(route('admin.categories.store'), ['name' => 'Terlarang'])
            ->assertForbidden();

        $this->actingAs($member)
            ->get(route('admin.activities.index'))
            ->assertForbidden();
    }

    public function test_vvip_also_cannot_access_admin_pages(): void
    {
        $vvip = User::factory()->vvip()->create();

        $this->actingAs($vvip)
            ->get(route('admin.members.index'))
            ->assertForbidden();
    }

    public function test_inactive_session_is_logged_out_by_active_middleware(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member);

        $member->update(['status' => 'inactive']);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_member_can_access_own_operational_pages(): void
    {
        $member = User::factory()->create();
        $category = Category::create(['name' => 'Umum', 'slug' => 'umum']);

        $this->assertNotNull($category);

        $this->actingAs($member)->get(route('dashboard'))->assertOk();
        $this->actingAs($member)->get(route('catalog.index'))->assertOk();
        $this->actingAs($member)->get(route('loans.index'))->assertOk();
        $this->actingAs($member)->get(route('fines.index'))->assertOk();
        $this->actingAs($member)->get(route('profile.edit'))->assertOk();
    }
}
