<?php

namespace App\Services;

use App\Models\CommerceProviderDefinition;
use App\Models\SocialProviderDefinition;
use App\Models\User;

final class UnifiedModuleRegistry
{
    /** @return array<int, array<string, mixed>> */
    public function modules(): array
    {
        $modules = [
            ['id' => 'identity', 'name' => 'Identity and access', 'domain' => 'platform', 'version' => '1.0', 'dependencies' => [], 'permission' => 'users.manage', 'route' => '/admin/security', 'status' => 'available', 'configuration' => []],
            ['id' => 'crm', 'name' => 'CRM and customer data', 'domain' => 'customer', 'version' => '1.0', 'dependencies' => ['identity'], 'permission' => 'crm.read', 'route' => '/admin/crm', 'status' => 'available', 'configuration' => []],
            ['id' => 'marketing', 'name' => 'Marketing workspace', 'domain' => 'marketing', 'version' => '1.0', 'dependencies' => ['crm'], 'permission' => 'marketing.read', 'route' => '/admin/marketing', 'status' => 'available', 'configuration' => []],
            ['id' => 'analytics', 'name' => 'Business intelligence', 'domain' => 'intelligence', 'version' => '1.0', 'dependencies' => ['identity'], 'permission' => 'analytics.dashboard.view', 'route' => '/admin/analytics', 'status' => 'available', 'configuration' => []],
            ['id' => 'projects', 'name' => 'Project operations', 'domain' => 'operations', 'version' => '1.0', 'dependencies' => ['crm'], 'permission' => 'projects.read', 'route' => '/admin/projects', 'status' => 'available', 'configuration' => []],
            ['id' => 'resource_operations', 'name' => 'Resource operations', 'domain' => 'operations', 'version' => '1.0', 'dependencies' => ['projects', 'identity'], 'permission' => 'operations.dashboard.view', 'route' => '/admin/operations', 'status' => 'available', 'configuration' => []],
            ['id' => 'finance', 'name' => 'Finance and billing', 'domain' => 'finance', 'version' => '1.0', 'dependencies' => ['identity'], 'permission' => 'finance.dashboard.read', 'route' => '/admin/finance', 'status' => 'available', 'configuration' => []],
            ['id' => 'commerce', 'name' => 'Commerce intelligence', 'domain' => 'revenue', 'version' => '1.0', 'dependencies' => ['finance', 'crm'], 'permission' => 'commerce.platform.view', 'route' => '/admin/commerce', 'status' => CommerceProviderDefinition::where('status', '!=', 'configuration_required')->exists() ? 'available' : 'configuration_required', 'configuration' => CommerceProviderDefinition::where('status', 'configuration_required')->pluck('slug')->values()->all()],
            ['id' => 'advertising', 'name' => 'Advertising', 'domain' => 'marketing', 'version' => '1.0', 'dependencies' => ['analytics'], 'permission' => 'advertising.dashboard.view', 'route' => '/admin/advertising', 'status' => 'configuration_required', 'configuration' => ['official provider adapters and approved accounts']],
            ['id' => 'seo', 'name' => 'SEO intelligence', 'domain' => 'marketing', 'version' => '1.0', 'dependencies' => ['analytics'], 'permission' => 'seo.intelligence.view', 'route' => '/admin/seo-intelligence', 'status' => 'configuration_required', 'configuration' => ['verified properties and provider connections']],
            ['id' => 'social', 'name' => 'Social media', 'domain' => 'marketing', 'version' => '1.0', 'dependencies' => ['analytics'], 'permission' => 'social.platform.view', 'route' => '/admin/social', 'status' => SocialProviderDefinition::where('status', '!=', 'configuration_required')->exists() ? 'available' : 'configuration_required', 'configuration' => SocialProviderDefinition::where('status', 'configuration_required')->pluck('slug')->values()->all()],
            ['id' => 'websites', 'name' => 'Website builder and CRO', 'domain' => 'marketing', 'version' => '1.0', 'dependencies' => ['crm'], 'permission' => 'websites.view', 'route' => '/admin/websites', 'status' => 'available', 'configuration' => []],
            ['id' => 'ai', 'name' => 'AI agents and governance', 'domain' => 'intelligence', 'version' => '1.0', 'dependencies' => ['identity', 'analytics'], 'permission' => 'ai.dashboard.view', 'route' => '/admin/ai', 'status' => 'configuration_required', 'configuration' => ['approved AI provider and model configuration']],
            ['id' => 'security', 'name' => 'Security and governance', 'domain' => 'platform', 'version' => '1.0', 'dependencies' => ['identity'], 'permission' => 'security.dashboard.view', 'route' => '/admin/security', 'status' => 'available', 'configuration' => []],
        ];
        $ids = collect($modules)->pluck('id')->all();
        return collect($modules)->map(function (array $module) use ($ids): array {
            $missing = array_values(array_diff($module['dependencies'], $ids));
            $module['dependency_status'] = $missing === [] ? 'satisfied' : 'missing';
            $module['missing_dependencies'] = $missing;
            if ($missing !== []) $module['status'] = 'blocked';
            return $module;
        })->all();
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        $modules = collect($this->modules());
        return ['total' => $modules->count(), 'available' => $modules->where('status', 'available')->count(), 'configuration_required' => $modules->where('status', 'configuration_required')->count(), 'blocked' => $modules->where('status', 'blocked')->count(), 'dependency_gaps' => $modules->where('dependency_status', 'missing')->count()];
    }
}
