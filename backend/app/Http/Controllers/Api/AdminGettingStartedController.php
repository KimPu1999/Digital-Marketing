<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminGettingStartedController extends Controller
{
    public function overview(Request $request)
    {
        $user = $request->user();
        $tableCount = static function (string $table, ?callable $constraint = null): int {
            if (! Schema::hasTable($table)) {
                return 0;
            }

            $query = DB::table($table);
            if ($constraint) {
                $constraint($query);
            }

            return (int) $query->count();
        };

        $registration = Schema::hasTable('business_registrations')
            ? DB::table('business_registrations')->where('user_id', $user->id)->latest('id')->first()
            : null;
        $hasRegistration = (bool) $registration;
        $hasCompanyProfile = $hasRegistration && filled($registration->business_name);
        $hasOwnerActivation = $hasRegistration && $registration->status === 'approved';
        $hasSubscription = (bool) ($registration?->package_id)
            || $tableCount('finance_subscriptions', fn ($query) => $query->where('status', '!=', 'cancelled')) > 0;
        $hasWorkspace = $tableCount('tenant_workspace_settings', fn ($query) => $query->where('enabled', true)) > 0;
        $hasLegalEntity = $tableCount('finance_legal_entities', fn ($query) => $query->whereNotIn('status', ['archived'])) > 0;
        $hasAccountingBook = $tableCount('finance_accounting_books', fn ($query) => $query->where('status', '!=', 'archived')) > 0;
        $hasChart = $tableCount('finance_accounting_accounts', fn ($query) => $query->where('status', 'active')) > 0;
        $hasPeriod = $tableCount('finance_accounting_periods') > 0;
        $hasBank = $tableCount('finance_bank_accounts', fn ($query) => $query->where('status', '!=', 'archived')) > 0;
        $hasDepartment = Schema::hasTable('departments') && $tableCount('departments') > 0;
        $hasRoles = $tableCount('roles') > 0 && $tableCount('permissions') > 0;
        $hasEmployeeInvitation = $tableCount('security_user_invitations', fn ($query) => $query->whereNull('revoked_at')->whereNull('accepted_at')) > 0;
        $hasService = $tableCount('services', fn ($query) => $query->whereNotIn('status', ['archived', 'draft'])) > 0;
        $hasClient = $tableCount('clients') > 0;
        $hasProject = $tableCount('projects', fn ($query) => $query->whereNull('deleted_at')) > 0;
        $hasDocument = $tableCount('project_documents') > 0;
        $hasQuotation = $tableCount('crm_quotations', fn ($query) => $query->whereNotIn('status', ['draft', 'cancelled'])) > 0;
        $hasInvoice = $tableCount('finance_invoices', fn ($query) => $query->whereNotIn('status', ['draft', 'void'])) > 0;

        $steps = [
            ['key' => 'platform_admin', 'label' => 'Platform administrator', 'description' => 'An authorized administrator session is active.', 'complete' => $user->isAdministrator(), 'href' => '/admin/platform', 'permission' => 'platform.dashboard.view'],
            ['key' => 'business_registration', 'label' => 'Business registration', 'description' => 'Create and submit the authoritative business registration.', 'complete' => $hasRegistration && in_array($registration->status, ['submitted', 'under_review', 'approved'], true), 'href' => '/register/business', 'permission' => null],
            ['key' => 'subscription', 'label' => 'Subscription selection', 'description' => 'Select a published subscription or confirm an active subscription record.', 'complete' => $hasSubscription, 'href' => '/register/business', 'permission' => null],
            ['key' => 'workspace', 'label' => 'Workspace provisioning', 'description' => 'At least one enabled workspace setting exists.', 'complete' => $hasWorkspace, 'href' => '/admin/platform/workspaces', 'permission' => 'platform.workspaces.view'],
            ['key' => 'owner_activation', 'label' => 'Owner activation', 'description' => 'The business registration has been approved by the platform workflow.', 'complete' => $hasOwnerActivation, 'href' => '/admin/platform/tenants', 'permission' => 'platform.tenants.activate'],
            ['key' => 'company_profile', 'label' => 'Company profile', 'description' => 'The authoritative business registration contains a business name.', 'complete' => $hasCompanyProfile, 'href' => '/register/business', 'permission' => null],
            ['key' => 'legal_entity', 'label' => 'Legal entity', 'description' => 'Configure the legal entity before posting financial records.', 'complete' => $hasLegalEntity, 'href' => '/admin/finance/legal-entities', 'permission' => 'finance.group.view'],
            ['key' => 'accounting_book', 'label' => 'Accounting book', 'description' => 'Create an accounting book with its functional currency.', 'complete' => $hasAccountingBook, 'href' => '/admin/finance/accounting', 'permission' => 'finance.accounting.read'],
            ['key' => 'chart_of_accounts', 'label' => 'Chart of accounts', 'description' => 'At least one active account is available in the accounting registry.', 'complete' => $hasChart, 'href' => '/admin/finance/accounting/chart-of-accounts', 'permission' => 'finance.accounting.read'],
            ['key' => 'financial_period', 'label' => 'Financial period', 'description' => 'Create the first open accounting period.', 'complete' => $hasPeriod, 'href' => '/admin/finance/accounting/periods', 'permission' => 'finance.accounting.read'],
            ['key' => 'bank_account', 'label' => 'Bank account', 'description' => 'Register a bank account. Live bank connectivity stays disabled until configured.', 'complete' => $hasBank, 'href' => '/admin/finance/bank-accounts', 'permission' => 'finance.banking.read'],
            ['key' => 'departments', 'label' => 'Departments', 'description' => 'Create the organizational departments used for access and reporting.', 'complete' => $hasDepartment, 'href' => '/admin/users', 'permission' => 'users.manage'],
            ['key' => 'roles_permissions', 'label' => 'Roles and permissions', 'description' => 'The authorization registry contains roles and permissions.', 'complete' => $hasRoles, 'href' => '/admin/roles', 'permission' => 'roles.manage'],
            ['key' => 'employee_invitations', 'label' => 'Employee invitations', 'description' => 'Invite the first employee or confirm that invitations are not yet required.', 'complete' => $hasEmployeeInvitation, 'href' => '/admin/security/invitations', 'permission' => 'security.invitations.manage'],
            ['key' => 'service_catalog', 'label' => 'Service catalog', 'description' => 'Publish at least one service that can be assigned to a client.', 'complete' => $hasService, 'href' => '/admin/services', 'permission' => 'services.read'],
            ['key' => 'client', 'label' => 'Client', 'description' => 'Create the first client record through the CRM workflow.', 'complete' => $hasClient, 'href' => '/admin/crm/clients', 'permission' => 'crm.read'],
            ['key' => 'project', 'label' => 'First project', 'description' => 'Create a project from the delivery workspace.', 'complete' => $hasProject, 'href' => '/admin/projects/all', 'permission' => 'projects.read'],
            ['key' => 'shared_document', 'label' => 'Shared document', 'description' => 'Upload a project document before publishing it to a client.', 'complete' => $hasDocument, 'href' => '/admin/projects/all', 'permission' => 'projects.read'],
            ['key' => 'quotation', 'label' => 'First quotation', 'description' => 'Create and approve a quotation using the CRM/finance workflow.', 'complete' => $hasQuotation, 'href' => '/admin/crm/quotations', 'permission' => 'crm.read'],
            ['key' => 'invoice', 'label' => 'First invoice', 'description' => 'Issue an invoice only after the commercial prerequisites are satisfied.', 'complete' => $hasInvoice, 'href' => '/admin/finance/invoices', 'permission' => 'finance.invoices.read'],
        ];

        $completed = collect($steps)->where('complete', true)->count();
        $permissions = collect($steps)->pluck('permission')->filter()->unique()->mapWithKeys(fn ($permission) => [$permission => $user->hasPermission($permission)])->all();

        return response()->json(['data' => [
            'progress' => ['completed' => $completed, 'total' => count($steps), 'percentage' => count($steps) ? (int) round(($completed / count($steps)) * 100) : 0],
            'steps' => $steps,
            'permissions' => $permissions,
            'role_guidance' => $this->roleGuidance($user),
            'registration' => $registration ? ['reference' => $registration->reference, 'status' => $registration->status] : null,
            'boundaries' => ['completion_source' => 'Authoritative database records and current administrator permissions.', 'demo_data' => 'No demo data is created by this endpoint.', 'payments' => 'Live payments and bank settlements are not enabled by setup status.'],
        ]]);
    }

    private function roleGuidance($user): array
    {
        $roles = $user->roles()->pluck('slug')->all();
        $guidance = [];
        if (array_intersect($roles, ['super-admin', 'platform-admin'])) $guidance[] = 'Review platform access, tenant provisioning, and feature entitlements before activating a business.';
        if (array_intersect($roles, ['business-owner', 'agency-owner', 'admin'])) $guidance[] = 'Complete the business profile, service catalog, client, project, and publication steps.';
        if (array_intersect($roles, ['finance-manager', 'finance-admin'])) $guidance[] = 'Configure the legal entity, accounting book, chart of accounts, periods, and bank registry before posting.';
        if (array_intersect($roles, ['employee', 'project-manager', 'sales-representative'])) $guidance[] = 'Use only records assigned to your authorized workspace and do not bypass approval or publication controls.';
        if (array_intersect($roles, ['customer', 'client'])) $guidance[] = 'Client-visible records appear only after the agency explicitly publishes them to your authorized client workspace.';

        return $guidance ?: ['Follow the setup steps allowed by your current role and request access from an authorized administrator when a step is unavailable.'];
    }
}
