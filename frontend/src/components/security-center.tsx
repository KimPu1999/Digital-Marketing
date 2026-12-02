"use client";

import { useState } from "react";
import { adminMutate, useAdminRequest } from "@/lib/admin-api";
import { formatUiValue } from "@/components/ui-value";

type MetricKey = "users" | "active_administrators" | "active_customers" | "verified_users" | "unverified_users" | "mfa_enabled" | "active_sessions" | "failed_logins_24h" | "suspicious_events_24h" | "blocked_unauthorized_24h" | "open_alerts" | "open_incidents" | "open_vulnerabilities";
type Dashboard = { data: { metrics: Record<MetricKey, number>; latest_backup: Record<string, unknown> | null; latest_restore_verification: Record<string, unknown> | null; integration_credentials: { configured: number; connected: number; attention_required: number }; score: null } };
type ListResponse = { data: Record<string, unknown>[] | { data: Record<string, unknown>[]; meta?: { total: number } } };

const metricLabels: Record<MetricKey, string> = { users: "Users", active_administrators: "Active administrators", active_customers: "Active customers", verified_users: "Verified users", unverified_users: "Unverified users", mfa_enabled: "MFA enabled", active_sessions: "Active sessions", failed_logins_24h: "Failed logins · 24h", suspicious_events_24h: "Suspicious events · 24h", blocked_unauthorized_24h: "Blocked access · 24h", open_alerts: "Open alerts", open_incidents: "Open incidents", open_vulnerabilities: "Open findings" };
const sections: Record<string, { label: string; path?: string; permission: string }> = {
  overview: { label: "Security overview", path: "/admin/security/dashboard", permission: "security.dashboard.view" },
  events: { label: "Security events", path: "/admin/security/events", permission: "security.events.read" },
  "login-history": { label: "Login history", path: "/admin/security/login-history", permission: "security.events.read" },
  alerts: { label: "Alerts", path: "/admin/security/alerts", permission: "security.alerts.manage" },
  incidents: { label: "Incidents", path: "/admin/security/incidents", permission: "security.incidents.manage" },
  users: { label: "Identity & users", path: "/admin/security/users", permission: "security.users.manage" },
  roles: { label: "Roles", path: "/admin/security/roles", permission: "security.roles.manage" },
  "permission-matrix": { label: "Permission matrix", path: "/admin/security/permission-matrix", permission: "security.roles.manage" },
  sessions: { label: "Sessions & devices", path: "/admin/security/sessions", permission: "security.sessions.manage" },
  invitations: { label: "Invitations", path: "/admin/security/invitations", permission: "security.invitations.manage" },
  assessments: { label: "Assessments", path: "/admin/security/assessments", permission: "security.assessments.manage" },
  findings: { label: "Vulnerability findings", path: "/admin/security/findings", permission: "security.findings.manage" },
  backups: { label: "Backups & restore", path: "/admin/security/backups", permission: "security.backups.read" },
  settings: { label: "Security settings", path: "/admin/security/settings", permission: "security.settings.manage" },
  mfa: { label: "MFA & account security", path: "/account/security", permission: "security.mfa.manage" },
  passkeys: { label: "Passkeys", permission: "security.mfa.manage" },
  policies: { label: "Policies", permission: "security.policies.manage" },
  "api-security": { label: "API security", permission: "security.dashboard.view" },
  credentials: { label: "API credentials", path: "/admin/security/governance/credentials", permission: "security.credentials.manage" },
  "privacy-requests": { label: "Privacy requests", path: "/admin/security/governance/privacy-requests", permission: "security.privacy.manage" },
  compliance: { label: "Compliance controls", path: "/admin/security/governance/compliance-controls", permission: "security.compliance.manage" },
  risks: { label: "Risk register", path: "/admin/security/governance/risks", permission: "security.risk.manage" },
  "data-inventory": { label: "Data inventory", path: "/admin/security/governance/data-inventory", permission: "security.data.manage" },
  "recovery-plans": { label: "Recovery plans", path: "/admin/security/governance/recovery-plans", permission: "security.dr.manage" },
  "db-security": { label: "Database security", permission: "security.dashboard.view" },
  "file-security": { label: "File security", permission: "security.dashboard.view" },
};

function display(value: unknown): string { return formatUiValue(value); }

export function SecurityCenter({ section = "overview" }: { section?: string }) {
  const config = sections[section] ?? sections.overview;
  const isDashboard = section === "overview";
  const isMfa = section === "mfa";
  const response = useAdminRequest<Dashboard | ListResponse>(config.path ?? "/admin/security/dashboard", { data: isDashboard ? { metrics: {}, latest_backup: null, latest_restore_verification: null, integration_credentials: { configured: 0, connected: 0, attention_required: 0 }, score: null } : { data: [] } } as Dashboard | ListResponse);

  if (response.loading) return <div className="rounded-2xl border border-slate-200 bg-white p-8 text-sm font-semibold text-slate-500">Loading security controls…</div>;
  if (response.error) return <div className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-sm font-semibold text-rose-700">{response.error}</div>;
  if (isMfa) return <MfaPanel />;
  if (!config.path) return <UnavailableSection label={config.label} />;
  if (isDashboard) return <DashboardPanel response={response.data as Dashboard} />;
  return <ListPanel section={section} label={config.label} response={response.data as ListResponse} reload={response.reload} />;
}

function DashboardPanel({ response }: { response: Dashboard }) {
  const metrics = response.data.metrics;
  return <main>
    <p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Security center</p>
    <div className="mt-2 flex flex-wrap items-end justify-between gap-4"><div><h1 className="text-3xl font-extrabold tracking-tight text-slate-950">Security overview</h1><p className="mt-2 max-w-2xl text-sm text-slate-500">Live identity, session, authentication, alert, and recovery signals from the application database.</p></div><span className="rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800">Score unavailable until assessment data exists</span></div>
    <div className="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{(Object.keys(metricLabels) as MetricKey[]).map((key) => <div className="rounded-2xl border border-slate-200 bg-white p-5" key={key}><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{metricLabels[key]}</p><p className="mt-3 text-3xl font-extrabold text-slate-950">{metrics[key] ?? 0}</p></div>)}</div>
    <div className="mt-6 grid gap-5 xl:grid-cols-3"><StatusCard title="Integration credentials" values={response.data.integration_credentials} /><StatusCard title="Latest backup" values={response.data.latest_backup ?? { status: "No backup record" }} /><StatusCard title="Restore verification" values={response.data.latest_restore_verification ?? { status: "No verification record" }} /></div>
  </main>;
}

function StatusCard({ title, values }: { title: string; values: Record<string, unknown> }) { return <section className="rounded-2xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold text-slate-950">{title}</h2><dl className="mt-4 grid gap-2">{Object.entries(values).map(([key, value]) => <div className="flex justify-between gap-3 border-b border-slate-100 py-2 text-sm" key={key}><dt className="text-slate-500">{key.replaceAll("_", " ")}</dt><dd className="text-right font-bold text-slate-800">{display(value)}</dd></div>)}</dl></section>; }

function ListPanel({ section, label, response, reload }: { section: string; label: string; response: ListResponse; reload: () => void }) {
  const [message, setMessage] = useState<string | null>(null);
  const rows = Array.isArray(response.data) ? response.data : Array.isArray(response.data.data) ? response.data.data : [];
  const resolveAlert = async (id: unknown) => { try { await adminMutate(`/admin/security/alerts/${String(id)}/resolve`, "PATCH"); setMessage("Alert resolved."); reload(); } catch (error) { setMessage(error instanceof Error ? error.message : "Unable to update alert."); } };
  return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Security center</p><div className="mt-2 flex items-end justify-between gap-4"><div><h1 className="text-3xl font-extrabold tracking-tight text-slate-950">{label}</h1><p className="mt-2 text-sm text-slate-500">{rows.length ? `${rows.length} records loaded from the protected security API.` : `No ${label.toLowerCase()} records are available yet.`}</p></div><button type="button" onClick={reload} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Refresh</button></div>{message && <p className="mt-4 rounded-lg bg-emerald-50 p-3 text-sm font-semibold text-emerald-700">{message}</p>}<div className="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white"><table className="min-w-full text-left text-sm"><thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-3">Record</th><th className="px-4 py-3">Status / type</th><th className="px-4 py-3">Details</th><th className="px-4 py-3">Time</th>{section === "alerts" && <th className="px-4 py-3">Action</th>}</tr></thead><tbody className="divide-y divide-slate-100">{rows.map((row, index) => <tr key={String(row.id ?? index)}><td className="max-w-[18rem] px-4 py-3 font-bold text-slate-800">{display(row.title ?? row.event_type ?? row.email ?? row.name ?? row.device_name ?? `Record ${index + 1}`)}</td><td className="px-4 py-3 text-slate-600">{display(row.status ?? row.outcome ?? row.severity ?? row.role ?? "—")}</td><td className="max-w-[28rem] px-4 py-3 text-xs text-slate-500">{display(row.description ?? row.failure_reason ?? row.user_agent ?? row.permissions ?? row.scope ?? row.package_or_area ?? row.ip_address ?? "—")}</td><td className="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{display(row.occurred_at ?? row.detected_at ?? row.last_activity ?? row.created_at ?? row.updated_at)}</td>{section === "alerts" && <td className="px-4 py-3">{row.status === "open" && <button type="button" onClick={() => void resolveAlert(row.id)} className="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">Resolve</button>}</td>}</tr>)}{!rows.length && <tr><td className="px-4 py-12 text-center text-slate-500" colSpan={section === "alerts" ? 5 : 4}>No security records found in the protected API.</td></tr>}</tbody></table></div></main>;
}

function MfaPanel() { const state = useAdminRequest<{ data: { mfa: { enabled: boolean; confirmed_at: string | null; recovery_codes_remaining: number }; passkeys: { available: boolean; reason: string } } }>("/account/security", { data: { mfa: { enabled: false, confirmed_at: null, recovery_codes_remaining: 0 }, passkeys: { available: false, reason: "" } } }); const account = state.data.data; return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Account protection</p><h1 className="mt-2 text-3xl font-extrabold">MFA & passkeys</h1><div className="mt-6 grid gap-5 md:grid-cols-2"><section className="rounded-2xl border border-slate-200 bg-white p-6"><h2 className="font-extrabold">Authenticator app</h2><p className="mt-2 text-sm text-slate-500">TOTP enrollment is available from the account security API. MFA is not silently enforced until a verified challenge flow is configured.</p><p className="mt-5 text-sm font-bold text-slate-800">Status: {account.mfa.enabled ? "Enabled" : "Not enabled"}</p><p className="mt-1 text-xs text-slate-500">Recovery codes remaining: {account.mfa.recovery_codes_remaining}</p></section><section className="rounded-2xl border border-slate-200 bg-white p-6"><h2 className="font-extrabold">Passkeys</h2><p className="mt-2 text-sm text-slate-500">{account.passkeys.reason || "WebAuthn provider unavailable."}</p></section></div></main>; }

function UnavailableSection({ label }: { label: string }) { return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Security center</p><h1 className="mt-2 text-3xl font-extrabold">{label}</h1><div className="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500">This control has no configured provider in the current environment, so the interface does not display fabricated status or actions.</div></main>; }
