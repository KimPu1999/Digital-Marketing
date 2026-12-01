<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FinanceSubscription;
use App\Models\Role;
use App\Models\User;
use App\Services\UnifiedModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminAdministrationController extends Controller
{
    private const SETTINGS = [
        'application_name' => ['category' => 'general', 'type' => 'string', 'default' => 'Northstar Digital', 'description' => 'Platform display name.'],
        'default_timezone' => ['category' => 'regional', 'type' => 'timezone', 'default' => 'Asia/Yangon', 'description' => 'Default timezone for new workspaces.'],
        'default_language' => ['category' => 'regional', 'type' => 'language', 'default' => 'en', 'description' => 'Default interface language.'],
        'default_currency' => ['category' => 'regional', 'type' => 'currency', 'default' => 'USD', 'description' => 'Default currency for new records; historical values are unchanged.'],
        'public_registration_enabled' => ['category' => 'access', 'type' => 'boolean', 'default' => false, 'description' => 'Whether public account registration is enabled.'],
        'support_email' => ['category' => 'general', 'type' => 'email', 'default' => 'hello@northstardigital.test', 'description' => 'Approved support contact address.'],
    ];

    public function overview(UnifiedModuleRegistry $registry): mixed
    {
        return response()->json(['data' => [
            'environment' => app()->environment(), 'observed_at' => now()->toIso8601String(), 'timezone' => config('app.timezone'),
            'counts' => ['tenants' => Client::count(), 'active_tenants' => Client::where('status', 'active')->count(), 'suspended_tenants' => Client::where('status', 'suspended')->count(), 'users' => User::count(), 'active_users' => User::where('status', 'active')->count(), 'roles' => Role::count(), 'active_subscriptions' => FinanceSubscription::whereIn('status', ['active', 'trialing'])->count()],
            'modules' => $registry->summary(), 'module_registry' => $registry->modules(),
            'operations' => ['queue_pending' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : null, 'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null, 'storage_writable' => is_writable(storage_path()), 'storage_disk' => config('filesystems.default')],
            'boundaries' => ['unavailable_metrics' => 'remain null or configuration_required; they are not represented as healthy or zero.', 'settings_precedence' => 'deployment environment > platform > tenant > organization/workspace > user; lower scopes cannot weaken platform security minimums.'],
        ]]);
    }

    public function settings(): mixed
    {
        $values = DB::table('scoped_admin_settings')->where(['scope_type' => 'platform', 'scope_id' => 0])->pluck('value', 'key');
        return response()->json(['data' => collect(self::SETTINGS)->map(function (array $definition, string $key) use ($values): array { $value = $values->get($key); return ['key' => $key] + $definition + ['value' => $value === null ? $definition['default'] : json_decode((string) $value, true)]; })->values()]);
    }

    public function updateSetting(Request $request, string $key): mixed
    {
        abort_unless(array_key_exists($key, self::SETTINGS), 404, 'Unknown platform setting.');
        $definition = self::SETTINGS[$key];
        $rules = match ($definition['type']) { 'boolean' => ['required', 'boolean'], 'timezone' => ['required', 'timezone'], 'language' => ['required', Rule::in(['en', 'my'])], 'currency' => ['required', 'regex:/^[A-Z]{3}$/'], 'email' => ['required', 'email', 'max:255'], default => ['required', 'string', 'max:160'] };
        $value = $request->validate(['value' => $rules])['value'];
        $row = DB::table('scoped_admin_settings')->where(['scope_type' => 'platform', 'scope_id' => 0, 'key' => $key])->first();
        $version = ((int) ($row->version ?? 0)) + 1;
        DB::table('scoped_admin_settings')->updateOrInsert(['scope_type' => 'platform', 'scope_id' => 0, 'key' => $key], ['value' => json_encode($value, JSON_THROW_ON_ERROR), 'version' => $version, 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => $row?->created_at ?? now()]);
        $this->audit($request, 'admin.platform_setting.updated', $key, ['version' => $version]);
        return response()->json(['data' => ['key' => $key, 'value' => $value, 'version' => $version]]);
    }

    private function audit(Request $request, string $action, string $key, array $metadata): void
    { DB::table('audit_logs')->insert(['user_id' => $request->user()->id, 'auditable_type' => 'scoped_admin_settings', 'auditable_id' => 0, 'action' => $action, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => json_encode(['key' => $key] + $metadata), 'created_at' => now(), 'updated_at' => now()]); }
}
