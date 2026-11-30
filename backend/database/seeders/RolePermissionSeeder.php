<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'services.read' => 'Read services', 'services.manage' => 'Manage services',
            'packages.read' => 'Read packages', 'packages.manage' => 'Manage packages',
            'portfolio.read' => 'Read portfolio', 'portfolio.manage' => 'Manage portfolio',
            'blog.read' => 'Read blog', 'blog.manage' => 'Manage blog',
            'faqs.read' => 'Read FAQs', 'faqs.manage' => 'Manage FAQs',
            'testimonials.manage' => 'Manage testimonials', 'content.manage' => 'Manage content',
            'media.manage' => 'Manage media', 'navigation.manage' => 'Manage navigation',
            'leads.read' => 'Read leads', 'leads.manage' => 'Manage leads',
            'pages.read' => 'Read pages', 'pages.manage' => 'Manage pages', 'pages.publish' => 'Publish pages',
            'users.manage' => 'Manage users', 'settings.manage' => 'Manage site settings', 'audit.read' => 'Read audit logs',
            'crm.read' => 'Read CRM records', 'crm.manage' => 'Manage CRM records', 'crm.convert' => 'Convert CRM leads', 'crm.export' => 'Export CRM records',
            'projects.read' => 'Read projects', 'projects.view_all' => 'View all projects', 'projects.manage' => 'Manage projects', 'projects.archive' => 'Archive projects',
            'projects.team' => 'Manage project teams', 'projects.tasks' => 'Manage project tasks', 'projects.tasks.assign' => 'Assign project tasks',
            'projects.milestones' => 'Manage project milestones', 'projects.time' => 'Track project time', 'projects.time.view_all' => 'View all project time',
            'projects.timesheets.approve' => 'Approve project timesheets', 'projects.budget' => 'Manage project budgets',
            'projects.expenses' => 'Submit project expenses', 'projects.expenses.approve' => 'Approve project expenses',
            'projects.documents' => 'Manage project documents', 'projects.deliverables' => 'Manage project deliverables', 'projects.deliverables.review' => 'Review project deliverables',
            'projects.approvals' => 'Manage project approvals', 'projects.approvals.manage' => 'Decide project approvals',
            'projects.risks' => 'Manage project risks', 'projects.issues' => 'Manage project issues', 'projects.complete' => 'Complete projects',
            'projects.export' => 'Export project reports',
            'marketing.read' => 'Read marketing workspace', 'marketing.view_all' => 'View all marketing records',
            'marketing.campaigns.create' => 'Create marketing campaigns', 'marketing.campaigns.edit' => 'Edit marketing campaigns',
            'marketing.metrics.manage' => 'Manage campaign metrics', 'marketing.approvals.request' => 'Request marketing approvals', 'marketing.approvals.decide' => 'Decide marketing approvals',
            'marketing.seo.manage' => 'Manage SEO records', 'marketing.seo.audit' => 'Run authorized SEO audits',
            'marketing.integrations.read' => 'View marketing integrations', 'marketing.integrations.manage' => 'Manage marketing integrations',
            'marketing.social.create' => 'Create social posts', 'marketing.social.publish' => 'Publish social posts',
            'marketing.email.subscribers' => 'Manage email subscribers', 'marketing.email.templates' => 'Manage email templates',
            'marketing.email.campaigns' => 'Manage email campaigns', 'marketing.email.send' => 'Send email campaigns',
            'marketing.audiences.manage' => 'Manage marketing audiences', 'marketing.experiments.manage' => 'Manage marketing experiments',
            'marketing.utm.manage' => 'Manage UTM links', 'marketing.automation.manage' => 'Manage marketing automations', 'marketing.automation.execute' => 'Execute marketing automations',
            'marketing.reports.read' => 'Read marketing reports', 'marketing.reports.manage' => 'Manage marketing reports', 'marketing.reports.publish' => 'Publish client marketing reports',
            'marketing.settings.read' => 'Read marketing settings', 'marketing.settings.manage' => 'Manage marketing settings', 'marketing.export' => 'Export marketing data',
        ];
        $permissionModels = collect($permissions)->mapWithKeys(fn ($name, $slug) => [$slug => Permission::firstOrCreate(['slug' => $slug], ['name' => $name])]);
        $roles = [
            'super-admin' => ['name' => 'Super Admin', 'permissions' => array_keys($permissions)],
            'content-editor' => ['name' => 'Content Editor', 'permissions' => ['services.read', 'services.manage', 'packages.read', 'packages.manage', 'portfolio.read', 'portfolio.manage', 'blog.read', 'blog.manage', 'faqs.read', 'faqs.manage', 'testimonials.manage', 'media.manage', 'navigation.manage', 'pages.read', 'pages.manage']],
            'sales-manager' => ['name' => 'Sales Manager', 'permissions' => ['services.read', 'packages.read', 'portfolio.read', 'blog.read', 'faqs.read', 'leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.view_all', 'projects.manage', 'projects.archive', 'projects.team', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.time.view_all', 'projects.timesheets.approve', 'projects.budget', 'projects.expenses', 'projects.expenses.approve', 'projects.documents', 'projects.deliverables', 'projects.deliverables.review', 'projects.approvals', 'projects.approvals.manage', 'projects.risks', 'projects.issues', 'projects.complete', 'projects.export', 'marketing.read', 'marketing.view_all', 'marketing.campaigns.create', 'marketing.campaigns.edit', 'marketing.metrics.manage', 'marketing.approvals.request', 'marketing.approvals.decide', 'marketing.seo.manage', 'marketing.seo.audit', 'marketing.integrations.read', 'marketing.integrations.manage', 'marketing.social.create', 'marketing.social.publish', 'marketing.email.subscribers', 'marketing.email.templates', 'marketing.email.campaigns', 'marketing.email.send', 'marketing.audiences.manage', 'marketing.experiments.manage', 'marketing.utm.manage', 'marketing.automation.manage', 'marketing.automation.execute', 'marketing.reports.read', 'marketing.reports.manage', 'marketing.reports.publish', 'marketing.settings.read', 'marketing.settings.manage', 'marketing.export']],
            'sales-representative' => ['name' => 'Sales Representative', 'permissions' => ['leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.expenses', 'projects.documents', 'projects.deliverables', 'projects.risks', 'projects.issues']],
            'content-publisher' => ['name' => 'Content Publisher', 'permissions' => ['pages.read', 'pages.manage', 'pages.publish', 'content.manage']],
            'marketing-manager' => ['name' => 'Marketing Manager', 'permissions' => ['marketing.read', 'marketing.view_all', 'marketing.campaigns.create', 'marketing.campaigns.edit', 'marketing.metrics.manage', 'marketing.approvals.request', 'marketing.approvals.decide', 'marketing.seo.manage', 'marketing.seo.audit', 'marketing.integrations.read', 'marketing.integrations.manage', 'marketing.social.create', 'marketing.social.publish', 'marketing.email.subscribers', 'marketing.email.templates', 'marketing.email.campaigns', 'marketing.email.send', 'marketing.audiences.manage', 'marketing.experiments.manage', 'marketing.utm.manage', 'marketing.automation.manage', 'marketing.automation.execute', 'marketing.reports.read', 'marketing.reports.manage', 'marketing.reports.publish', 'marketing.settings.read', 'marketing.settings.manage', 'marketing.export']],
            'customer' => ['name' => 'Customer', 'permissions' => []],
        ];
        foreach ($roles as $slug => $definition) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => $definition['name']]);
            $role->permissions()->sync(array_map(fn ($permission) => $permissionModels[$permission]->id, $definition['permissions']));
        }
    }
}
