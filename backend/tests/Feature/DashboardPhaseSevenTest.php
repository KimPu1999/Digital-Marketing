<?php

namespace Tests\Feature;

use App\Models\FinanceExpense;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPhaseSevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_finance_dashboard_reports_precision_safe_profitability_and_aging(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'finance-manager')->firstOrFail());
        $invoice = FinanceInvoice::create(['number' => 'INV-PHASE07', 'currency' => 'USD', 'total' => '1000.00', 'paid_amount' => '400.00', 'credit_amount' => '100.00', 'status' => 'issued', 'due_date' => today()->subDays(10), 'created_at' => now(), 'updated_at' => now()]);
        FinancePayment::create(['reference' => 'PAY-PHASE07', 'amount' => '400.00', 'currency' => 'USD', 'status' => 'confirmed', 'confirmed_at' => now(), 'paid_at' => now()]);
        FinanceExpense::create(['description' => 'Project delivery cost', 'amount' => '200.00', 'currency' => 'USD', 'status' => 'paid', 'expense_date' => today(), 'project_id' => null, 'paid_at' => now()]);
        DB::table('project_time_entries')->insert(['project_id' => DB::table('projects')->insertGetId(['identifier' => 'PRJ-PHASE07', 'name' => 'Finance project', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]), 'user_id' => $user->id, 'started_at' => now()->subHours(2), 'ended_at' => now(), 'duration_minutes' => 120, 'is_billable' => true, 'approval_status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/finance/dashboard?from='.today()->toDateString().'&to='.today()->toDateString())->assertOk()
            ->assertJsonPath('data.kpis.billed_revenue.USD', '1000.00')
            ->assertJsonPath('data.kpis.confirmed_payments.USD', '400.00')
            ->assertJsonPath('data.kpis.unallocated_payments.USD', '400.00')
            ->assertJsonPath('data.kpis.outstanding_receivables.USD', '500.00')
            ->assertJsonPath('data.kpis.overdue_receivables.USD', '500.00')
            ->assertJsonPath('data.kpis.approved_billable_hours', 2);
    }

    public function test_finance_pricing_returns_services_using_the_actual_title_column(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'finance-manager')->firstOrFail());
        Service::create([
            'title' => 'Search strategy',
            'slug' => 'search-strategy-phase-seven',
            'description' => 'A finance-priced service.',
            'status' => 'published',
        ]);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/finance/pricing')->assertOk()
            ->assertJsonPath('data.services.0.title', 'Search strategy')
            ->assertJsonPath('data.services.0.slug', 'search-strategy-phase-seven');
    }

    public function test_receivables_aging_includes_open_invoices_created_before_the_selected_period(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'finance-manager')->firstOrFail());
        FinanceInvoice::create([
            'number' => 'INV-PHASE07-HISTORICAL',
            'currency' => 'USD',
            'total' => '750.00',
            'paid_amount' => '0.00',
            'credit_amount' => '0.00',
            'status' => 'issued',
            'due_date' => today()->subDays(45),
            'created_at' => now()->subMonths(3),
            'updated_at' => now()->subMonths(3),
        ]);

        $this->actingAs($user, 'sanctum')->getJson('/api/admin/finance/dashboard?from='.today()->toDateString().'&to='.today()->toDateString())->assertOk()
            ->assertJsonPath('data.aging.USD.31_60', '750.00');
    }
}
