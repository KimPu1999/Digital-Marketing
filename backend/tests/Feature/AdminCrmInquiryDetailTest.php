<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrmInquiryDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_inquiry_detail_route_returns_contact_lead(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());
        $lead = Lead::create(['full_name' => 'Inquiry Example', 'email' => 'inquiry@example.test', 'subject' => 'Need help', 'message' => 'Please contact me.', 'status' => 'new', 'is_spam' => false]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/crm/inquiries/'.$lead->id)->assertOk()->assertJsonPath('data.id', $lead->id)->assertJsonPath('data.inquiry_type', 'contact');
    }
}
