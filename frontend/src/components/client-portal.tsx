"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { authLogout, authMe, type AuthUser } from "@/lib/auth-api";
import { clientGet } from "@/lib/client-api";

type Envelope<T> = { data: T };
type Dashboard = { membership: { has_membership: boolean; client_count: number; email_verified: boolean }; counts: Record<string, number>; projects: Array<{ id: number; name: string; status: string; expected_end_date?: string }>; invoices: Array<{ number: string; currency: string; total: string; paid_amount: string; status: string; due_date?: string }>; subscriptions: Array<{ number: string; currency: string; amount: string; billing_frequency: string; next_billing_at?: string }> };
type Row = Record<string, unknown>;

const nav = [{ href: "/dashboard", label: "Dashboard" }, { href: "/portal/services", label: "My services" }, { href: "/portal/orders", label: "My orders" }, { href: "/portal/projects", label: "My projects" }, { href: "/portal/campaigns", label: "Campaigns" }, { href: "/portal/analytics", label: "Analytics" }, { href: "/portal/reports", label: "Reports" }, { href: "/portal/documents", label: "Documents" }, { href: "/portal/quotations", label: "Quotations" }, { href: "/portal/contracts", label: "Contracts" }, { href: "/portal/invoices", label: "Invoices" }, { href: "/portal/payments", label: "Payments" }, { href: "/portal/payment-proofs", label: "Payment proofs" }, { href: "/portal/receipts", label: "Receipts" }, { href: "/portal/subscriptions", label: "Subscriptions" }, { href: "/portal/refunds", label: "Refunds" }, { href: "/portal/approvals", label: "Approvals" }, { href: "/portal/support", label: "Support" }, { href: "/account/profile", label: "Profile" }, { href: "/account/security", label: "Security" }];

export function ClientPortalPage({ view = "dashboard" }: { view?: string }) {
  const router = useRouter(); const pathname = usePathname(); const [user, setUser] = useState<AuthUser | null>(null); const [loading, setLoading] = useState(true);
  useEffect(() => { authMe().then((response) => { if (response.data.roles?.includes("customer")) setUser(response.data); else router.replace("/login"); }).catch(() => router.replace("/login")).finally(() => setLoading(false)); }, [router]);
  if (loading) return <div className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-500">Loading client workspace…</div>;
  if (!user) return null;
  return <div className="min-h-screen bg-slate-50 text-slate-950"><header className="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur"><div className="mx-auto flex h-16 max-w-[1500px] items-center justify-between gap-4 px-4 sm:px-6"><Link href="/dashboard" className="flex items-center gap-2 text-lg font-extrabold tracking-tight"><span className="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white">N</span>northstar<span className="text-emerald-600">.</span></Link><div className="flex items-center gap-3"><Link href="/" className="hidden text-xs font-bold text-slate-500 hover:text-emerald-700 sm:inline">View public site</Link><span className="text-sm font-bold text-slate-700">{user.name}</span><button className="text-xs font-bold text-slate-500 hover:text-emerald-700" onClick={async () => { await authLogout().catch(() => undefined); router.replace("/login"); }}>Sign out</button></div></div></header><div className="mx-auto flex max-w-[1500px] gap-6 px-4 py-5 sm:px-6"><aside className="hidden w-52 shrink-0 lg:block"><nav className="sticky top-24 grid gap-1">{nav.map((item) => <Link key={item.href} href={item.href} className={`rounded-lg px-3 py-2 text-sm font-semibold ${pathname === item.href ? "bg-emerald-50 text-emerald-700" : "text-slate-600 hover:bg-white hover:text-slate-950"}`}>{item.label}</Link>)}</nav></aside><main className="min-w-0 flex-1"><div className="mb-5 flex gap-2 overflow-x-auto lg:hidden">{nav.slice(0, 8).map((item) => <Link key={item.href} href={item.href} className="whitespace-nowrap rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600">{item.label}</Link>)}</div><PortalView key={pathname} view={view} /></main></div></div>;
}

function PortalView({ view }: { view: string }) {
  const [data, setData] = useState<unknown>(null); const [loading, setLoading] = useState(true); const [error, setError] = useState<string | null>(null);
  const path = view === "dashboard" ? "/client/dashboard" : `/client/${view === "support" ? "support-tickets" : view}`;
  useEffect(() => { clientGet<Envelope<unknown>>(path).then((response) => setData(response.data)).catch((reason) => setError(reason instanceof Error ? reason.message : "Unable to load this workspace.")).finally(() => setLoading(false)); }, [path]);
  if (loading) return <div className="rounded-xl border border-slate-200 bg-white p-8 text-sm text-slate-500">Loading workspace…</div>;
  if (error) return <div className="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-700">{error}</div>;
  if (view === "dashboard") return <DashboardView data={data as Dashboard} />;
  return <CollectionView title={view.replaceAll("-", " ")} data={data} />;
}

function DashboardView({ data }: { data: Dashboard }) {
  const cards = [["Active projects", data.counts.active_projects ?? 0], ["Campaigns", data.counts.campaigns ?? 0], ["Pending approvals", data.counts.pending_approvals ?? 0], ["Open tickets", data.counts.open_tickets ?? 0]];
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Your work, in one place.</h1><p className="mt-2 text-sm text-slate-500">Only records connected to your verified client access are shown.</p>{!data.membership.has_membership && <div className="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Your account is ready. An agency administrator must verify a client membership before projects and billing records appear.</div>}<div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{cards.map(([label, value]) => <div key={label} className="rounded-xl border border-slate-200 bg-white p-5"><p className="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">{label}</p><p className="mt-3 text-3xl font-extrabold text-slate-950">{value}</p></div>)}</div><div className="mt-6 grid gap-5 xl:grid-cols-2"><Panel title="Recent projects" rows={data.projects} columns={["name", "status", "expected_end_date"]} /><Panel title="Recent invoices" rows={data.invoices} columns={["number", "currency", "total", "status"]} /></div></>;
}

function CollectionView({ title, data }: { title: string; data: unknown }) {
  const rows = Array.isArray(data) ? data : ((data as { data?: unknown[] })?.data ?? []); const normalized = rows as Row[];
  return <><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Client workspace</p><h1 className="mt-2 text-3xl font-extrabold capitalize tracking-tight">{title}</h1><p className="mt-2 text-sm text-slate-500">Customer-visible records from your authorized workspace.</p>{normalized.length === 0 ? <div className="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">No {title} records are available yet.</div> : <Panel title={`${normalized.length} records`} rows={normalized} columns={Object.keys(normalized[0]).filter((key) => !["created_at", "updated_at", "snapshot"].includes(key)).slice(0, 6)} />}</>;
}

function Panel({ title, rows, columns }: { title: string; rows: Row[]; columns: string[] }) { return <section className="overflow-hidden rounded-xl border border-slate-200 bg-white"><div className="border-b border-slate-200 px-5 py-4"><h2 className="font-extrabold capitalize">{title}</h2></div><div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead><tr className="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-400">{columns.map((column) => <th key={column} className="px-5 py-3 font-bold">{column.replaceAll("_", " ")}</th>)}</tr></thead><tbody>{rows.slice(0, 10).map((row, index) => <tr key={String(row.id ?? row.number ?? index)} className="border-b border-slate-100 last:border-0">{columns.map((column) => <td key={column} className="max-w-xs px-5 py-3 text-slate-700">{typeof row[column] === "object" ? JSON.stringify(row[column]) : String(row[column] ?? "—")}</td>)}</tr>)}</tbody></table></div></section>; }
