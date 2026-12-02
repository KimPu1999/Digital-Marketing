"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { parsePaginator, parseSupportResponse, selectSupportOrganization, type SupportResponse } from "@/lib/client-portal-contract";
import { authLogout, authMe, type AuthUser } from "@/lib/auth-api";
import { clientGet, clientMutate } from "@/lib/client-api";
import { UiValue } from "@/components/ui-value";

type Envelope<T> = { data: T };
type Dashboard = { membership: { has_membership: boolean; client_count: number; email_verified: boolean }; counts: Record<string, number>; projects: Array<{ id: number; name: string; status: string; expected_end_date?: string }>; invoices: Array<{ number: string; currency: string; total: string; paid_amount: string; status: string; due_date?: string }>; subscriptions: Array<{ number: string; currency: string; amount: string; billing_frequency: string; next_billing_at?: string }>; financial: { outstanding_by_currency: Record<string, number>; confirmed_by_currency: Record<string, number> }; analytics: Array<{ metric: string; currency: string; value: number; last_synchronized_at: string | null }> };
type Row = Record<string, unknown>;
function recordRows(value: unknown): Row[] { return Array.isArray(value) ? value.filter((item): item is Row => Boolean(item) && typeof item === "object" && !Array.isArray(item)) : []; }

const nav = [{ href: "/dashboard", label: "Dashboard" }, { href: "/portal/services", label: "My services" }, { href: "/portal/orders", label: "My orders" }, { href: "/portal/projects", label: "My projects" }, { href: "/portal/campaigns", label: "Campaigns" }, { href: "/portal/analytics", label: "Analytics" }, { href: "/portal/reports", label: "Reports" }, { href: "/portal/documents", label: "Documents" }, { href: "/portal/quotations", label: "Quotations" }, { href: "/portal/contracts", label: "Contracts" }, { href: "/portal/invoices", label: "Invoices" }, { href: "/portal/payments", label: "Payments" }, { href: "/portal/payment-proofs", label: "Payment proofs" }, { href: "/portal/receipts", label: "Receipts" }, { href: "/portal/subscriptions", label: "Subscriptions" }, { href: "/portal/refunds", label: "Refunds" }, { href: "/portal/approvals", label: "Approvals" }, { href: "/portal/support", label: "Support" }, { href: "/portal/settings", label: "Settings" }, { href: "/account/profile", label: "Profile" }, { href: "/account/security", label: "Security" }];

export function ClientPortalPage({ view = "dashboard", projectId }: { view?: string; projectId?: string }) {
  const router = useRouter(); const pathname = usePathname(); const [user, setUser] = useState<AuthUser | null>(null); const [loading, setLoading] = useState(true);
  useEffect(() => { authMe().then((response) => { if (response.data.roles?.includes("customer")) setUser(response.data); else router.replace("/login"); }).catch(() => router.replace("/login")).finally(() => setLoading(false)); }, [router]);
  if (loading) return <div className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-500">Loading client workspace…</div>;
  if (!user) return null;
  return <div className="min-h-screen bg-[#f5f7fa] text-slate-950"><header className="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur"><div className="flex h-[60px] items-center justify-between gap-4 px-4 sm:px-6"><Link href="/dashboard" className="flex items-center gap-2 text-base font-extrabold tracking-tight"><span className="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white">N</span><span>northstar<span className="text-emerald-600">.</span></span></Link><div className="flex items-center gap-3"><span className="hidden text-xs font-bold text-slate-500 sm:inline">Client workspace</span><Link href="/" className="hidden text-xs font-bold text-slate-500 hover:text-emerald-700 sm:inline">View public site</Link><span className="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-50 text-xs font-extrabold text-emerald-700">{user.name.slice(0, 1).toUpperCase()}</span><button aria-label="Sign out" className="rounded-md px-2 py-1.5 text-xs font-bold text-slate-500 hover:bg-slate-50 hover:text-rose-600" onClick={async () => { await authLogout().catch(() => undefined); router.replace("/login"); }}>Sign out</button></div></div></header><div className="flex px-4 py-5 sm:px-6 lg:px-8"><aside className="hidden w-60 shrink-0 lg:block"><div className="sticky top-20 max-h-[calc(100vh-84px)] overflow-y-auto pr-4"><div className="mb-4 px-2"><p className="text-[10px] font-extrabold uppercase tracking-[0.18em] text-emerald-700">Workspace</p><p className="mt-1 text-xs text-slate-500">Authorized client records</p></div><nav className="grid gap-1">{nav.map((item) => <Link key={item.href} href={item.href} className={`rounded-lg px-3 py-2 text-sm font-bold transition ${pathname === item.href ? "bg-emerald-50 text-emerald-700" : "text-slate-600 hover:bg-white hover:text-slate-950"}`}>{item.label}</Link>)}</nav></div></aside><main className="min-w-0 flex-1 lg:pl-4"><div className="mb-4 flex gap-2 overflow-x-auto pb-1 lg:hidden">{nav.slice(0, 8).map((item) => <Link key={item.href} href={item.href} className={`whitespace-nowrap rounded-full border px-3 py-1.5 text-xs font-bold ${pathname === item.href ? "border-emerald-200 bg-emerald-50 text-emerald-700" : "border-slate-200 bg-white text-slate-600"}`}>{item.label}</Link>)}</div><PortalView key={pathname} view={view} projectId={projectId} /></main></div></div>;
}

function PortalView({ view, projectId }: { view: string; projectId?: string }) {
  if (view === "support") return <SupportPage />;
  if (view === "invoices" || view === "payments" || view === "reports") return <PortalRecords key={view} view={view} />;
  if (view === "settings") return <PortalSettings />;
  return <StandardPortalView view={view} projectId={projectId} />;
}

function StandardPortalView({ view, projectId }: { view: string; projectId?: string }) {
  const [data, setData] = useState<unknown>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const path = view === "dashboard" ? "/client/dashboard" : view === "project-detail" ? `/client/projects/${projectId}` : `/client/${view}`;
  useEffect(() => {
    const controller = new AbortController();
    clientGet<Envelope<unknown>>(path, controller.signal).then(response => { if (!controller.signal.aborted) setData(response.data); })
      .catch(reason => { if (!controller.signal.aborted) setError(reason instanceof Error ? reason.message : "Unable to load this workspace."); })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [path]);
  if (loading) return <div className="rounded-xl border border-slate-200 bg-white p-8 text-sm text-slate-500">Loading workspace…</div>;
  if (error) return <div className="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-700">{error}</div>;
  if (view === "dashboard") return <DashboardView data={data as Dashboard} />;
  if (view === "services") return <ServicesView data={data} />;
  if (view === "projects") return <ProjectsView data={data} />;
  if (view === "project-detail") return <ProjectDetailView data={data} />;
  return <CollectionView title={view.replaceAll("-", " ")} data={data} />;
}

function SupportPage() {
  const [payload, setPayload] = useState<SupportResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const request = useRef<AbortController | null>(null);
  const refresh = useCallback(async (force = true) => {
    if (!force && request.current) return;
    request.current?.abort();
    const controller = new AbortController();
    request.current = controller;
    try {
      const response = parseSupportResponse(await clientGet<unknown>("/client/support-tickets", controller.signal));
      if (!controller.signal.aborted) { setPayload(response); setError(null); }
    } catch (reason) {
      if (!controller.signal.aborted) { setPayload(null); setError(reason instanceof Error ? reason.message : "Unable to refresh support membership."); }
    } finally {
      if (!controller.signal.aborted) setLoading(false);
      if (request.current === controller) request.current = null;
    }
  }, []);
  useEffect(() => {
    void refresh();
    const timer = window.setInterval(() => { void refresh(false); }, 5000);
    return () => { window.clearInterval(timer); request.current?.abort(); request.current = null; };
  }, [refresh]);
  if (loading) return <p role="status" className="p-5 text-sm">Loading support membership…</p>;
  return <SupportView payload={payload} error={error} refresh={refresh} />;
}

const recordColumns = {
  invoices: ["number", "issue_date", "due_date", "currency", "total", "paid_amount", "credit_amount", "status"],
  payments: ["number", "paid_at", "currency", "amount", "status", "confirmed_at"],
  reports: ["title", "period_start", "period_end", "published_at", "status"],
} as const;

function PortalRecords({ view }: { view: keyof typeof recordColumns }) {
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(20);
  const [revision, setRevision] = useState(0);
  const [result, setResult] = useState<ReturnType<typeof parsePaginator> | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [search, setSearch] = useState("");
  useEffect(() => {
    const controller = new AbortController();
    clientGet<Envelope<unknown>>(`/client/${view}?page=${page}&per_page=${perPage}`, controller.signal)
      .then(response => { if (!controller.signal.aborted) setResult(parsePaginator(response.data)); })
      .catch(reason => { if (!controller.signal.aborted) setError(reason instanceof Error ? reason.message : "Unable to load records."); });
    return () => controller.abort();
  }, [view, page, perPage, revision]);
  function change(next: number, size = perPage) { setResult(null); setError(null); setPage(next); setPerPage(size); setRevision(v => v + 1); }
  const columns = [...recordColumns[view]];
  const rows = (result?.data ?? []).filter(row => columns.some(key => String(row[key] ?? "").toLowerCase().includes(search.toLowerCase())));
  return <section><div className="flex flex-wrap items-center justify-between gap-3"><div><h1 className="text-2xl font-extrabold capitalize">{view}</h1><p className="text-sm text-slate-500">Records available to your authorized client workspace.</p></div><button type="button" onClick={() => change(page)} className="rounded-md border px-3 py-2 text-sm">Refresh</button></div><div className="mt-5 flex flex-wrap gap-3"><input aria-label="Search current page" placeholder="Search current page" value={search} onChange={event => setSearch(event.target.value)} className="rounded-md border px-3 py-2 text-sm"/><select aria-label="Rows per page" value={perPage} onChange={event => change(1, Number(event.target.value))} className="rounded-md border px-3 py-2 text-sm">{[10,20,50,100].map(size => <option key={size}>{size}</option>)}</select></div>{error ? <p role="alert" className="mt-4 text-red-700">{error}</p> : !result ? <p role="status" className="mt-4">Loading records…</p> : <><div className="mt-4"><Panel title={`${result.total} visible records`} rows={rows} columns={columns} /></div>{!rows.length && <p className="mt-3 text-sm text-slate-500">{result.total === 0 ? "No client-visible records yet." : "No records on this page match your search."}</p>}<div className="mt-4 flex items-center gap-3 text-sm"><button type="button" disabled={page <= 1} onClick={() => change(page - 1)} className="rounded border px-3 py-2 disabled:opacity-40">Previous</button><span>Page {result.current_page} of {result.last_page}</span><button type="button" disabled={page >= result.last_page} onClick={() => change(page + 1)} className="rounded border px-3 py-2 disabled:opacity-40">Next</button></div></>}</section>;
}

type ClientSettings = { theme?: string | null; language?: string | null; timezone?: string | null };
function PortalSettings() {
  const [settings, setSettings] = useState<ClientSettings | null>(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState("");
  const [revision, setRevision] = useState(0);
  useEffect(() => {
    const controller = new AbortController();
    clientGet<Envelope<ClientSettings>>("/client/settings", controller.signal)
      .then(response => { if (!controller.signal.aborted) setSettings(response.data); })
      .catch(reason => { if (!controller.signal.aborted) setError(reason instanceof Error ? reason.message : "Unable to load settings."); })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [revision]);
  async function save(event: React.FormEvent) {
    event.preventDefault(); if (!settings || saving) return;
    setSaving(true); setError(null); setMessage("");
    try {
      const response = await clientMutate<Envelope<ClientSettings>>("/client/settings", "PUT", { theme: settings.theme ?? "system", language: settings.language ?? "en", timezone: settings.timezone ?? "Asia/Yangon" });
      setSettings(response.data); setMessage("Preferences saved.");
    } catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to save settings."); }
    finally { setSaving(false); }
  }
  return <section><h1 className="text-2xl font-extrabold">Settings</h1><p className="mt-2 text-sm text-slate-500">Manage saved account preferences.</p>{error && <p role="alert" className="mt-3 text-red-700">{error}</p>}{loading ? <p role="status">Loading settings…</p> : !settings ? <button type="button" onClick={() => { setError(null); setLoading(true); setRevision(v => v + 1); }} className="mt-4 rounded border px-3 py-2">Retry</button> : <form onSubmit={save} className="mt-5 grid max-w-lg gap-4 rounded-xl border border-slate-200 bg-white p-5"><fieldset disabled={saving} className="grid gap-4"><label className="grid gap-2 text-sm font-bold">Theme preference<select value={settings.theme ?? "system"} onChange={event => setSettings({...settings,theme:event.target.value})} className="rounded-md border px-3 py-2"><option value="system">System</option><option value="light">Light</option><option value="dark">Dark</option></select></label><label className="grid gap-2 text-sm font-bold">Language preference<input required maxLength={10} value={settings.language ?? "en"} onChange={event => setSettings({...settings,language:event.target.value})} className="rounded-md border px-3 py-2"/></label><label className="grid gap-2 text-sm font-bold">Timezone (IANA name)<input required value={settings.timezone ?? "Asia/Yangon"} onChange={event => setSettings({...settings,timezone:event.target.value})} className="rounded-md border px-3 py-2"/></label><button type="submit" disabled={saving} className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-50">{saving ? "Saving…" : "Save preferences"}</button></fieldset>{message && <p role="status" className="text-sm text-emerald-700">{message}</p>}</form>}</section>;
}

function DashboardView({ data }: { data: Dashboard }) {
  const cards: [string, string | number, string][] = [["Active services", data.counts.active_services ?? 0, "/portal/services"], ["Active projects", data.counts.active_projects ?? 0, "/portal/projects"], ["Campaigns", data.counts.campaigns ?? 0, "/portal/campaigns"], ["Pending approvals", data.counts.pending_approvals ?? 0, "/portal/approvals"], ["Outstanding invoices", data.counts.outstanding_invoices ?? 0, "/portal/invoices"], ["Shared documents", data.counts.shared_documents ?? 0, "/portal/documents"], ["Open tickets", data.counts.open_tickets ?? 0, "/portal/support"], ["Confirmed payments", data.counts.confirmed_payments ?? 0, "/portal/payments"]];
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Your work, in one place.</h1><p className="mt-2 text-sm text-slate-500">Only records connected to your verified client access are shown. Financial totals remain separated by currency.</p>{!data.membership.has_membership && <div className="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Your account is ready. An agency administrator must verify a client membership before projects and billing records appear.</div>}<div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">{cards.map(([label, value, href]) => <Link href={href} key={label} className="rounded-xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-sm"><p className="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">{label}</p><p className="mt-3 text-3xl font-extrabold text-slate-950">{value}</p><p className="mt-2 text-xs font-semibold text-emerald-700">View details →</p></Link>)}</div><div className="mt-6 flex flex-wrap gap-2"><Link className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white" href="/portal/support">Contact support</Link><Link className="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700" href="/portal/payment-proofs">Submit payment proof</Link><Link className="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700" href="/portal/reports">View reports</Link></div><div className="mt-6 grid gap-5 xl:grid-cols-2"><section className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Billing summary</h2><p className="mt-1 text-xs text-slate-500">Client-scoped financial records, separated by currency.</p><div className="mt-4 grid gap-2">{Object.entries(data.financial.outstanding_by_currency).map(([currency, total]) => <div className="flex justify-between text-sm" key={`outstanding-${currency}`}><span>Outstanding · {currency}</span><strong>{total.toLocaleString()}</strong></div>)}{Object.entries(data.financial.confirmed_by_currency).map(([currency, total]) => <div className="flex justify-between text-sm" key={`confirmed-${currency}`}><span>Confirmed payments · {currency}</span><strong>{total.toLocaleString()}</strong></div>)}{!Object.keys(data.financial.outstanding_by_currency).length && !Object.keys(data.financial.confirmed_by_currency).length && <p className="text-sm text-slate-500">No financial records are available.</p>}</div></section><section className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Campaign performance</h2><p className="mt-1 text-xs text-slate-500">Aggregated metrics from synchronized client campaigns.</p><div className="mt-4 grid gap-2">{data.analytics.length ? data.analytics.slice(0, 8).map((item) => <div className="flex justify-between text-sm" key={`${item.metric}-${item.currency}`}><span className="capitalize">{item.metric.replaceAll("_", " ")} · {item.currency}</span><strong>{Number(item.value).toLocaleString()}</strong></div>) : <p className="text-sm text-slate-500">No synchronized campaign metrics are available.</p>}</div></section></div><div className="mt-6 grid gap-5 xl:grid-cols-2"><Panel title="Recent projects" rows={data.projects} columns={["name", "status", "expected_end_date"]} /><Panel title="Recent invoices" rows={data.invoices} columns={["number", "currency", "total", "status"]} /></div></>;
}

function ProjectsView({ data }: { data: unknown }) {
  const payload = data as { data?: unknown[]; total?: number; current_page?: number; last_page?: number; per_page?: number };
  const rows = useMemo(() => { const value = data as { data?: unknown[] }; return (Array.isArray(value?.data) ? value.data : Array.isArray(data) ? data : []) as Row[]; }, [data]);
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const filtered = useMemo(() => rows.filter((row) => (status === "all" || String(row.status ?? "") === status) && JSON.stringify(row).toLowerCase().includes(search.toLowerCase())), [rows, search, status]);
  const statusOptions = Array.from(new Set(rows.map((row) => String(row.status ?? "")).filter(Boolean)));
  return <><div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-2xl font-extrabold tracking-tight text-slate-950">My projects</h1><p className="mt-1 text-sm text-slate-500">Published projects and approved milestones shared with your organization.</p></div><span className="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">{payload?.total ?? rows.length} visible</span></div><div className="mt-5 grid gap-3 sm:grid-cols-3"><Metric label="Visible projects" value={payload?.total ?? rows.length} /><Metric label="Active on this page" value={rows.filter((row) => ["active", "in_review"].includes(String(row.status))).length} /><Metric label="With milestones" value={rows.filter((row) => Number(row.milestones_count ?? (Array.isArray(row.milestones) ? row.milestones.length : 0)) > 0).length} /></div>{rows.length === 0 ? <div className="mt-5 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"><p className="text-sm font-bold text-slate-700">No published projects yet.</p><p className="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Projects appear here after your agency shares them with this client workspace.</p><Link href="/portal/support" className="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Contact support</Link></div> : <><div className="mt-5 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row"><input className="h-10 flex-1 rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-emerald-500" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search projects" /><select className="h-10 rounded-lg border border-slate-200 px-3 text-sm" value={status} onChange={(event) => setStatus(event.target.value)}><option value="all">All statuses</option>{statusOptions.map((item) => <option key={item} value={item}>{item.replaceAll("_", " ")}</option>)}</select></div>{filtered.length === 0 ? <div className="mt-4 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">No projects match these filters.</div> : <div className="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white"><table className="min-w-[760px] w-full text-left text-sm"><thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-4 py-3">Project</th><th className="px-4 py-3">Status</th><th className="px-4 py-3">Start</th><th className="px-4 py-3">Expected completion</th><th className="px-4 py-3">Milestones</th><th className="px-4 py-3" /></tr></thead><tbody className="divide-y divide-slate-100">{filtered.map((row) => <tr key={String(row.id)}><td className="px-4 py-4"><p className="font-bold text-slate-900">{String(row.name ?? "Untitled project")}</p><p className="mt-1 max-w-sm text-xs text-slate-500">{String(row.customer_summary ?? row.description ?? "Shared project workspace")}</p></td><td className="px-4 py-4"><span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold capitalize text-emerald-700">{String(row.status ?? "published").replaceAll("_", " ")}</span></td><td className="px-4 py-4 text-xs text-slate-600">{String(row.start_date ?? "—").slice(0, 10)}</td><td className="px-4 py-4 text-xs text-slate-600">{String(row.expected_end_date ?? "—").slice(0, 10)}</td><td className="px-4 py-4 text-xs text-slate-600">{String(row.milestones_count ?? (Array.isArray(row.milestones) ? row.milestones.length : 0))}</td><td className="px-4 py-4"><Link className="text-xs font-bold text-emerald-700 hover:text-emerald-800" href={`/portal/projects/${row.id}`}>View details</Link></td></tr>)}</tbody></table></div>}</>}</>;
}

function ProjectDetailView({ data }: { data: unknown }) { const row = data as Row; const milestones = Array.isArray(row.milestones) ? row.milestones as Row[] : []; return <><Link href="/portal/projects" className="text-xs font-bold text-emerald-700">← Back to projects</Link><p className="mt-5 text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Project workspace</p><h1 className="mt-2 text-2xl font-extrabold tracking-tight">{String(row.name ?? "Project")}</h1><p className="mt-2 max-w-3xl text-sm text-slate-500">{String(row.customer_summary ?? row.description ?? "Shared project details")}</p><section className="mt-6 rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Milestones</h2><div className="mt-4 divide-y divide-slate-100">{milestones.map((milestone) => <div className="flex items-center justify-between gap-4 py-3" key={String(milestone.id)}><div><p className="font-bold text-slate-800">{String(milestone.name)}</p><p className="text-xs text-slate-500">Target {String(milestone.target_date ?? "—").slice(0, 10)}</p></div><span className="text-xs font-bold capitalize text-emerald-700">{String(milestone.status ?? "planned").replaceAll("_", " ")}</span></div>)}{!milestones.length && <p className="text-sm text-slate-500">No published milestones yet.</p>}</div></section></>; }

function CollectionView({ title, data }: { title: string; data: unknown }) {
  const rows = Array.isArray(data) ? data : (Array.isArray((data as { data?: unknown })?.data) ? (data as { data: unknown[] }).data : []); const normalized = rows as Row[];
  const [search, setSearch] = useState("");
  const filtered = useMemo(() => normalized.filter((row) => JSON.stringify(row).toLowerCase().includes(search.toLowerCase())), [normalized, search]);
  const readableTitle = title.replaceAll("-", " ");
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold capitalize tracking-tight">{readableTitle}</h1><p className="mt-2 text-sm text-slate-500">Customer-visible records from your authorized workspace. Internal records remain hidden.</p>{normalized.length === 0 ? <div className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"><p className="text-sm font-bold capitalize text-slate-700">No client-visible {readableTitle} yet.</p><p className="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Draft and internal agency records stay hidden until they are intentionally shared with your workspace.</p><Link href="/portal/support" className="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Contact support</Link></div> : <><div className="mt-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"><span className="text-sm font-bold text-slate-700">{filtered.length} of {normalized.length} records</span><input className="h-10 rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={`Search ${readableTitle}`} /></div><div className="mt-4"><Panel title={`${filtered.length} records`} rows={filtered} columns={Object.keys(normalized[0]).filter((key) => !["created_at", "updated_at", "snapshot"].includes(key)).slice(0, 6)} /></div></>}</>;
}

function ServicesView({ data }: { data: unknown }) {
  const rows = Array.isArray(data) ? data : (Array.isArray((data as { data?: unknown })?.data) ? (data as { data: unknown[] }).data : []);
  const normalized = rows as Row[];
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("all");
  const filtered = useMemo(() => normalized.filter((row) => {
    const matchesStatus = status === "all" || String(row.status ?? "").toLowerCase() === status;
    return matchesStatus && JSON.stringify(row).toLowerCase().includes(search.toLowerCase());
  }), [normalized, search, status]);
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">My services</h1><p className="mt-2 text-sm text-slate-500">Services intentionally shared with your authorized workspace.</p><div className="mt-6 grid gap-3 sm:grid-cols-3"><Metric label="Visible services" value={normalized.length} /><Metric label="Active" value={normalized.filter((row) => row.status === "active").length} /><Metric label="Paused" value={normalized.filter((row) => row.status === "paused").length} /></div>{normalized.length === 0 ? <div className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center"><p className="text-sm font-bold text-slate-700">No services have been shared yet.</p><p className="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">Your agency administrator must assign and explicitly share a service before it appears here.</p><Link href="/portal/support" className="mt-4 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Contact support</Link></div> : <><div className="mt-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row"><input className="h-10 flex-1 rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search services" /><select className="h-10 rounded-lg border border-slate-200 px-3 text-sm" value={status} onChange={(event) => setStatus(event.target.value)}><option value="all">All statuses</option><option value="active">Active</option><option value="trialing">Trialing</option><option value="paused">Paused</option><option value="completed">Completed</option></select></div><div className="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">{filtered.map((row) => <ServiceCard key={String(row.id)} row={row} />)}</div>{filtered.length === 0 && <div className="mt-4 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">No services match your filters.</div>}</>}</>;
}

function ServiceCard({ row }: { row: Row }) {
  const item = Array.isArray(row.items) ? (row.items as Row[])[0] : undefined;
  const service = item?.service as Row | undefined;
  const title = String(service?.title ?? item?.description ?? "Assigned service");
  const amount = row.amount !== undefined && row.amount !== null ? `${row.currency ?? ""} ${row.amount}` : "Price on request";
  return <article className="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_6px_20px_rgba(15,23,42,0.03)]"><div className="flex items-start justify-between gap-3"><div><p className="text-xs font-bold uppercase tracking-[0.12em] text-emerald-600">Service</p><h2 className="mt-2 text-lg font-extrabold text-slate-950">{title}</h2></div><span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold capitalize text-emerald-700">{String(row.status ?? "visible")}</span></div><div className="mt-5 grid gap-2 text-sm text-slate-600"><div className="flex justify-between gap-3"><span>Billing</span><strong className="capitalize text-slate-800">{String(row.billing_frequency ?? "—").replaceAll("_", " ")}</strong></div><div className="flex justify-between gap-3"><span>Amount</span><strong className="text-slate-800">{amount}</strong></div><div className="flex justify-between gap-3"><span>Starts</span><strong className="text-slate-800">{String(row.starts_at ?? "—").slice(0, 10)}</strong></div></div></article>;
}

function Metric({ label, value }: { label: string; value: number }) { return <div className="rounded-xl border border-slate-200 bg-white p-4"><p className="text-xs font-bold uppercase tracking-[0.1em] text-slate-500">{label}</p><p className="mt-2 text-2xl font-extrabold text-slate-950">{value}</p></div>; }

function SupportView({ payload, error, refresh }: { payload: SupportResponse | null; error: string | null; refresh: () => Promise<void> }) {
  const hasMembership = payload?.membership.has_membership === true;
  const organizations = payload?.organizations ?? [];
  const ticketRows = payload?.data.data ?? [];
  const [subject, setSubject] = useState("");
  const [description, setDescription] = useState("");
  const [priority, setPriority] = useState("normal");
  const [category, setCategory] = useState("general");
  const [selectedClient, setClientId] = useState("");
  const clientId = selectSupportOrganization(organizations, selectedClient);
  const [status, setStatus] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const canSubmit = hasMembership && Boolean(clientId) && !error && !saving && !refreshing;
  async function submit(event: React.FormEvent) {
    event.preventDefault();
    if (!canSubmit) return;
    setSaving(true); setStatus(null);
    try {
      await clientMutate("/client/support-tickets", "POST", { subject, description, category, priority, client_id: Number(clientId) });
      setSubject(""); setDescription("");
      setStatus("Ticket submitted. Our team will respond through your workspace.");
      await refresh();
    } catch (reason) { setStatus(reason instanceof Error ? reason.message : "Unable to submit ticket."); }
    finally { setSaving(false); }
  }
  async function manualRefresh() { setRefreshing(true); try { await refresh(); } finally { setRefreshing(false); } }
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Support</h1><p className="mt-2 text-sm text-slate-500">Ask a question or follow an existing customer-visible ticket.</p><div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]"><form className="rounded-xl border border-slate-200 bg-white p-5" onSubmit={submit}><div className="flex flex-wrap items-center justify-between gap-2"><h2 className="font-extrabold">Contact support</h2><button type="button" disabled={refreshing || saving} onClick={() => void manualRefresh()} className="rounded border px-3 py-2 text-xs">Refresh membership status</button></div>{error && <p role="alert" className="mt-3 text-sm text-red-700">{error}</p>}{payload && !hasMembership && <div className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm leading-6 text-amber-800">An agency administrator must activate your client membership before you can create a support ticket. Existing visible tickets can still be reviewed here.</div>}<fieldset disabled={!hasMembership || saving || refreshing || Boolean(error)} className="mt-4 grid gap-4 disabled:cursor-not-allowed disabled:opacity-60">{organizations.length > 1 && <label className="grid gap-2 text-sm font-bold text-slate-700">Client organization<select className="h-11 rounded-lg border border-slate-200 px-3 text-sm" value={clientId} onChange={(event) => setClientId(event.target.value)} required><option value="">Select organization</option>{organizations.map((organization) => <option value={organization.id} key={organization.id}>{organization.full_name} · {organization.identifier}</option>)}</select></label>}<label className="grid gap-2 text-sm font-bold text-slate-700">Subject<input className="h-11 rounded-lg border border-slate-200 px-3 text-sm" value={subject} onChange={(event) => setSubject(event.target.value)} maxLength={180} required /></label><label className="grid gap-2 text-sm font-bold text-slate-700">Category<select className="h-11 rounded-lg border border-slate-200 px-3 text-sm" value={category} onChange={(event) => setCategory(event.target.value)}><option value="general">General</option><option value="technical">Technical</option><option value="project">Project</option><option value="marketing">Marketing</option><option value="billing">Billing</option><option value="payment">Payment</option><option value="subscription">Subscription</option><option value="account">Account</option></select></label><label className="grid gap-2 text-sm font-bold text-slate-700">Priority<select className="h-11 rounded-lg border border-slate-200 px-3 text-sm" value={priority} onChange={(event) => setPriority(event.target.value)}><option value="low">Low</option><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></label><label className="grid gap-2 text-sm font-bold text-slate-700">Description<textarea className="min-h-32 rounded-lg border border-slate-200 p-3 text-sm" value={description} onChange={(event) => setDescription(event.target.value)} maxLength={10000} required /></label><button className="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50" disabled={!canSubmit}>{saving ? "Submitting…" : "Submit ticket"}</button></fieldset>{status && <p className="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">{status}</p>}</form><Panel title={payload ? `${payload.data.total} visible tickets` : "Tickets unavailable"} rows={ticketRows} columns={["number", "subject", "category", "status", "priority"]} /></div></>;
}

function Panel({ title, rows, columns }: { title: string; rows: Row[]; columns: string[] }) { return <section className="overflow-hidden rounded-xl border border-slate-200 bg-white"><div className="border-b border-slate-200 px-5 py-4"><h2 className="font-extrabold capitalize">{title}</h2></div><div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead><tr className="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-400">{columns.map((column) => <th key={column} className="px-5 py-3 font-bold">{column.replaceAll("_", " ")}</th>)}</tr></thead><tbody>{rows.map((row, index) => <tr key={String(row.id ?? row.number ?? index)} className="border-b border-slate-100 last:border-0">{columns.map((column) => <td key={column} className="max-w-xs px-5 py-3 text-slate-700"><UiValue value={row[column]} /></td>)}</tr>)}</tbody></table></div></section>; }
