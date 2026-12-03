<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FinanceInvoice;
use App\Models\FinanceOrder;
use App\Models\Service;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseNineClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_customer_portal_scopes_projects_and_invoices_to_verified_client_membership(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $owned = Client::create(['identifier' => 'CLI-OWN01', 'full_name' => 'Owned client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-OTHER', 'full_name' => 'Other client', 'status' => 'active']);
        Project::create(['identifier' => 'PRJ-OWN01', 'name' => 'Owned project', 'client_id' => $owned->id, 'status' => 'active']);
        $otherProject = Project::create(['identifier' => 'PRJ-OTHER', 'name' => 'Other project', 'client_id' => $other->id, 'status' => 'active']);
        FinanceInvoice::create(['number' => 'INV-OWN01', 'client_id' => $owned->id, 'currency' => 'USD', 'total' => 100, 'status' => 'issued']);
        FinanceInvoice::create(['number' => 'INV-OTHER', 'client_id' => $other->id, 'currency' => 'USD', 'total' => 100, 'status' => 'issued']);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/projects')->assertOk()->assertJsonFragment(['name' => 'Owned project'])->assertJsonMissing(['name' => 'Other project']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/invoices')->assertOk()->assertJsonFragment(['number' => 'INV-OWN01'])->assertJsonMissing(['number' => 'INV-OTHER']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/projects/'.$otherProject->id)->assertNotFound();
    }

    public function test_unlinked_customer_gets_empty_onboarding_state_without_global_records(): void
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/dashboard')->assertOk()->assertJsonPath('data.membership.has_membership', false)->assertJsonPath('data.counts.projects', 0)->assertJsonPath('data.counts.campaigns', 0);
    }

    public function test_customer_can_create_a_scoped_support_ticket(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-TICKET01', 'full_name' => 'Ticket client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);

        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['subject' => 'Need help', 'description' => 'Please review this request.', 'category' => 'general', 'priority' => 'normal'])
            ->assertCreated()
            ->assertJsonPath('data.client_id', $client->id)
            ->assertJsonPath('data.status', 'open');

        $this->assertDatabaseHas('support_tickets', ['client_id' => $client->id, 'subject' => 'Need help', 'status' => 'open']);
        $this->assertSame(1, DB::table('support_tickets')->where('client_id', $client->id)->count());
    }

    public function test_support_response_keeps_membership_organizations_and_ticket_paginator_at_top_level(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $first = Client::create(['identifier' => 'CLI-RESP01', 'full_name' => 'Response client one', 'status' => 'active']);
        $second = Client::create(['identifier' => 'CLI-RESP02', 'full_name' => 'Response client two', 'status' => 'active']);
        DB::table('client_memberships')->insert([
            ['client_id' => $first->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'active', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['client_id' => $second->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'active', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets')
            ->assertOk()
            ->assertJsonPath('membership.has_membership', true)
            ->assertJsonCount(2, 'organizations')
            ->assertJsonStructure(['data' => ['data', 'current_page'], 'membership' => ['has_membership', 'client_count', 'email_verified'], 'organizations']);
    }

    public function test_customer_without_membership_cannot_create_a_support_ticket(): void
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());

        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['subject' => 'Blocked', 'description' => 'No membership'])
            ->assertForbidden()
            ->assertJsonPath('message', 'An active client membership is required before creating a support ticket.');
    }

    public function test_revoked_membership_does_not_fall_back_to_legacy_client_link(): void
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-REVOKED01', 'full_name' => 'Revoked client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        DB::table('client_memberships')->insert(['client_id' => $client->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'revoked', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/dashboard')->assertOk()->assertJsonPath('data.membership.has_membership', false);
        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['subject' => 'Blocked', 'description' => 'Revoked membership'])
            ->assertForbidden();
    }

    public function test_multiple_active_memberships_require_explicit_ticket_organization(): void
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $first = Client::create(['identifier' => 'CLI-MULTI01', 'full_name' => 'First client', 'status' => 'active']);
        $second = Client::create(['identifier' => 'CLI-MULTI02', 'full_name' => 'Second client', 'status' => 'active']);
        DB::table('client_memberships')->insert([
            ['client_id' => $first->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
            ['client_id' => $second->id, 'user_id' => $customer->id, 'role' => 'viewer', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['subject' => 'Choose client', 'description' => 'Organization required'])
            ->assertUnprocessable();
        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets', ['client_id' => $second->id, 'subject' => 'Selected client', 'description' => 'Organization selected'])
            ->assertCreated()->assertJsonPath('data.client_id', $second->id);
    }

    public function test_customer_can_read_and_reply_to_only_authorized_support_ticket(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $otherCustomer = User::factory()->create(['email_verified_at' => now()]);
        $otherCustomer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-DETAIL01', 'full_name' => 'Detail client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $otherClient = Client::create(['identifier' => 'CLI-DETAIL02', 'full_name' => 'Other detail client', 'user_id' => $otherCustomer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $ticket = DB::table('support_tickets')->insertGetId(['number' => 'TKT-DETAIL01', 'client_id' => $client->id, 'user_id' => $customer->id, 'subject' => 'Details', 'description' => 'Need details', 'category' => 'general', 'priority' => 'normal', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $otherTicket = DB::table('support_tickets')->insertGetId(['number' => 'TKT-DETAIL02', 'client_id' => $otherClient->id, 'user_id' => $otherCustomer->id, 'subject' => 'Other', 'description' => 'Other details', 'category' => 'general', 'priority' => 'normal', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets')->assertOk()->assertJsonPath('stats.total', 1)->assertJsonPath('stats.open', 1);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets/'.$ticket)->assertOk()->assertJsonPath('data.number', 'TKT-DETAIL01');
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/support-tickets/'.$otherTicket)->assertNotFound();
        $this->actingAs($customer, 'sanctum')->postJson('/api/client/support-tickets/'.$ticket.'/replies', ['body' => 'Here is more information.'])->assertCreated();
        $this->assertDatabaseHas('support_ticket_replies', ['ticket_id' => $ticket, 'user_id' => $customer->id, 'body' => 'Here is more information.', 'is_internal' => false]);
    }

    public function test_agency_can_assign_and_share_a_service_without_exposing_it_to_other_clients(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $other = User::factory()->create(['email_verified_at' => now()]);
        $other->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-SERVICE01', 'full_name' => 'Service client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        Client::create(['identifier' => 'CLI-SERVICE02', 'full_name' => 'Other service client', 'user_id' => $other->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $service = Service::create(['title' => 'Search strategy', 'slug' => 'search-strategy', 'description' => 'A shared service.', 'status' => 'published', 'published_at' => now()]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/service-assignments/clients?per_page=100')->assertOk()->assertJsonFragment(['identifier' => 'CLI-SERVICE01']);
        $payload = ['client_id' => $client->id, 'service_id' => $service->id, 'amount' => 500, 'currency' => 'USD', 'billing_frequency' => 'monthly', 'status' => 'active', 'client_visible' => true, 'idempotency_key' => 'assign-service-001'];
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/service-assignments', $payload)->assertCreated()->assertJsonPath('data.client_visible', true);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/services')->assertOk()->assertJsonFragment(['title' => 'Search strategy']);
        $this->actingAs($other, 'sanctum')->getJson('/api/client/services')->assertOk()->assertJsonMissing(['title' => 'Search strategy']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/service-assignments', $payload)->assertOk();
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/service-assignments', array_merge($payload, ['idempotency_key' => 'assign-service-002']))->assertConflict();
    }

    public function test_customer_order_detail_is_scoped_and_preserves_invoice_summary(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->roles()->attach(Role::where('slug', 'customer')->firstOrFail());
        $client = Client::create(['identifier' => 'CLI-ORDER01', 'full_name' => 'Order client', 'user_id' => $customer->id, 'membership_verified_at' => now(), 'status' => 'active']);
        $other = Client::create(['identifier' => 'CLI-ORDER02', 'full_name' => 'Other order client', 'status' => 'active']);
        $order = FinanceOrder::create(['number' => 'ORD-CLIENT01', 'client_id' => $client->id, 'currency' => 'USD', 'subtotal' => 100, 'total' => 100, 'payment_status' => 'pending', 'fulfillment_status' => 'pending', 'ordered_at' => now()]);
        FinanceOrder::create(['number' => 'ORD-OTHER01', 'client_id' => $other->id, 'currency' => 'USD', 'subtotal' => 900, 'total' => 900, 'payment_status' => 'paid', 'fulfillment_status' => 'completed', 'ordered_at' => now()]);
        FinanceInvoice::create(['number' => 'INV-ORDER01', 'client_id' => $client->id, 'order_id' => $order->id, 'currency' => 'USD', 'total' => 100, 'status' => 'issued']);

        $this->actingAs($customer, 'sanctum')->getJson('/api/client/orders')->assertOk()->assertJsonFragment(['number' => 'ORD-CLIENT01'])->assertJsonMissing(['number' => 'ORD-OTHER01']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/orders/'.$order->id)->assertOk()->assertJsonPath('data.number', 'ORD-CLIENT01')->assertJsonPath('data.invoice.number', 'INV-ORDER01')->assertJsonPath('actions.can_request_cancellation', true);
        $this->actingAs($customer, 'sanctum')->getJson('/api/client/orders/999999')->assertNotFound();
    }
}
