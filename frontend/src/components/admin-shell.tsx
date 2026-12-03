"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { ChevronDown, ChevronRight, ExternalLink, LogOut, Menu, Moon, PanelLeftClose, PanelLeftOpen, ShieldCheck, Sun, X } from "lucide-react";
import { useEffect, useState, useSyncExternalStore } from "react";
import { adminLogout, useCurrentAdmin } from "@/lib/admin-api";

type NavigationItem = { label: string; href: string; icon: string; group: string };
const requiredPermissions: Record<string, string> = { "System overview": "system.view", "System health": "system.health.view", "Launch readiness": "launch.readiness.view", "Feature flags": "feature-flags.manage", "AI workspace": "ai.dashboard.view", "AI assistant": "ai.assistant.use", "AI content studio": "ai.content.generate", "AI knowledge base": "ai.knowledge.view", "AI approvals": "ai.approvals.review", "AI providers": "ai.providers.manage", "AI usage": "ai.usage.view", "CRM overview": "crm.read", Clients: "crm.read", Companies: "crm.read", Contacts: "crm.read", Leads: "crm.read", "Contact inquiries": "crm.read", "Sales pipeline": "crm.read", Quotations: "crm.read", "Lead scoring": "crm.read", "Lead sources": "crm.read", "Follow-ups": "crm.read", "CRM calendar": "crm.read", Activities: "crm.read", Consultations: "crm.read", Communications: "crm.read", Notes: "crm.read", Tags: "crm.read", Reports: "crm.read", "CRM settings": "settings.manage", Segments: "crm.read", "Project dashboard": "projects.read", "All projects": "projects.read", "Task board": "projects.read", "Project templates": "projects.read", Timesheets: "projects.read", "Project reports": "projects.read", "Marketing overview": "marketing.read", "Marketing campaigns": "marketing.read", "Marketing calendar": "marketing.read", "Marketing SEO": "marketing.read", "Marketing social": "marketing.read", "Marketing advertising": "advertising.dashboard.view", "Marketing content": "marketing.read", "Marketing email": "marketing.read", "Marketing automation": "marketing.read", "Marketing analytics": "marketing.read", "Marketing reports": "marketing.read", "Marketing integrations": "marketing.read", "Marketing settings": "marketing.settings.read", "Pages & builder": "pages.read", Services: "services.read", "Pricing & packages": "packages.read", "Portfolio & case studies": "portfolio.read", "Blog management": "blog.read", "Blog categories": "blog.read", Testimonials: "testimonials.manage", "FAQ management": "faqs.read", "Media library": "media.manage", "Header & navigation": "navigation.manage", "Roles & permissions": "roles.manage", "User management": "users.manage", "General settings": "settings.manage", "Audit logs": "audit.read", "Finance overview": "finance.dashboard.read", "Unified finance control center": "finance.dashboard.read", Pricing: "finance.pricing.manage", "Finance packages": "finance.packages.read", "Finance quotations": "finance.quotations.read", Contracts: "finance.contracts.read", Orders: "finance.orders.read", Invoices: "finance.invoices.read", Payments: "finance.payments.read", "Payment proofs": "finance.payment_proofs.read", "Payment methods": "finance.payment_methods.manage", Receipts: "finance.receipts.read", Subscriptions: "finance.subscriptions.read", Refunds: "finance.refunds.read", "Credit notes": "finance.credit_notes.read", Expenses: "finance.expenses.read", Vendors: "finance.vendors.manage", Currencies: "finance.currencies.manage", "Tax rates": "finance.taxes.manage", Discounts: "finance.discounts.manage", "Finance reports": "finance.reports.read", "Finance transactions": "finance.transactions.read", "Billing settings": "finance.settings.manage", "Executive analytics": "analytics.dashboard.view", "Business performance": "analytics.dashboard.view", "Customer analytics": "analytics.dashboard.view", "Sales analytics": "analytics.dashboard.view", "Project analytics": "analytics.dashboard.view", "Marketing analytics workspace": "analytics.dashboard.view", "Financial analytics": "analytics.dashboard.view", "Support analytics": "analytics.dashboard.view", "Report center": "analytics.reports.create", "Security overview": "security.dashboard.view", "Security events": "security.events.read", "Login history": "security.events.read", "Security alerts": "security.alerts.manage", "Security incidents": "security.incidents.manage", "Security identities": "security.users.manage", "Security roles": "security.roles.manage", "Security sessions": "security.sessions.manage", "Security invitations": "security.invitations.manage", "Security MFA": "security.mfa.manage", "Security assessments": "security.assessments.manage", "Security findings": "security.findings.manage", "Security backups": "security.backups.read", "Security API credentials": "security.credentials.manage", "Privacy requests": "security.privacy.manage", "Compliance controls": "security.compliance.manage", "Risk register": "security.risk.manage", "Data inventory": "security.data.manage", "Recovery plans": "security.dr.manage", "Security settings": "security.settings.manage", "Performance overview": "performance.dashboard.view", "Application metrics": "performance.application.view", "API metrics": "performance.application.view", "Database performance": "performance.database.view", "Slow queries": "performance.slow_queries.view", "Cache performance": "performance.cache.view", "Queue monitoring": "performance.queues.view", "Failed jobs": "performance.queues.view", "Scheduler runs": "performance.scheduler.view", "Service health": "performance.health.view", "Web vitals": "performance.application.view", Benchmarks: "performance.benchmarks.view", "Performance alerts": "performance.alerts.manage", "Performance settings": "performance.settings.manage", "QA overview": "qa.dashboard.view" };

Object.assign(requiredPermissions, { "Getting started": "dashboard.read", "Agency operations center": "dashboard.read", "Employee workspace": "projects.read", "Marketing intelligence": "marketing.read", "AI executive intelligence": "ai.dashboard.view", "BI Studio": "analytics.dashboard.view", "Unified administration": "system.view", "Platform control center": "platform.dashboard.view", "Tenant management": "platform.tenants.view", "AI agents": "ai.agents.view", "CDP & omnichannel": "cdp.dashboard.view", "Advertising platform": "advertising.dashboard.view", "SEO intelligence": "seo.intelligence.view", "Social media": "social.platform.view", "Website builder": "websites.view", "Commerce platform": "commerce.platform.view", "Resource operations": "operations.dashboard.view", "Unified operating system": "unified.dashboard.view" });
Object.assign(requiredPermissions, { "SaaS operations": "operations.dashboard.view", "Tenant finance operations": "finance.dashboard.read", "Support tickets": "crm.read" });
Object.assign(requiredPermissions, { "Service assignments": "services.manage" });
Object.assign(requiredPermissions, { "Outstanding invoices": "finance.receivables.read", "Receivables aging": "finance.receivables.read" });
Object.assign(requiredPermissions, { "Bank accounts": "finance.banking.read" });
Object.assign(requiredPermissions, { "Revenue overview": "finance.revenue.read" });
Object.assign(requiredPermissions, { "FP&A overview": "finance.planning.read", "Annual budgets": "finance.planning.read" });
Object.assign(requiredPermissions, { "Accounting overview": "finance.accounting.read", "Chart of accounts": "finance.accounting.read", "Journal entries": "finance.accounting.read", "Trial balance": "finance.accounting.read", "Profit & loss": "finance.accounting.read", "Balance sheet": "finance.accounting.read" });
Object.assign(requiredPermissions, { "Tax overview": "finance.tax.view", "Tax jurisdictions": "finance.tax.jurisdictions.manage", "Tax registrations": "finance.tax.registrations.manage", "Tax codes": "finance.tax.view", "Tax transactions": "finance.tax.transactions.read" });
Object.assign(requiredPermissions, { "Fixed asset overview": "finance.assets.view", "Asset register": "finance.assets.view", "Asset categories": "finance.assets.categories.manage", "Asset depreciation": "finance.assets.depreciation.view", "Asset assignments": "finance.assets.view", "Inventory overview": "finance.inventory.view", "Inventory items": "finance.inventory.items.manage", "Inventory warehouses": "finance.inventory.warehouses.manage", "Inventory movements": "finance.inventory.view" });
Object.assign(requiredPermissions, { "Group finance overview": "finance.group.view", "Legal entities": "finance.group.view", "Ownership structure": "finance.group.view", "Reporting groups": "finance.group.view", "Group chart of accounts": "finance.group.view", "Group account mappings": "finance.group.view", "Intercompany overview": "finance.intercompany.view", "Intercompany agreements": "finance.intercompany.view", "Intercompany transactions": "finance.intercompany.view", "Exchange rate registry": "finance.group.view", "Currency management": "finance.group.view", "Consolidation overview": "finance.group.view", "Treasury overview": "finance.treasury.view" });

const navigation: NavigationItem[] = [
  { label: "Support tickets", href: "/admin/support", icon: "✉", group: "Customer success" },
  { label: "Getting started", href: "/admin/getting-started", icon: "✓", group: "Workspace" },
  { label: "Workspace management", href: "/admin/platform/workspaces", icon: "▦", group: "Platform" },
  { label: "SaaS operations", href: "/admin/saas-operations", icon: "◉", group: "Platform administration" },
  { label: "Service assignments", href: "/admin/service-assignments", icon: "◇", group: "Platform administration" },
  { label: "Agency operations center", href: "/admin/agency", icon: "◈", group: "Agency workspace" },
  { label: "Employee workspace", href: "/admin/employee", icon: "◎", group: "Workforce" },
  { label: "Marketing intelligence", href: "/admin/marketing/intelligence", icon: "✦", group: "Marketing" },
  { label: "AI executive intelligence", href: "/admin/ai/executive", icon: "◇", group: "AI workspace" },
  { label: "Platform control center", href: "/admin/platform", icon: "◆", group: "Platform administration" },
  { label: "Tenant management", href: "/admin/platform/tenants", icon: "♙", group: "Platform administration" },
  { label: "Tenant finance operations", href: "/admin/platform/finance-control-center", icon: "₿", group: "Platform administration" },
  { label: "System overview", href: "/admin/system", icon: "◈", group: "Operations" },
  { label: "System health", href: "/admin/system/health", icon: "✓", group: "Operations" },
  { label: "Feature flags", href: "/admin/system/flags", icon: "⚑", group: "Operations" },
  { label: "Launch readiness", href: "/admin/launch/readiness", icon: "▣", group: "Operations" },
  { label: "Growth overview", href: "/admin/growth", icon: "↗", group: "Growth & ecosystem" },
  { label: "White-label domains", href: "/admin/white-label/domains", icon: "◇", group: "Growth & ecosystem" },
  { label: "Partners", href: "/admin/partners", icon: "♙", group: "Growth & ecosystem" },
  { label: "Global languages", href: "/admin/global/languages", icon: "◎", group: "Growth & ecosystem" },
  { label: "Overview", href: "/admin", icon: "⌂", group: "Workspace" },
  { label: "Executive analytics", href: "/admin/analytics", icon: "◈", group: "Business intelligence" },
  { label: "BI Studio", href: "/admin/analytics/studio", icon: "▦", group: "Business intelligence" },
  { label: "Unified administration", href: "/admin/administration", icon: "⚙", group: "Platform administration" },
  { label: "Business performance", href: "/admin/analytics/business", icon: "▥", group: "Business intelligence" },
  { label: "Customer analytics", href: "/admin/analytics/customers", icon: "♙", group: "Business intelligence" },
  { label: "Sales analytics", href: "/admin/analytics/sales", icon: "↗", group: "Business intelligence" },
  { label: "Project analytics", href: "/admin/analytics/projects", icon: "▣", group: "Business intelligence" },
  { label: "Marketing analytics workspace", href: "/admin/analytics/marketing", icon: "✦", group: "Business intelligence" },
  { label: "Financial analytics", href: "/admin/analytics/finance", icon: "₿", group: "Business intelligence" },
  { label: "Support analytics", href: "/admin/analytics/support", icon: "◌", group: "Business intelligence" },
  { label: "Report center", href: "/admin/analytics/reports", icon: "▤", group: "Business intelligence" },
  { label: "Security overview", href: "/admin/security", icon: "◈", group: "Security center" },
  { label: "Security events", href: "/admin/security/events", icon: "≡", group: "Security center" },
  { label: "Login history", href: "/admin/security/login-history", icon: "↗", group: "Security center" },
  { label: "Security alerts", href: "/admin/security/alerts", icon: "!", group: "Security center" },
  { label: "Security incidents", href: "/admin/security/incidents", icon: "△", group: "Security center" },
  { label: "Security identities", href: "/admin/security/users", icon: "♙", group: "Security center" },
  { label: "Security roles", href: "/admin/security/roles", icon: "◇", group: "Security center" },
  { label: "Security sessions", href: "/admin/security/sessions", icon: "⌁", group: "Security center" },
  { label: "Security invitations", href: "/admin/security/invitations", icon: "✉", group: "Security center" },
  { label: "Security MFA", href: "/admin/security/mfa", icon: "♢", group: "Security center" },
  { label: "Security assessments", href: "/admin/security/assessments", icon: "✓", group: "Security center" },
  { label: "Security findings", href: "/admin/security/findings", icon: "⌕", group: "Security center" },
  { label: "Security backups", href: "/admin/security/backups", icon: "▣", group: "Security center" },
  { label: "Security API credentials", href: "/admin/security/credentials", icon: "⌘", group: "Security center" },
  { label: "Privacy requests", href: "/admin/security/privacy-requests", icon: "◌", group: "Security center" },
  { label: "Compliance controls", href: "/admin/security/compliance", icon: "✓", group: "Security center" },
  { label: "Risk register", href: "/admin/security/risks", icon: "△", group: "Security center" },
  { label: "Data inventory", href: "/admin/security/data-inventory", icon: "▤", group: "Security center" },
  { label: "Recovery plans", href: "/admin/security/recovery-plans", icon: "↻", group: "Security center" },
  { label: "Security settings", href: "/admin/security/settings", icon: "⚙", group: "Security center" },
  { label: "Performance overview", href: "/admin/performance", icon: "◈", group: "Performance center" },
  { label: "Application metrics", href: "/admin/performance/application", icon: "↗", group: "Performance center" },
  { label: "API metrics", href: "/admin/performance/api-metrics", icon: "≡", group: "Performance center" },
  { label: "Database performance", href: "/admin/performance/database", icon: "▦", group: "Performance center" },
  { label: "Slow queries", href: "/admin/performance/slow-queries", icon: "⌕", group: "Performance center" },
  { label: "Cache performance", href: "/admin/performance/cache", icon: "⌁", group: "Performance center" },
  { label: "Queue monitoring", href: "/admin/performance/queues", icon: "◷", group: "Performance center" },
  { label: "Failed jobs", href: "/admin/performance/failed-jobs", icon: "!", group: "Performance center" },
  { label: "Scheduler runs", href: "/admin/performance/scheduler", icon: "□", group: "Performance center" },
  { label: "Service health", href: "/admin/performance/health", icon: "✓", group: "Performance center" },
  { label: "Web vitals", href: "/admin/performance/web-vitals", icon: "▥", group: "Performance center" },
  { label: "Benchmarks", href: "/admin/performance/benchmarks", icon: "◇", group: "Performance center" },
  { label: "Performance alerts", href: "/admin/performance/alerts", icon: "△", group: "Performance center" },
  { label: "Performance settings", href: "/admin/performance/settings", icon: "⚙", group: "Performance center" },
  { label: "QA overview", href: "/admin/qa", icon: "✓", group: "Quality assurance" },
  { label: "AI workspace", href: "/admin/ai", icon: "✦", group: "AI workspace" },
  { label: "AI agents", href: "/admin/ai/agents", icon: "♢", group: "AI workspace" },
  { label: "CDP & omnichannel", href: "/admin/cdp", icon: "◎", group: "Customer data" },
  { label: "Advertising platform", href: "/admin/advertising", icon: "◒", group: "Marketing" },
  { label: "SEO intelligence", href: "/admin/seo-intelligence", icon: "⌕", group: "Marketing" },
  { label: "Social media", href: "/admin/social", icon: "◎", group: "Marketing" },
  { label: "Website builder", href: "/admin/websites", icon: "▱", group: "Website management" },
  { label: "Commerce platform", href: "/admin/commerce", icon: "₿", group: "Marketing" },
  { label: "Resource operations", href: "/admin/operations", icon: "◫", group: "Operations" },
  { label: "Unified operating system", href: "/admin/unified", icon: "✦", group: "Operations" },
  { label: "CRM overview", href: "/admin/crm", icon: "◉", group: "CRM" },
  { label: "Clients", href: "/admin/crm/clients", icon: "♙", group: "CRM" },
  { label: "Companies", href: "/admin/crm/companies", icon: "▦", group: "CRM" },
  { label: "Contacts", href: "/admin/crm/contacts", icon: "◎", group: "CRM" },
  { label: "Leads", href: "/admin/crm/leads", icon: "↗", group: "CRM" },
  { label: "Contact inquiries", href: "/admin/crm/inquiries", icon: "✉", group: "CRM" },
  { label: "Sales pipeline", href: "/admin/crm/deals", icon: "▥", group: "CRM" },
  { label: "Quotations", href: "/admin/crm/quotations", icon: "▤", group: "CRM" },
  { label: "Lead scoring", href: "/admin/crm/lead-scoring", icon: "◒", group: "CRM" },
  { label: "Lead sources", href: "/admin/crm/lead-sources", icon: "⌁", group: "CRM" },
  { label: "Follow-ups", href: "/admin/crm/follow-ups", icon: "◷", group: "CRM" },
  { label: "CRM calendar", href: "/admin/crm/calendar", icon: "□", group: "CRM" },
  { label: "Activities", href: "/admin/crm/activities", icon: "☷", group: "CRM" },
  { label: "Consultations", href: "/admin/crm/consultations", icon: "◫", group: "CRM" },
  { label: "Communications", href: "/admin/crm/communications", icon: "✉", group: "CRM" },
  { label: "Notes", href: "/admin/crm/notes", icon: "▤", group: "CRM" },
  { label: "Tags", href: "/admin/crm/tags", icon: "#", group: "CRM" },
  { label: "Reports", href: "/admin/crm/reports", icon: "▥", group: "CRM" },
  { label: "CRM settings", href: "/admin/crm/settings", icon: "⚙", group: "CRM" },
  { label: "Segments", href: "/admin/crm/segments", icon: "◌", group: "CRM" },
  { label: "Leads & inquiries", href: "/admin/leads", icon: "↗", group: "Workspace" },
  { label: "Project dashboard", href: "/admin/projects", icon: "▣", group: "Delivery" },
  { label: "All projects", href: "/admin/projects/all", icon: "▦", group: "Delivery" },
  { label: "Task board", href: "/admin/projects/tasks", icon: "☷", group: "Delivery" },
  { label: "Project templates", href: "/admin/projects/templates", icon: "◇", group: "Delivery" },
  { label: "Timesheets", href: "/admin/projects/timesheets", icon: "◷", group: "Delivery" },
  { label: "Project reports", href: "/admin/projects/reports", icon: "▥", group: "Delivery" },
  { label: "Marketing overview", href: "/admin/marketing", icon: "✦", group: "Marketing" },
  { label: "Marketing campaigns", href: "/admin/marketing/campaigns", icon: "▣", group: "Marketing" },
  { label: "Marketing calendar", href: "/admin/marketing/calendar", icon: "□", group: "Marketing" },
  { label: "Marketing SEO", href: "/admin/marketing/seo", icon: "⌕", group: "Marketing" },
  { label: "Marketing social", href: "/admin/marketing/social", icon: "◎", group: "Marketing" },
  { label: "Marketing advertising", href: "/admin/marketing/advertising", icon: "◒", group: "Marketing" },
  { label: "Marketing content", href: "/admin/marketing/content", icon: "✎", group: "Marketing" },
  { label: "Marketing email", href: "/admin/marketing/email", icon: "✉", group: "Marketing" },
  { label: "Marketing automation", href: "/admin/marketing/automation", icon: "⌁", group: "Marketing" },
  { label: "Marketing analytics", href: "/admin/marketing/analytics", icon: "▥", group: "Marketing" },
  { label: "Marketing reports", href: "/admin/marketing/reports", icon: "▤", group: "Marketing" },
  { label: "Marketing integrations", href: "/admin/marketing/integrations", icon: "↔", group: "Marketing" },
  { label: "Marketing settings", href: "/admin/marketing/settings", icon: "⚙", group: "Marketing" },
  { label: "Finance overview", href: "/admin/finance", icon: "₿", group: "Finance" },
  { label: "Unified finance control center", href: "/admin/finance/control-center", icon: "◎", group: "Finance" },
  { label: "Pricing", href: "/admin/finance/pricing", icon: "◇", group: "Finance" },
  { label: "Finance packages", href: "/admin/finance/packages", icon: "▣", group: "Finance" },
  { label: "Finance quotations", href: "/admin/finance/quotations", icon: "▤", group: "Finance" },
  { label: "Contracts", href: "/admin/finance/contracts", icon: "▱", group: "Finance" },
  { label: "Orders", href: "/admin/finance/orders", icon: "▥", group: "Finance" },
  { label: "Invoices", href: "/admin/finance/invoices", icon: "▤", group: "Finance" },
  { label: "Outstanding invoices", href: "/admin/finance/outstanding-invoices", icon: "◌", group: "Finance" },
  { label: "Receivables aging", href: "/admin/finance/receivables-aging", icon: "▥", group: "Finance" },
  { label: "Payments", href: "/admin/finance/payments", icon: "↔", group: "Finance" },
  { label: "Payment proofs", href: "/admin/finance/payment-proofs", icon: "⌁", group: "Finance" },
  { label: "Payment methods", href: "/admin/finance/payment-methods", icon: "◈", group: "Finance" },
  { label: "Receipts", href: "/admin/finance/receipts", icon: "▤", group: "Finance" },
  { label: "Subscriptions", href: "/admin/finance/subscriptions", icon: "◷", group: "Finance" },
  { label: "Refunds", href: "/admin/finance/refunds", icon: "↩", group: "Finance" },
  { label: "Credit notes", href: "/admin/finance/credit-notes", icon: "▤", group: "Finance" },
  { label: "Expenses", href: "/admin/finance/expenses", icon: "⌁", group: "Finance" },
  { label: "Vendors", href: "/admin/finance/vendors", icon: "♙", group: "Finance" },
  { label: "Currencies", href: "/admin/finance/currencies", icon: "$", group: "Finance" },
  { label: "Tax rates", href: "/admin/finance/taxes", icon: "%", group: "Finance" },
  { label: "Tax overview", href: "/admin/finance/tax-overview", icon: "%", group: "Tax management" },
  { label: "Tax jurisdictions", href: "/admin/finance/tax-jurisdictions", icon: "◎", group: "Tax management" },
  { label: "Tax registrations", href: "/admin/finance/tax-registrations", icon: "▣", group: "Tax management" },
  { label: "Tax codes", href: "/admin/finance/tax-codes", icon: "#", group: "Tax management" },
  { label: "Tax transactions", href: "/admin/finance/tax-transactions", icon: "≡", group: "Tax management" },
  { label: "Discounts", href: "/admin/finance/discounts", icon: "−", group: "Finance" },
  { label: "Finance reports", href: "/admin/finance/reports", icon: "▥", group: "Finance" },
  { label: "Finance transactions", href: "/admin/finance/transactions", icon: "≡", group: "Finance" },
  { label: "Billing settings", href: "/admin/finance/settings", icon: "⚙", group: "Finance" },
  { label: "Bank accounts", href: "/admin/finance/banking/accounts", icon: "▣", group: "Banking" },
  { label: "Revenue overview", href: "/admin/finance/revenue-overview", icon: "↗", group: "Finance" },
  { label: "FP&A overview", href: "/admin/finance/planning-overview", icon: "◒", group: "Financial planning" },
  { label: "Annual budgets", href: "/admin/finance/planning-budgets", icon: "▦", group: "Financial planning" },
  { label: "Accounting overview", href: "/admin/finance/accounting-overview", icon: "◉", group: "Accounting" },
  { label: "Chart of accounts", href: "/admin/finance/accounting-accounts", icon: "▦", group: "Accounting" },
  { label: "Journal entries", href: "/admin/finance/accounting-journals", icon: "≡", group: "Accounting" },
  { label: "Trial balance", href: "/admin/finance/accounting-trial-balance", icon: "▥", group: "Accounting" },
  { label: "Profit & loss", href: "/admin/finance/accounting-profit-loss", icon: "↗", group: "Accounting" },
  { label: "Balance sheet", href: "/admin/finance/accounting-balance-sheet", icon: "▤", group: "Accounting" },
  { label: "Group finance overview", href: "/admin/finance/group-overview", icon: "◉", group: "Group finance" },
  { label: "Legal entities", href: "/admin/finance/legal-entities", icon: "♙", group: "Group finance" },
  { label: "Ownership structure", href: "/admin/finance/ownership-structure", icon: "⌘", group: "Group finance" },
  { label: "Reporting groups", href: "/admin/finance/reporting-groups", icon: "▦", group: "Group finance" },
  { label: "Group chart of accounts", href: "/admin/finance/group-accounts", icon: "▤", group: "Group finance" },
  { label: "Group account mappings", href: "/admin/finance/group-mappings", icon: "↔", group: "Group finance" },
  { label: "Intercompany overview", href: "/admin/finance/intercompany-overview", icon: "◌", group: "Intercompany accounting" },
  { label: "Intercompany agreements", href: "/admin/finance/intercompany-agreements", icon: "▱", group: "Intercompany accounting" },
  { label: "Intercompany transactions", href: "/admin/finance/intercompany-transactions", icon: "≡", group: "Intercompany accounting" },
  { label: "Exchange rate registry", href: "/admin/finance/exchange-rates", icon: "$", group: "Currency management" },
  { label: "Currency management", href: "/admin/finance/currency-management", icon: "%", group: "Currency management" },
  { label: "Consolidation overview", href: "/admin/finance/consolidation-overview", icon: "▥", group: "Consolidation" },
  { label: "Treasury overview", href: "/admin/finance/treasury-overview", icon: "₿", group: "Global treasury" },
  { label: "Fixed asset overview", href: "/admin/finance/fixed-assets-overview", icon: "▣", group: "Fixed assets" },
  { label: "Asset register", href: "/admin/finance/asset-register", icon: "▤", group: "Fixed assets" },
  { label: "Asset categories", href: "/admin/finance/asset-categories", icon: "#", group: "Fixed assets" },
  { label: "Asset depreciation", href: "/admin/finance/asset-depreciation", icon: "↘", group: "Fixed assets" },
  { label: "Asset assignments", href: "/admin/finance/asset-assignments", icon: "♙", group: "Fixed assets" },
  { label: "Inventory overview", href: "/admin/finance/inventory-overview", icon: "◈", group: "Inventory" },
  { label: "Inventory items", href: "/admin/finance/inventory-items", icon: "▦", group: "Inventory" },
  { label: "Inventory warehouses", href: "/admin/finance/inventory-warehouses", icon: "⌂", group: "Inventory" },
  { label: "Inventory movements", href: "/admin/finance/inventory-movements", icon: "≡", group: "Inventory" },
  { label: "Pages & builder", href: "/admin/pages", icon: "▱", group: "Website management" },
  { label: "Services", href: "/admin/services", icon: "✦", group: "Website management" },
  { label: "Pricing & packages", href: "/admin/packages", icon: "▣", group: "Website management" },
  { label: "Portfolio & case studies", href: "/admin/portfolio", icon: "◫", group: "Website management" },
  { label: "Blog management", href: "/admin/blog", icon: "✎", group: "Website management" },
  { label: "Blog categories", href: "/admin/blog-categories", icon: "#", group: "Website management" },
  { label: "Testimonials", href: "/admin/testimonials", icon: "“", group: "Website management" },
  { label: "FAQ management", href: "/admin/faqs", icon: "?", group: "Website management" },
  { label: "Media library", href: "/admin/media", icon: "▧", group: "Website management" },
  { label: "Appearance & branding", href: "/admin/appearance", icon: "◈", group: "Website management" },
  { label: "Header & navigation", href: "/admin/navigation", icon: "☰", group: "Website management" },
  { label: "Homepage sections", href: "/admin/homepage-sections", icon: "⌘", group: "Website management" },
  { label: "Hero banner", href: "/admin/hero", icon: "▤", group: "Website management" },
  { label: "Footer & social links", href: "/admin/footer", icon: "↘", group: "Website management" },
  { label: "SEO settings", href: "/admin/seo", icon: "⌕", group: "Website management" },
  { label: "Contact information", href: "/admin/contact", icon: "@", group: "Website management" },
  { label: "User management", href: "/admin/users", icon: "♙", group: "Organization" },
  { label: "Roles & permissions", href: "/admin/roles", icon: "◇", group: "Organization" },
  { label: "General settings", href: "/admin/general", icon: "⚙", group: "Organization" },
  { label: "Audit logs", href: "/admin/audit-logs", icon: "≡", group: "System" },
];

const themeEvent = "northstar-theme-change";
const sidebarEvent = "northstar-admin-sidebar-change";
function subscribeToPreference(event: string, callback: () => void) { window.addEventListener(event, callback); return () => window.removeEventListener(event, callback); }
function getDarkTheme() { return document.documentElement.dataset.theme === "dark"; }
function getLightTheme() { return false; }
function getCollapsed() { return window.localStorage.getItem("northstar.admin.sidebar") === "collapsed"; }
function getExpandedSidebar() { return false; }

export function AdminShell({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const login = ["/admin/login", "/admin/forgot-password", "/admin/reset-password"].includes(pathname);
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [preferencesReady, setPreferencesReady] = useState(false);
  const darkPreference = useSyncExternalStore((callback) => subscribeToPreference(themeEvent, callback), getDarkTheme, getLightTheme);
  const collapsedPreference = useSyncExternalStore((callback) => subscribeToPreference(sidebarEvent, callback), getCollapsed, getExpandedSidebar);
  // Keep the server render and the first client render identical. Browser
  // preferences are applied after mount, once hydration has completed.
  const dark = preferencesReady ? darkPreference : false;
  const collapsed = preferencesReady ? collapsedPreference : false;
  const admin = useCurrentAdmin(!login);

  useEffect(() => {
    if (!login && !admin.loading && (admin.error || (admin.data && !admin.data.roles?.some((role) => role !== "customer")))) router.replace("/admin/login");
  }, [admin.data, admin.error, admin.loading, login, router]);

  useEffect(() => {
    const storedTheme = window.localStorage.getItem("northstar.theme");
    if (storedTheme === "dark" || storedTheme === "light") {
      document.documentElement.dataset.theme = storedTheme;
      window.dispatchEvent(new Event(themeEvent));
    }
    const frame = window.requestAnimationFrame(() => setPreferencesReady(true));
    return () => window.cancelAnimationFrame(frame);
  }, []);

  if (login) return <>{children}</>;
  if (admin.loading) return <div className="flex min-h-screen items-center justify-center bg-background text-sm font-semibold text-muted-foreground">Loading control center…</div>;
  if (admin.error || !admin.data || !admin.data.roles?.some((role) => role !== "customer")) return <div className="flex min-h-screen items-center justify-center bg-background px-6 text-center text-sm font-semibold text-muted-foreground">This account is not authorized for the administrator workspace.</div>;

  const active = navigation.slice().sort((left, right) => right.href.length - left.href.length).find((item) => item.href === pathname || pathname.startsWith(`${item.href}/`));
  const permissions = new Set(admin.data.permissions ?? []);
  const visibleNavigation = navigation.filter((item) => { const required = requiredPermissions[item.label]; return !required || permissions.has(required); });
  const groups = Array.from(new Set(visibleNavigation.map((item) => item.group)));
  function toggleTheme() { const next = !dark; document.documentElement.dataset.theme = next ? "dark" : "light"; window.localStorage.setItem("northstar.theme", next ? "dark" : "light"); window.dispatchEvent(new Event(themeEvent)); }
  function toggleSidebar() { window.localStorage.setItem("northstar.admin.sidebar", collapsed ? "expanded" : "collapsed"); window.dispatchEvent(new Event(sidebarEvent)); }
  async function logout() { await adminLogout().catch(() => undefined); router.replace("/admin/login"); }

  return <div className="admin-shell min-h-screen bg-background text-foreground">
    {sidebarOpen && <button aria-label="Close navigation" className="fixed inset-0 z-40 bg-slate-950/30 lg:hidden" onClick={() => setSidebarOpen(false)} />}
    <aside className={`fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-border bg-sidebar transition-transform lg:translate-x-0 ${sidebarOpen ? "translate-x-0" : "-translate-x-full"} ${collapsed ? "lg:w-20" : "lg:w-64"}`}>
      <div className="flex h-16 items-center justify-between border-b border-border px-4"><Link href="/admin" className="flex items-center gap-3" onClick={() => setSidebarOpen(false)}><span className="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-lg font-extrabold text-white">N</span>{!collapsed && <span className="text-lg font-extrabold tracking-[-0.04em]">northstar<span className="text-emerald-600">.</span></span>}</Link><button className="rounded-lg p-2 text-muted-foreground hover:bg-muted lg:hidden" onClick={() => setSidebarOpen(false)} aria-label="Close sidebar"><X size={18} /></button></div>
      <nav className="flex-1 overflow-y-auto px-3 py-4" aria-label="Admin navigation">{groups.map((group) => <div key={group} className="mb-5"><p className={`mb-2 px-3 text-[10px] font-extrabold uppercase tracking-[0.16em] text-muted-foreground ${collapsed ? "lg:sr-only" : ""}`}>{group}</p><div className="grid gap-1">{visibleNavigation.filter((item) => item.group === group).map((item) => { const selected = active?.href === item.href; return <Link key={item.href} href={item.href} title={collapsed ? item.label : undefined} onClick={() => setSidebarOpen(false)} className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold transition ${selected ? "bg-sidebar-active text-sidebar-active-foreground" : "text-slate-700 hover:bg-muted hover:text-foreground"}`}><span className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-sm ${selected ? "bg-emerald-600 text-white" : "bg-muted text-muted-foreground"}`}>{item.icon}</span>{!collapsed && <span className="truncate">{item.label}</span>}</Link>; })}</div></div>)}</nav>
      <div className="border-t border-border p-3"><button onClick={toggleSidebar} className="hidden w-full items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-bold text-muted-foreground hover:bg-muted lg:flex" aria-label={collapsed ? "Expand sidebar" : "Collapse sidebar"}>{collapsed ? <PanelLeftOpen size={16} /> : <><PanelLeftClose size={16} /> Collapse menu</>}</button></div>
    </aside>
    <div className={`min-h-screen transition-[padding] lg:pl-64 ${collapsed ? "lg:pl-20" : ""}`}>
      <header className="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-header/95 px-4 backdrop-blur sm:px-6"><div className="flex items-center gap-3"><button className="rounded-lg p-2 text-muted-foreground hover:bg-muted lg:hidden" onClick={() => setSidebarOpen(true)} aria-label="Open navigation"><Menu size={20} /></button><div className="hidden items-center gap-2 text-sm text-muted-foreground sm:flex"><ShieldCheck size={17} className="text-emerald-600" /><span>Admin workspace</span><ChevronRight size={15} /><span className="font-bold text-foreground">{active?.label ?? "Overview"}</span></div></div><div className="flex items-center gap-2"><Link href="/" target="_blank" className="hidden items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold text-foreground hover:bg-muted sm:inline-flex"><ExternalLink size={15} /> View site</Link><Link href="/admin/leads" className="hidden rounded-lg border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-50 md:inline-flex">New inquiry</Link><button type="button" onClick={toggleTheme} className="rounded-lg p-2 text-muted-foreground hover:bg-muted" aria-label={dark ? "Use light theme" : "Use dark theme"}>{dark ? <Sun size={18} /> : <Moon size={18} />}</button><details className="relative"><summary className="flex cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-muted"><span className="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-xs font-extrabold text-emerald-700">{admin.data.name.slice(0, 1).toUpperCase()}</span><span className="hidden text-right sm:block"><span className="block text-xs font-bold text-foreground">{admin.data.name}</span><span className="block text-[11px] text-muted-foreground">{admin.data.roles?.join(" · ")}</span></span><ChevronDown size={15} className="text-muted-foreground" /></summary><div className="absolute right-0 top-12 z-50 w-56 rounded-xl border border-border bg-surface-elevated p-2 shadow-xl"><p className="px-3 py-2 text-xs text-muted-foreground">Signed in as {admin.data.email}</p><button onClick={logout} className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-bold text-foreground hover:bg-muted"><LogOut size={15} /> Sign out</button></div></details></div></header>
      <main className="mx-auto max-w-[1600px] p-4 sm:p-6"><div className="mb-5 flex items-center gap-2 text-xs text-muted-foreground"><Link href="/admin" className="hover:text-emerald-700">Workspace</Link><ChevronRight size={14} /><span className="font-bold text-foreground">{active?.label ?? "Overview"}</span></div>{children}</main>
    </div>
  </div>;
}

export { navigation as adminNavigation };
