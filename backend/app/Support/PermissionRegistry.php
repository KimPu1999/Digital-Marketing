<?php

namespace App\Support;

final class PermissionRegistry
{
    /** @return array<string, string> */
    public static function definitions(): array
    {
        $actions = ['read' => 'View', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete', 'archive' => 'Archive', 'restore' => 'Restore', 'publish' => 'Publish', 'approve' => 'Approve', 'assign' => 'Assign', 'export' => 'Export', 'manage' => 'Manage'];
        $modules = ['dashboard', 'users', 'roles', 'website', 'homepage', 'pages', 'header', 'footer', 'navigation', 'services', 'portfolio', 'case-studies', 'packages', 'blog', 'media', 'testimonials', 'faqs', 'seo', 'crm', 'clients', 'companies', 'contacts', 'leads', 'sales-pipeline', 'deals', 'inquiries', 'consultations', 'follow-ups', 'projects', 'tasks', 'subtasks', 'milestones', 'project-teams', 'time-tracking', 'timesheets', 'project-budgets', 'project-expenses', 'project-documents', 'deliverables', 'approvals', 'marketing-campaigns', 'marketing-seo', 'keywords', 'website-audits', 'social-media', 'content-calendar', 'advertising', 'email-marketing', 'marketing-automation', 'api-integrations', 'analytics', 'reports', 'notifications', 'settings', 'audit-logs', 'security-center', 'system-monitoring'];
        $definitions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action => $label) {
                $definitions[$module.'.'.$action] = $label.' '.str_replace('-', ' ', $module);
            }
        }

        // These names are already referenced by routes and policies. Keep them stable.
        $legacy = [
            'services.read' => 'Read services', 'services.manage' => 'Manage services', 'packages.read' => 'Read packages', 'packages.manage' => 'Manage packages', 'portfolio.read' => 'Read portfolio', 'portfolio.manage' => 'Manage portfolio', 'blog.read' => 'Read blog', 'blog.manage' => 'Manage blog', 'faqs.read' => 'Read FAQs', 'faqs.manage' => 'Manage FAQs', 'testimonials.manage' => 'Manage testimonials', 'content.manage' => 'Manage content', 'media.manage' => 'Manage media', 'navigation.manage' => 'Manage navigation', 'leads.read' => 'Read leads', 'leads.manage' => 'Manage leads', 'pages.read' => 'Read pages', 'pages.manage' => 'Manage pages', 'pages.publish' => 'Publish pages', 'users.manage' => 'Manage users', 'settings.manage' => 'Manage site settings', 'audit.read' => 'Read audit logs', 'crm.read' => 'Read CRM records', 'crm.manage' => 'Manage CRM records', 'crm.convert' => 'Convert CRM leads', 'crm.export' => 'Export CRM records', 'projects.read' => 'Read projects', 'projects.view_all' => 'View all projects', 'projects.manage' => 'Manage projects', 'projects.archive' => 'Archive projects', 'projects.team' => 'Manage project teams', 'projects.tasks' => 'Manage project tasks', 'projects.tasks.assign' => 'Assign project tasks', 'projects.milestones' => 'Manage project milestones', 'projects.time' => 'Track project time', 'projects.time.view_all' => 'View all project time', 'projects.timesheets.approve' => 'Approve project timesheets', 'projects.budget' => 'Manage project budgets', 'projects.expenses' => 'Submit project expenses', 'projects.expenses.approve' => 'Approve project expenses', 'projects.documents' => 'Manage project documents', 'projects.deliverables' => 'Manage project deliverables', 'projects.deliverables.review' => 'Review project deliverables', 'projects.approvals' => 'Manage project approvals', 'projects.approvals.manage' => 'Decide project approvals', 'projects.risks' => 'Manage project risks', 'projects.issues' => 'Manage project issues', 'projects.complete' => 'Complete projects', 'projects.export' => 'Export project reports', 'marketing.read' => 'Read marketing workspace', 'marketing.view_all' => 'View all marketing records', 'marketing.campaigns.create' => 'Create marketing campaigns', 'marketing.campaigns.edit' => 'Edit marketing campaigns', 'marketing.metrics.manage' => 'Manage campaign metrics', 'marketing.approvals.request' => 'Request marketing approvals', 'marketing.approvals.decide' => 'Decide marketing approvals', 'marketing.seo.manage' => 'Manage SEO records', 'marketing.seo.audit' => 'Run authorized SEO audits', 'marketing.integrations.read' => 'View marketing integrations', 'marketing.integrations.manage' => 'Manage marketing integrations', 'marketing.social.create' => 'Create social posts', 'marketing.social.publish' => 'Publish social posts', 'marketing.email.subscribers' => 'Manage email subscribers', 'marketing.email.templates' => 'Manage email templates', 'marketing.email.campaigns' => 'Manage email campaigns', 'marketing.email.send' => 'Send email campaigns', 'marketing.audiences.manage' => 'Manage marketing audiences', 'marketing.experiments.manage' => 'Manage marketing experiments', 'marketing.utm.manage' => 'Manage UTM links', 'marketing.automation.manage' => 'Manage marketing automations', 'marketing.automation.execute' => 'Execute marketing automations', 'marketing.reports.read' => 'Read marketing reports', 'marketing.reports.manage' => 'Manage marketing reports', 'marketing.reports.publish' => 'Publish client marketing reports', 'marketing.settings.read' => 'Read marketing settings', 'marketing.settings.manage' => 'Manage marketing settings', 'marketing.export' => 'Export marketing data',
        ];

        $legacy += ['automation.view' => 'View automation workflows', 'automation.create' => 'Create automation workflows', 'automation.update' => 'Edit automation workflows', 'automation.delete' => 'Delete automation workflows', 'automation.publish' => 'Publish automation workflows', 'automation.execute' => 'Execute automation workflows', 'automation.retry' => 'Retry automation runs', 'ai.use' => 'Use AI generation', 'ai.manage' => 'Manage AI settings', 'email.manage' => 'Manage email automation', 'email.send' => 'Send email campaigns', 'content.approve' => 'Approve content', 'content.publish' => 'Publish content', 'integrations.manage' => 'Manage integrations', 'automation.analytics.view' => 'View automation analytics', 'analytics.view' => 'View analytics', 'analytics.manage' => 'Manage analytics', 'analytics.platform.view' => 'View platform analytics', 'analytics.client.view' => 'View client analytics', 'analytics.events.view' => 'View analytics events', 'analytics.events.manage' => 'Manage analytics events', 'analytics.conversions.manage' => 'Manage conversions', 'analytics.attribution.view' => 'View attribution', 'analytics.attribution.manage' => 'Manage attribution', 'analytics.revenue.view' => 'View revenue analytics', 'analytics.expenses.view' => 'View marketing expenses', 'analytics.expenses.manage' => 'Manage marketing expenses', 'analytics.customers.view' => 'View customer intelligence', 'analytics.dashboards.manage' => 'Manage analytics dashboards', 'analytics.reports.view' => 'View analytics reports', 'analytics.reports.update' => 'Update analytics reports', 'analytics.reports.export' => 'Export analytics reports', 'analytics.reports.schedule' => 'Schedule analytics reports', 'analytics.integrations.manage' => 'Manage analytics integrations', 'analytics.forecasts.view' => 'View forecasts', 'analytics.insights.use' => 'Use analytics insights', 'analytics.alerts.manage' => 'Manage analytics alerts', 'analytics.data-quality.manage' => 'Manage data quality', 'analytics.settings.manage' => 'Manage analytics settings'];

        $financePermissions = [
            'finance.dashboard.read' => 'View finance dashboard', 'finance.pricing.manage' => 'Manage finance pricing', 'finance.packages.read' => 'View finance packages', 'finance.packages.manage' => 'Manage finance packages',
            'finance.quotations.read' => 'View finance quotations', 'finance.quotations.create' => 'Create finance quotations', 'finance.quotations.approve' => 'Approve finance quotations', 'finance.quotations.manage' => 'Manage finance quotations',
            'finance.contracts.read' => 'View finance contracts', 'finance.contracts.create' => 'Create finance contracts', 'finance.contracts.manage' => 'Manage finance contracts', 'finance.orders.read' => 'View finance orders', 'finance.orders.create' => 'Create finance orders',
            'finance.invoices.read' => 'View finance invoices', 'finance.invoices.create' => 'Create finance invoices', 'finance.invoices.issue' => 'Issue finance invoices', 'finance.payments.read' => 'View finance payments', 'finance.payments.create' => 'Record finance payments', 'finance.payments.confirm' => 'Confirm finance payments', 'finance.payments.allocate' => 'Allocate finance payments',
            'finance.payment_proofs.read' => 'View payment proofs', 'finance.payment_proofs.verify' => 'Verify payment proofs', 'finance.payment_methods.manage' => 'Manage payment methods', 'finance.receipts.read' => 'View receipts', 'finance.subscriptions.read' => 'View subscriptions', 'finance.subscriptions.manage' => 'Manage subscriptions',
            'finance.refunds.read' => 'View refunds', 'finance.refunds.request' => 'Request refunds', 'finance.refunds.approve' => 'Approve refunds', 'finance.credit_notes.read' => 'View credit notes', 'finance.credit_notes.create' => 'Create credit notes', 'finance.credit_notes.approve' => 'Approve credit notes', 'finance.credit_notes.issue' => 'Issue credit notes', 'finance.expenses.read' => 'View expenses', 'finance.expenses.create' => 'Create expenses', 'finance.expenses.approve' => 'Approve expenses',
            'finance.vendors.manage' => 'Manage vendors', 'finance.currencies.manage' => 'Manage currencies', 'finance.taxes.manage' => 'Manage tax rates', 'finance.discounts.manage' => 'Manage discounts', 'finance.reports.read' => 'View finance reports', 'finance.transactions.read' => 'View finance transactions', 'finance.settings.manage' => 'Manage billing settings', 'finance.gateways.manage' => 'Manage payment gateways', 'finance.webhooks.manage' => 'Manage payment webhooks',
        ];
        $financePermissions += ['finance.expense_categories.read' => 'View expense categories', 'finance.expense_categories.manage' => 'Manage expense categories', 'finance.vendors.read' => 'View suppliers', 'finance.vendors.verify' => 'Verify suppliers', 'finance.receivables.read' => 'View accounts receivable', 'finance.banking.read' => 'View banking workspace', 'finance.banking.manage' => 'Manage bank accounts', 'finance.revenue.read' => 'View revenue management', 'finance.planning.read' => 'View financial planning', 'finance.planning.manage' => 'Manage financial planning', 'finance.planning.approve' => 'Approve financial plans', 'finance.accounting.read' => 'View accounting', 'finance.accounting.manage' => 'Manage accounting setup', 'finance.accounting.approve' => 'Approve accounting journals', 'finance.accounting.post' => 'Post accounting journals'];
        $financePermissions += ['finance.tax.view' => 'View tax management', 'finance.tax.jurisdictions.manage' => 'Manage tax jurisdictions', 'finance.tax.registrations.manage' => 'Manage tax registrations', 'finance.tax.codes.manage' => 'Manage versioned tax codes', 'finance.tax.policies.approve' => 'Approve tax policy versions', 'finance.tax.calculate' => 'Preview tax calculations', 'finance.tax.transactions.read' => 'View tax transactions', 'finance.tax.transactions.create' => 'Record source-backed tax transactions', 'finance.tax.reports.export' => 'Export tax reports'];
        $financePermissions += ['finance.assets.view' => 'View fixed assets', 'finance.assets.create' => 'Create fixed assets', 'finance.assets.categories.manage' => 'Manage asset categories', 'finance.assets.policies.manage' => 'Create asset policy versions', 'finance.assets.policies.approve' => 'Approve asset policy versions', 'finance.assets.capitalize' => 'Capitalize fixed assets', 'finance.assets.assign' => 'Assign and return fixed assets', 'finance.assets.depreciation.view' => 'View depreciation schedules', 'finance.assets.depreciation.prepare' => 'Prepare depreciation occurrences', 'finance.inventory.view' => 'View inventory', 'finance.inventory.items.manage' => 'Manage inventory items', 'finance.inventory.warehouses.manage' => 'Manage inventory warehouses', 'finance.inventory.receipts.manage' => 'Record inventory receipts', 'finance.inventory.issues.manage' => 'Record inventory issues', 'finance.inventory.valuation.view' => 'View inventory valuation'];
        $financePermissions += ['finance.group.view' => 'View group finance', 'finance.entities.manage' => 'Manage legal entities', 'finance.entities.memberships.manage' => 'Manage entity memberships', 'finance.ownership.prepare' => 'Prepare ownership relationships', 'finance.ownership.approve' => 'Approve ownership relationships', 'finance.group-accounts.manage' => 'Manage group accounts', 'finance.group-mappings.approve' => 'Approve group account mappings', 'finance.intercompany.view' => 'View intercompany records', 'finance.intercompany.prepare' => 'Prepare intercompany records', 'finance.intercompany.approve' => 'Approve intercompany records', 'finance.intercompany.reconcile' => 'Reconcile intercompany records', 'finance.fx-rates.manage' => 'Manage exchange rates', 'finance.fx-rates.approve' => 'Approve exchange rates', 'finance.reporting-packages.prepare' => 'Prepare entity reporting packages', 'finance.reporting-packages.approve' => 'Approve entity reporting packages', 'finance.consolidation.prepare' => 'Prepare consolidation runs', 'finance.consolidation.run' => 'Run consolidation previews', 'finance.consolidation.publish' => 'Publish consolidated reports', 'finance.treasury.view' => 'View group treasury boundaries', 'finance.treasury.transfers.prepare' => 'Prepare treasury transfer proposals', 'finance.treasury.transfers.approve' => 'Approve treasury transfer proposals', 'finance.treasury.forecasts.manage' => 'Manage liquidity forecasts', 'finance.group-closing.approve' => 'Approve group closing'];

        $analyticsPermissions = [
            'analytics.dashboard.view' => 'View analytics dashboard', 'analytics.business.view' => 'View business analytics', 'analytics.website.view' => 'View website analytics', 'analytics.customers.view' => 'View customer analytics', 'analytics.sales.view' => 'View sales analytics', 'analytics.projects.view' => 'View project analytics', 'analytics.team.view' => 'View team analytics', 'analytics.marketing.view' => 'View marketing analytics', 'analytics.finance.view' => 'View financial analytics', 'analytics.subscriptions.view' => 'View subscription analytics', 'analytics.support.view' => 'View support analytics', 'analytics.kpis.manage' => 'Manage analytics KPIs', 'analytics.dashboards.create' => 'Create analytics dashboards', 'analytics.dashboards.manage' => 'Manage analytics dashboards', 'analytics.reports.create' => 'Create analytics reports', 'analytics.reports.generate' => 'Generate analytics reports', 'analytics.reports.export' => 'Export analytics reports', 'analytics.reports.approve' => 'Approve analytics reports', 'analytics.reports.publish' => 'Publish analytics reports', 'analytics.schedules.manage' => 'Manage analytics schedules', 'analytics.sources.manage' => 'Manage analytics data sources', 'analytics.synchronization.manage' => 'Manage analytics synchronization', 'analytics.data_quality.view' => 'View analytics data quality', 'analytics.alerts.manage' => 'Manage analytics alerts', 'analytics.settings.manage' => 'Manage analytics settings',
        ];

        $securityPermissions = [
            'security.dashboard.view' => 'View security dashboard',
            'security.events.read' => 'View security events',
            'security.alerts.manage' => 'Manage security alerts',
            'security.incidents.manage' => 'Manage security incidents',
            'security.users.manage' => 'Manage security user access',
            'security.roles.manage' => 'Manage security roles and permissions',
            'security.sessions.manage' => 'Manage security sessions',
            'security.invitations.manage' => 'Manage user invitations',
            'security.mfa.manage' => 'Manage multi-factor authentication',
            'security.assessments.manage' => 'Manage security assessments',
            'security.findings.manage' => 'Manage vulnerability findings',
            'security.backups.read' => 'View backup records',
            'security.backups.manage' => 'Manage restore verification records',
            'security.policies.manage' => 'Manage security policies',
            'security.settings.manage' => 'Manage security settings',
            'security.audit.read' => 'View security audit history',
            'security.credentials.manage' => 'Manage API credential lifecycle',
            'security.privacy.manage' => 'Manage privacy requests',
            'security.compliance.manage' => 'Manage compliance controls and evidence',
            'security.risk.manage' => 'Manage security risk register',
            'security.data.manage' => 'Manage data inventory and classification',
            'security.dr.manage' => 'Manage disaster recovery plans and drills',
            'system.view' => 'View system operations',
            'system.health.view' => 'View system health',
            'system.performance.view' => 'View system performance',
            'system.logs.view' => 'View system logs',
            'system.queues.view' => 'View system queues',
            'system.scheduler.view' => 'View scheduler status',
            'system.storage.view' => 'View storage status',
            'system.alerts.manage' => 'Manage system alerts',
            'system.maintenance.manage' => 'Manage maintenance windows',
            'releases.view' => 'View deployment releases',
            'releases.manage' => 'Manage deployment releases',
            'releases.approve' => 'Approve releases',
            'feature-flags.manage' => 'Manage feature flags',
            'launch.readiness.view' => 'View launch readiness',
            'launch.readiness.manage' => 'Manage launch readiness',
            'launch.approve' => 'Approve launch',
            'white-label.view' => 'View tenant branding',
            'white-label.manage' => 'Manage tenant branding',
            'domains.manage' => 'Manage tenant domains',
            'domains.verify' => 'Verify tenant domains',
            'translations.manage' => 'Manage translations',
            'currencies.manage' => 'Manage supported currencies',
            'exchange-rates.manage' => 'Manage exchange rates',
            'regional-pricing.manage' => 'Manage regional pricing',
            'partners.view' => 'View partners',
            'partners.manage' => 'Manage partners',
            'partners.approve' => 'Approve partners',
            'resellers.manage' => 'Manage resellers',
            'affiliates.manage' => 'Manage affiliates',
            'referrals.manage' => 'Manage referrals',
            'commissions.view' => 'View commissions',
            'commissions.manage' => 'Manage commissions',
            'commissions.approve' => 'Approve commissions',
            'payouts.request' => 'Request payouts',
            'payouts.approve' => 'Approve payouts',
            'payouts.execute' => 'Execute payouts',
            'marketplace.view' => 'View marketplace',
            'marketplace.providers.manage' => 'Manage marketplace providers',
            'marketplace.listings.manage' => 'Manage marketplace listings',
            'marketplace.orders.manage' => 'Manage marketplace orders',
            'developers.manage' => 'Manage developer applications',
            'integrations.install' => 'Install integrations',
            'integrations.manage' => 'Manage integrations',
            'customer-success.view' => 'View customer success',
            'customer-success.manage' => 'Manage customer success',
            'growth.analytics.view' => 'View growth analytics',
            'growth.experiments.manage' => 'Manage growth experiments',
            'promotions.manage' => 'Manage promotions',
            'subscriptions.usage.view' => 'View and record usage meters',
        ];

        $performancePermissions = [
            'performance.dashboard.view' => 'View performance dashboard',
            'performance.application.view' => 'View application performance',
            'performance.database.view' => 'View database performance',
            'performance.slow_queries.view' => 'View slow queries',
            'performance.cache.view' => 'View cache performance',
            'performance.cache.manage' => 'Manage performance cache controls',
            'performance.queues.view' => 'View queue performance',
            'performance.queues.retry' => 'Retry eligible failed jobs',
            'performance.scheduler.view' => 'View scheduler performance',
            'performance.health.view' => 'View detailed service health',
            'performance.alerts.manage' => 'Manage performance alerts',
            'performance.benchmarks.view' => 'View performance benchmarks',
            'performance.reports.export' => 'Export performance reports',
            'performance.settings.manage' => 'Manage performance settings',
        ];

        $qaPermissions = [
            'qa.dashboard.view' => 'View QA dashboard',
            'qa.test_results.view' => 'View QA test results',
            'qa.test_results.import' => 'Import verified QA results',
            'qa.coverage.view' => 'View QA coverage',
            'qa.bugs.view' => 'View QA bugs',
            'qa.bugs.manage' => 'Manage QA bugs',
            'qa.reports.view' => 'View QA reports',
            'qa.reports.export' => 'Export QA reports',
            'qa.release_readiness.view' => 'View QA release readiness',
            'qa.release_readiness.approve' => 'Approve QA release readiness',
            'qa.settings.manage' => 'Manage QA settings',
        ];

        $aiPermissions = [
            'ai.dashboard.view' => 'View AI dashboard',
            'ai.assistant.use' => 'Use AI assistant',
            'ai.conversations.view' => 'View AI conversations',
            'ai.content.generate' => 'Generate AI content',
            'ai.content.manage' => 'Manage AI content drafts',
            'ai.seo.use' => 'Use AI SEO assistant',
            'ai.marketing.use' => 'Use AI marketing tools',
            'ai.images.generate' => 'Generate AI images',
            'ai.reports.generate' => 'Generate AI reports',
            'ai.knowledge.view' => 'View AI knowledge bases',
            'ai.knowledge.manage' => 'Manage AI knowledge bases',
            'ai.prompts.manage' => 'Manage AI prompt templates',
            'ai.agents.view' => 'View AI agents',
            'ai.agents.manage' => 'Manage AI agents',
            'ai.agents.execute' => 'Execute AI agents',
            'ai.approvals.review' => 'Review AI approvals',
            'ai.providers.manage' => 'Manage AI providers',
            'ai.models.manage' => 'Manage AI models',
            'ai.usage.view' => 'View AI usage',
            'ai.budgets.manage' => 'Manage AI budgets',
            'ai.evaluations.manage' => 'Manage AI evaluations',
            'ai.audit_logs.view' => 'View AI audit logs',
            'ai.settings.manage' => 'Manage AI settings',
        ];

        $cdpPermissions = [
            'cdp.dashboard.view' => 'View CDP dashboard', 'cdp.sources.view' => 'View customer data sources', 'cdp.sources.manage' => 'Manage customer data sources', 'cdp.profiles.view' => 'View unified customer profiles', 'cdp.events.ingest' => 'Ingest customer events', 'cdp.consent.manage' => 'Manage customer consent', 'omnichannel.messages.create' => 'Create consent-checked omnichannel drafts', 'omnichannel.messages.view' => 'View omnichannel messages', 'cdp.segments.manage' => 'Manage CDP segments', 'cdp.journeys.manage' => 'Manage customer journeys',
        ];

        $advertisingPermissions = [
            'advertising.dashboard.view' => 'View advertising platform', 'advertising.providers.manage' => 'Manage advertising providers',
            'advertising.accounts.view' => 'View advertising accounts', 'advertising.accounts.manage' => 'Manage advertising accounts',
            'advertising.campaigns.view' => 'View advertising campaign drafts', 'advertising.campaigns.manage' => 'Manage advertising campaign drafts',
            'advertising.campaigns.approve' => 'Submit advertising campaigns for approval', 'advertising.campaigns.publish' => 'Publish advertising campaigns',
            'advertising.budgets.view' => 'View advertising budgets', 'advertising.budgets.manage' => 'Manage advertising budget reservations',
            'advertising.sync.manage' => 'Manage advertising synchronization', 'advertising.metrics.view' => 'View advertising metrics',
            'advertising.optimization.manage' => 'Manage advertising optimization proposals', 'advertising.emergency.manage' => 'Manage advertising emergency controls',
        ];
        $seoIntelligencePermissions = [
            'seo.intelligence.view' => 'View SEO intelligence', 'seo.projects.manage' => 'Manage SEO projects',
            'seo.properties.manage' => 'Manage SEO website properties', 'seo.connections.manage' => 'Manage SEO provider connections',
            'seo.crawls.manage' => 'Manage authorized SEO crawls', 'seo.content.manage' => 'Manage SEO content briefs',
            'seo.issues.manage' => 'Manage SEO issues', 'seo.keywords.manage' => 'Manage SEO keyword intelligence',
            'seo.rankings.view' => 'View SEO rankings', 'seo.reports.export' => 'Export SEO reports',
        ];
        $socialPermissions = [
            'social.platform.view' => 'View social media platform', 'social.accounts.manage' => 'Manage social accounts',
            'social.sync.manage' => 'Manage social synchronization', 'social.posts.manage' => 'Manage social post drafts',
            'social.posts.approve' => 'Approve social posts', 'social.posts.publish' => 'Publish social posts',
            'social.listening.manage' => 'Manage social listening records', 'social.influencers.manage' => 'Manage influencer records',
            'social.analytics.view' => 'View social analytics', 'social.settings.manage' => 'Manage social settings',
        ];
        $websitePermissions = [
            'websites.view' => 'View websites workspace', 'websites.manage' => 'Manage website projects',
            'websites.pages.manage' => 'Manage website page drafts', 'websites.pages.review' => 'Review website pages',
            'websites.publish' => 'Publish approved website pages', 'websites.forms.manage' => 'Manage website forms',
            'websites.experiments.manage' => 'Manage website experiments', 'websites.domains.manage' => 'Manage website domains',
            'websites.analytics.view' => 'View website analytics',
        ];
        $commercePermissions = [
            'commerce.platform.view' => 'View commerce platform', 'commerce.providers.manage' => 'Manage commerce providers',
            'commerce.stores.manage' => 'Manage commerce stores', 'commerce.sync.manage' => 'Manage commerce synchronization',
            'commerce.catalog.view' => 'View commerce catalog observations', 'commerce.catalog.manage' => 'Manage commerce catalog observations',
            'commerce.loyalty.view' => 'View loyalty programs', 'commerce.loyalty.manage' => 'Manage loyalty programs and points',
            'commerce.promotions.view' => 'View commerce promotion drafts', 'commerce.promotions.manage' => 'Manage commerce promotion drafts',
            'commerce.promotions.approve' => 'Approve commerce promotions', 'commerce.promotions.publish' => 'Publish commerce promotions',
            'commerce.analytics.view' => 'View commerce analytics',
        ];
        $operationsPermissions = [
            'operations.dashboard.view' => 'View operations dashboard', 'operations.resources.view' => 'View resource planning',
            'operations.resources.manage' => 'Manage tentative resource allocations', 'operations.resources.approve' => 'Confirm resource allocations',
            'operations.requests.view' => 'View marketing requests', 'operations.requests.manage' => 'Manage marketing requests',
            'operations.requests.approve' => 'Review marketing requests', 'operations.capacity.view' => 'View capacity analytics',
        ];
        $unifiedPermissions = [
            'unified.dashboard.view' => 'View unified marketing operating system',
            'unified.modules.view' => 'View unified module registry',
            'unified.search.view' => 'Search authorized unified records',
        ];

        $platformPermissions = ['platform.dashboard.view' => 'View platform dashboard', 'platform.tenants.view' => 'View platform tenants', 'platform.tenants.create' => 'Create platform tenants', 'platform.tenants.update' => 'Update platform tenants', 'platform.tenants.activate' => 'Activate platform tenants', 'platform.tenants.suspend' => 'Suspend platform tenants', 'platform.tenants.restore' => 'Restore platform tenants', 'platform.tenants.archive' => 'Archive platform tenants', 'platform.tenants.members.manage' => 'Manage platform tenant memberships', 'platform.tenants.workspaces.manage' => 'Manage platform tenant workspaces', 'platform.tenants.features.manage' => 'Manage platform tenant features', 'platform.tenants.audit.view' => 'View platform tenant activity', 'platform.tenants.export' => 'Export platform tenants', 'platform.users.view' => 'View platform users', 'platform.billing.view' => 'View platform billing', 'platform.reports.export' => 'Export platform reports', 'platform.workspaces.view' => 'View workspace registry', 'platform.workspaces.manage' => 'Manage tenant workspace settings', 'platform.features.view' => 'View feature registry', 'platform.features.manage' => 'Manage feature registry', 'platform.entitlements.view' => 'View effective entitlements', 'platform.entitlements.manage' => 'Manage published entitlements', 'platform.quotas.view' => 'View resource quota definitions', 'platform.quotas.manage' => 'Manage resource quota definitions', 'platform.usage.view' => 'View resource usage', 'platform.usage.reconcile' => 'Reconcile resource usage', 'platform.entitlements.diagnostics' => 'Diagnose entitlement decisions'];
        return $financePermissions + $analyticsPermissions + $securityPermissions + $performancePermissions + $qaPermissions + $aiPermissions + $cdpPermissions + $advertisingPermissions + $seoIntelligencePermissions + $socialPermissions + $websitePermissions + $commercePermissions + $operationsPermissions + $unifiedPermissions + $platformPermissions + $legacy + $definitions;
    }

    /** @return array<string, array{name: string, permissions: array<int, string>}> */
    public static function roles(): array
    {
        return [
            'super-admin' => ['name' => 'Super Admin', 'permissions' => array_keys(self::definitions())],
            'content-editor' => ['name' => 'Content Editor', 'permissions' => ['services.read', 'services.manage', 'packages.read', 'packages.manage', 'portfolio.read', 'portfolio.manage', 'blog.read', 'blog.manage', 'faqs.read', 'faqs.manage', 'testimonials.manage', 'media.manage', 'navigation.manage', 'pages.read', 'pages.manage']],
            'sales-manager' => ['name' => 'Sales Manager', 'permissions' => ['dashboard.read', 'services.read', 'services.manage', 'packages.read', 'portfolio.read', 'blog.read', 'faqs.read', 'leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.view_all', 'projects.manage', 'projects.archive', 'projects.team', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.time.view_all', 'projects.timesheets.approve', 'projects.budget', 'projects.expenses', 'projects.expenses.approve', 'projects.documents', 'projects.deliverables', 'projects.deliverables.review', 'projects.approvals', 'projects.approvals.manage', 'projects.risks', 'projects.issues', 'projects.complete', 'projects.export', 'marketing.read', 'marketing.view_all', 'marketing.campaigns.create', 'marketing.campaigns.edit', 'marketing.metrics.manage', 'marketing.approvals.request', 'marketing.approvals.decide', 'marketing.seo.manage', 'marketing.seo.audit', 'marketing.integrations.read', 'marketing.integrations.manage', 'marketing.social.create', 'marketing.social.publish', 'marketing.email.subscribers', 'marketing.email.templates', 'marketing.email.campaigns', 'marketing.email.send', 'marketing.audiences.manage', 'marketing.experiments.manage', 'marketing.utm.manage', 'marketing.automation.manage', 'marketing.automation.execute', 'marketing.reports.read', 'marketing.reports.manage', 'marketing.reports.publish', 'marketing.settings.read', 'marketing.settings.manage', 'marketing.export']],
            'sales-representative' => ['name' => 'Sales Representative', 'permissions' => ['dashboard.read', 'leads.read', 'leads.manage', 'crm.read', 'crm.manage', 'crm.convert', 'crm.export', 'projects.read', 'projects.tasks', 'projects.tasks.assign', 'projects.milestones', 'projects.time', 'projects.expenses', 'projects.documents', 'projects.deliverables', 'projects.risks', 'projects.issues']],
            'content-publisher' => ['name' => 'Content Publisher', 'permissions' => ['dashboard.read', 'pages.read', 'pages.manage', 'pages.publish', 'content.manage']],
            'marketing-manager' => ['name' => 'Marketing Manager', 'permissions' => ['dashboard.read', 'marketing.read', 'marketing.view_all', 'marketing.campaigns.create', 'marketing.campaigns.edit', 'marketing.metrics.manage', 'marketing.approvals.request', 'marketing.approvals.decide', 'marketing.seo.manage', 'marketing.seo.audit', 'marketing.integrations.read', 'marketing.integrations.manage', 'marketing.social.create', 'marketing.social.publish', 'marketing.email.subscribers', 'marketing.email.templates', 'marketing.email.campaigns', 'marketing.email.send', 'marketing.audiences.manage', 'marketing.experiments.manage', 'marketing.utm.manage', 'marketing.automation.manage', 'marketing.automation.execute', 'marketing.reports.read', 'marketing.reports.manage', 'marketing.reports.publish', 'marketing.settings.read', 'marketing.settings.manage', 'marketing.export']],
            'customer' => ['name' => 'Customer', 'permissions' => []],
            'finance-manager' => ['name' => 'Finance Manager', 'permissions' => array_keys(array_filter(self::definitions(), fn ($label, $key) => str_starts_with($key, 'finance.') || in_array($key, ['analytics.dashboard.view', 'analytics.finance.view', 'analytics.subscriptions.view'], true), ARRAY_FILTER_USE_BOTH))],
            'analytics-manager' => ['name' => 'Analytics Manager', 'permissions' => ['analytics.dashboard.view', 'analytics.business.view', 'analytics.website.view', 'analytics.customers.view', 'analytics.sales.view', 'analytics.projects.view', 'analytics.team.view', 'analytics.marketing.view', 'analytics.finance.view', 'analytics.subscriptions.view', 'analytics.support.view', 'analytics.kpis.manage', 'analytics.dashboards.create', 'analytics.dashboards.manage', 'analytics.reports.create', 'analytics.reports.generate', 'analytics.reports.export', 'analytics.reports.approve', 'analytics.reports.publish', 'analytics.schedules.manage', 'analytics.sources.manage', 'analytics.synchronization.manage', 'analytics.data_quality.view', 'analytics.alerts.manage']],
            'security-manager' => ['name' => 'Security Manager', 'permissions' => ['security.dashboard.view', 'security.events.read', 'security.alerts.manage', 'security.incidents.manage', 'security.users.manage', 'security.roles.manage', 'security.sessions.manage', 'security.invitations.manage', 'security.mfa.manage', 'security.assessments.manage', 'security.findings.manage', 'security.backups.read', 'security.backups.manage', 'security.policies.manage', 'security.settings.manage', 'security.audit.read', 'security.credentials.manage', 'security.privacy.manage', 'security.compliance.manage', 'security.risk.manage', 'security.data.manage', 'security.dr.manage']],
            'operations-manager' => ['name' => 'Operations Manager', 'permissions' => ['system.view', 'system.health.view', 'system.performance.view', 'system.logs.view', 'system.queues.view', 'system.scheduler.view', 'system.storage.view', 'system.alerts.manage', 'system.maintenance.manage', 'releases.view', 'releases.manage', 'feature-flags.manage', 'launch.readiness.view', 'launch.readiness.manage', 'operations.dashboard.view', 'operations.resources.view', 'operations.resources.manage', 'operations.resources.approve', 'operations.requests.view', 'operations.requests.manage', 'operations.requests.approve', 'operations.capacity.view']],
            'growth-manager' => ['name' => 'Growth Manager', 'permissions' => ['growth.analytics.view', 'subscriptions.usage.view', 'white-label.view', 'white-label.manage', 'domains.manage', 'domains.verify', 'translations.manage', 'currencies.manage', 'exchange-rates.manage', 'partners.view', 'partners.manage', 'referrals.manage', 'commissions.view']],
            'performance-manager' => ['name' => 'Performance Manager', 'permissions' => ['performance.dashboard.view', 'performance.application.view', 'performance.database.view', 'performance.slow_queries.view', 'performance.cache.view', 'performance.cache.manage', 'performance.queues.view', 'performance.queues.retry', 'performance.scheduler.view', 'performance.health.view', 'performance.alerts.manage', 'performance.benchmarks.view', 'performance.reports.export', 'performance.settings.manage']],
            'qa-manager' => ['name' => 'QA Manager', 'permissions' => ['qa.dashboard.view', 'qa.test_results.view', 'qa.coverage.view', 'qa.bugs.view', 'qa.bugs.manage', 'qa.reports.view', 'qa.reports.export', 'qa.release_readiness.view', 'qa.release_readiness.approve', 'qa.settings.manage']],
            'ai-manager' => ['name' => 'AI Manager', 'permissions' => ['ai.dashboard.view', 'ai.assistant.use', 'ai.conversations.view', 'ai.content.generate', 'ai.content.manage', 'ai.seo.use', 'ai.marketing.use', 'ai.images.generate', 'ai.reports.generate', 'ai.knowledge.view', 'ai.knowledge.manage', 'ai.prompts.manage', 'ai.agents.view', 'ai.agents.manage', 'ai.agents.execute', 'ai.approvals.review', 'ai.providers.manage', 'ai.models.manage', 'ai.usage.view', 'ai.budgets.manage', 'ai.evaluations.manage', 'ai.audit_logs.view', 'ai.settings.manage']],
            'billing-administrator' => ['name' => 'Billing Administrator', 'permissions' => ['finance.dashboard.read', 'finance.pricing.manage', 'finance.packages.read', 'finance.packages.manage', 'finance.quotations.read', 'finance.quotations.create', 'finance.quotations.approve', 'finance.quotations.manage', 'finance.contracts.read', 'finance.contracts.create', 'finance.orders.read', 'finance.orders.create', 'finance.invoices.read', 'finance.invoices.create', 'finance.invoices.issue', 'finance.payments.read', 'finance.payments.create', 'finance.payment_methods.manage', 'finance.receipts.read', 'finance.subscriptions.read', 'finance.subscriptions.manage', 'finance.discounts.manage', 'finance.reports.read']],
            'payment-reviewer' => ['name' => 'Payment Reviewer', 'permissions' => ['finance.dashboard.read', 'finance.payments.read', 'finance.payments.confirm', 'finance.payments.allocate', 'finance.payment_proofs.read', 'finance.payment_proofs.verify', 'finance.receipts.read', 'finance.refunds.read']],
            'expense-reviewer' => ['name' => 'Expense Reviewer', 'permissions' => ['finance.dashboard.read', 'finance.expenses.read', 'finance.expenses.create', 'finance.expenses.approve', 'finance.vendors.manage', 'finance.reports.read']],
            'financial-viewer' => ['name' => 'Financial Viewer', 'permissions' => ['finance.dashboard.read', 'finance.packages.read', 'finance.quotations.read', 'finance.contracts.read', 'finance.orders.read', 'finance.invoices.read', 'finance.payments.read', 'finance.receipts.read', 'finance.subscriptions.read', 'finance.refunds.read', 'finance.expenses.read', 'finance.reports.read', 'finance.transactions.read']],
        ];
    }
}
