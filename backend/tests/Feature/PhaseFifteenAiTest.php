<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFifteenAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Config::set('ai.driver', 'fake');
        Config::set('ai.openai.model', 'test-model');
        AiProvider::create(['slug' => 'openai', 'name' => 'OpenAI test adapter', 'driver' => 'fake', 'credential_env' => 'OPENAI_API_KEY', 'is_enabled' => true]);
        AiModel::create(['provider_id' => AiProvider::firstOrFail()->id, 'identifier' => 'test-model', 'display_name' => 'Test model', 'capabilities' => ['text', 'streaming'], 'pricing' => ['input_per_1k' => 0, 'output_per_1k' => 0]]);
    }

    public function test_ai_dashboard_and_provider_responses_are_real_and_secret_safe(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/ai/dashboard')->assertOk()->assertJsonPath('data.requests', 0);
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/ai/providers')->assertOk()->assertJsonMissing(['OPENAI_API_KEY' => 'secret'])->assertJsonPath('data.0.credential_env', 'OPENAI_API_KEY');
    }

    public function test_fake_adapter_persists_private_chat_and_usage_without_claiming_live_verification(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/ai/chat', ['message' => 'Draft a short campaign brief.'])->assertOk();
        $response->assertJsonPath('data.message.role', 'assistant')->assertJsonPath('data.generation.status', 'completed');
        $this->assertDatabaseHas('ai_conversations', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('ai_usage_records', ['status' => 'completed', 'provider' => 'openai']);
        $this->assertDatabaseMissing('ai_generations', ['metadata->live_provider_verified' => true]);
    }

    public function test_streaming_chat_emits_sse_events_and_persists_the_completed_message(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->post('/api/admin/ai/chat/stream', ['message' => 'Stream a campaign brief.']);

        $response->assertOk()->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');
        $this->assertStringContainsString('event: delta', $response->streamedContent());
        $this->assertStringContainsString('event: completed', $response->streamedContent());
        $this->assertDatabaseHas('ai_messages', ['role' => 'assistant', 'status' => 'completed']);
    }

    public function test_ai_permissions_and_private_conversations_are_enforced(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $staff->roles()->attach(Role::where('slug', 'sales-representative')->firstOrFail());
        $this->actingAs($staff, 'sanctum')->getJson('/api/admin/ai/dashboard')->assertForbidden();

        $owner = $this->admin();
        $conversation = $this->actingAs($owner, 'sanctum')->postJson('/api/admin/ai/conversations', ['title' => 'Private'])->assertCreated()->json('data');
        $other = $this->admin('other-admin@example.test');
        $this->actingAs($other, 'sanctum')->getJson('/api/admin/ai/conversations/'.$conversation['id'])->assertNotFound();
    }

    public function test_text_knowledge_documents_are_private_and_approval_payloads_are_immutable(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $base = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/ai/knowledge-bases', ['name' => 'Internal playbook', 'visibility' => 'internal'])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->post('/api/admin/ai/knowledge-bases/'.$base['id'].'/documents', ['file' => UploadedFile::fake()->createWithContent('playbook.txt', "Approved campaign guidance\n\nUse human review.")])->assertCreated()->assertJsonPath('data.status', 'processed');
        $this->assertDatabaseHas('ai_document_chunks', ['content' => 'Approved campaign guidance']);

        $approval = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/ai/approvals', ['action_type' => 'cms.publish', 'payload' => ['content_id' => 10]])->assertCreated()->json('data');
        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/ai/approvals/'.$approval['id'].'/decision', ['decision' => 'approved', 'payload' => ['content_id' => 11]])->assertStatus(409);
        $this->assertDatabaseHas('ai_approvals', ['id' => $approval['id'], 'status' => 'pending']);
    }

    private function admin(string $email = 'ai-admin@example.test'): User
    {
        $admin = User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        return $admin;
    }
}
