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
        ];
        $permissionModels = collect($permissions)->mapWithKeys(fn ($name, $slug) => [$slug => Permission::firstOrCreate(['slug' => $slug], ['name' => $name])]);
        $roles = [
            'super-admin' => ['name' => 'Super Admin', 'permissions' => array_keys($permissions)],
            'content-editor' => ['name' => 'Content Editor', 'permissions' => ['services.read', 'services.manage', 'packages.read', 'packages.manage', 'portfolio.read', 'portfolio.manage', 'blog.read', 'blog.manage', 'faqs.read', 'faqs.manage', 'testimonials.manage', 'media.manage', 'navigation.manage', 'pages.read', 'pages.manage']],
            'sales-manager' => ['name' => 'Sales Manager', 'permissions' => ['services.read', 'packages.read', 'portfolio.read', 'blog.read', 'faqs.read', 'leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.view_all', 'projects.manage', 'projects.archive', 'projects.team', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.time.view_all', 'projects.timesheets.approve', 'projects.budget', 'projects.expenses', 'projects.expenses.approve', 'projects.documents', 'projects.deliverables', 'projects.deliverables.review', 'projects.approvals', 'projects.approvals.manage', 'projects.risks', 'projects.issues', 'projects.complete', 'projects.export']],
            'sales-representative' => ['name' => 'Sales Representative', 'permissions' => ['leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.expenses', 'projects.documents', 'projects.deliverables', 'projects.risks', 'projects.issues']],
            'content-publisher' => ['name' => 'Content Publisher', 'permissions' => ['pages.read', 'pages.manage', 'pages.publish', 'content.manage']],
            'customer' => ['name' => 'Customer', 'permissions' => []],
        ];
        foreach ($roles as $slug => $definition) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => $definition['name']]);
            $role->permissions()->sync(array_map(fn ($permission) => $permissionModels[$permission]->id, $definition['permissions']));
        }
    }
}
