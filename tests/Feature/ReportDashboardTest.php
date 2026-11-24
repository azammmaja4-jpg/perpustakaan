<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLibraryData;
use Tests\TestCase;

class ReportDashboardTest extends TestCase
{
    use CreatesLibraryData;
    use RefreshDatabase;

    public function test_admin_dashboard_renders(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Administrator');
    }

    public function test_member_dashboard_renders(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peminjaman Saya');
    }

    public function test_reports_page_and_csv_export_work(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook(['title' => 'Buku Laporan']);

        app(LoanService::class)->borrow($member, $book, $admin);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Laporan Perpustakaan');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export', [
                'from' => today()->startOfMonth()->toDateString(),
                'to' => today()->toDateString(),
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Kode,Anggota,Username,Buku', $csv);
        $this->assertStringContainsString('Buku Laporan', $csv);
    }

    public function test_reports_reject_invalid_date_range(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'from' => today()->toDateString(),
                'to' => today()->subDays(5)->toDateString(),
            ]))
            ->assertSessionHasErrors('to');
    }

    public function test_activity_log_page_renders(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $book = $this->createBook();

        app(LoanService::class)->borrow($member, $book, $admin);

        $this->actingAs($admin)
            ->get(route('admin.activities.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas');
    }
}
