"use client";

import { AdminPageLayout, StatCard } from "@/components/admin-ui";

type Metric = string | null | Record<string, string>;
type ControlCenterData = {
  scope?: { from?: string; to?: string; currency?: string | null; timezone?: string; data_freshness?: string };
  kpis?: Record<string, Metric>;
  by_currency?: Record<string, Record<string, string>>;
  attention?: Record<string, number | null | Record<string, number>>;
  integrity?: Record<string, number | string>;
  system_health?: Record<string, unknown>;
  module_status?: { module: string; status: string; evidence: string; boundary: string }[];
  source_registry?: { fact: string; authoritative_source: string; used_by: string[]; status: string }[];
  definitions?: Record<string, string>;
  readiness?: { decision: string; blockers: string[]; boundary: string };
};

function metricValue(value: Metric | undefined): string {
  if (value === null || value === undefined) return "Unavailable";
  if (typeof value === "object") return Object.entries(value).map(([currency, amount]) => `${currency} ${amount}`).join(" · ") || "Unavailable";
  return value;
}

function label(value: string): string {
  return value.replaceAll("_", " ").replace(/\b\w/g, (character) => character.toUpperCase());
}

function statusClass(status: string): string {
  if (["available", "healthy", "implemented", "verified"].includes(status)) return "bg-emerald-50 text-emerald-700";
  if (["partial", "not_verified", "unavailable"].includes(status)) return "bg-amber-50 text-amber-800";
  return "bg-slate-100 text-slate-600";
}

export function FinanceControlCenter({ data }: { data: ControlCenterData }) {
  const kpis = data.kpis ?? {};
  const attention = data.attention ?? {};
  const integrity = data.integrity ?? {};
  const health = data.system_health ?? {};

  return <AdminPageLayout>
    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
      <div><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-emerald-700">Finance workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Unified control center</h1><p className="mt-2 max-w-2xl text-sm text-slate-500">Read-only view of authorized financial sources, posting exceptions, system evidence, and release blockers.</p></div>
      <div className="rounded-xl border border-slate-200 bg-white px-4 py-3 text-right text-xs text-slate-500"><p className="font-extrabold text-slate-800">Reporting scope</p><p className="mt-1">{data.scope?.from ?? "—"} → {data.scope?.to ?? "—"} · {data.scope?.currency ?? "All currencies"}</p><p className="mt-1">Freshness: {data.scope?.data_freshness ? new Date(data.scope.data_freshness).toLocaleString() : "—"}</p></div>
    </div>

    <section className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard label="Invoiced revenue" value={metricValue(kpis.invoiced_revenue)} />
      <StatCard label="Verified collections" value={metricValue(kpis.verified_collections)} tone="success" />
      <StatCard label="Outstanding receivables" value={metricValue(kpis.outstanding_receivables)} tone="warning" />
      <StatCard label="Recognized expenses" value={metricValue(kpis.recognized_expenses)} tone="warning" />
    </section>
    <section className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard label="Operating profit" value={metricValue(kpis.operating_profit)} />
      <StatCard label="Operating cash flow" value={metricValue(kpis.operating_cash_flow)} />
      <StatCard label="Bank / cash balance" value={metricValue(kpis.bank_cash_balances)} />
      <StatCard label="Recognized revenue" value={metricValue(kpis.recognized_revenue)} />
    </section>

    <div className="mt-6 grid gap-5 xl:grid-cols-[1.2fr_.8fr]">
      <section className="rounded-xl border border-slate-200 bg-white p-5"><div className="flex items-center justify-between"><div><h2 className="font-extrabold">Attention queue</h2><p className="mt-1 text-xs text-slate-500">Operational signals only; no record is changed from this page.</p></div><span className="rounded-full bg-amber-50 px-3 py-1 text-xs font-extrabold text-amber-800">{String(attention.pending_approval_total ?? 0)} approvals</span></div><div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">{["unposted_financial_events", "accounting_posting_exceptions", "reconciliation_discrepancies", "failed_financial_jobs", "unbalanced_posted_journals"].map((key) => <div key={key} className="rounded-lg bg-slate-50 p-3"><p className="text-xs font-bold capitalize text-slate-500">{label(key)}</p><p className="mt-1 text-xl font-extrabold text-slate-950">{attention[key] === null || attention[key] === undefined ? "Unavailable" : String(attention[key])}</p></div>)}</div></section>
      <section className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Accounting integrity</h2><div className="mt-4 grid gap-3">{["posted_journals_checked", "unbalanced_posted_journals", "source_events_pending", "source_events_failed", "unmapped_accounts"].map((key) => <div className="flex items-center justify-between border-b border-slate-100 pb-2 text-sm last:border-0" key={key}><span className="text-slate-500">{label(key)}</span><strong>{String(integrity[key] ?? 0)}</strong></div>)}</div><p className="mt-4 text-xs leading-5 text-slate-500">{String(integrity.statement_verification ?? "Statement verification evidence unavailable.")}</p></section>
    </div>

    <div className="mt-6 grid gap-5 lg:grid-cols-2">
      <section className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Source-of-truth registry</h2><div className="mt-4 overflow-x-auto"><table className="w-full min-w-[640px] text-left text-sm"><thead><tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400"><th className="px-2 py-3">Fact</th><th className="px-2 py-3">Authoritative source</th><th className="px-2 py-3">Status</th></tr></thead><tbody>{(data.source_registry ?? []).map((item) => <tr className="border-b border-slate-100 last:border-0" key={item.fact}><td className="px-2 py-3 font-semibold text-slate-800">{item.fact}</td><td className="px-2 py-3 text-xs text-slate-500">{item.authoritative_source}</td><td className="px-2 py-3"><span className={`rounded-full px-2 py-1 text-[11px] font-bold ${statusClass(item.status)}`}>{label(item.status)}</span></td></tr>)}</tbody></table></div></section>
      <section className="rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Module status</h2><div className="mt-4 grid gap-3">{(data.module_status ?? []).map((item) => <div className="rounded-lg border border-slate-100 p-3" key={item.module}><div className="flex items-center justify-between gap-3"><p className="font-bold text-slate-800">{item.module}</p><span className={`rounded-full px-2 py-1 text-[11px] font-bold ${statusClass(item.status)}`}>{label(item.status)}</span></div><p className="mt-2 text-xs text-slate-500">{item.boundary}</p></div>)}</div></section>
    </div>

    <section className="mt-6 rounded-xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">System health evidence</h2><div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{Object.entries(health).filter(([key]) => !key.endsWith("boundary")).map(([key, value]) => <div className="rounded-lg bg-slate-50 p-3" key={key}><p className="text-xs font-bold capitalize text-slate-500">{label(key)}</p><p className="mt-1 text-sm font-extrabold text-slate-900">{typeof value === "object" && value !== null ? String((value as { status?: string }).status ?? "Unavailable") : String(value ?? "Unavailable")}</p>{typeof value === "object" && value !== null && (value as { evidence?: string }).evidence && <p className="mt-1 text-xs leading-5 text-slate-500">{(value as { evidence: string }).evidence}</p>}</div>)}</div><p className="mt-4 text-xs text-slate-500">{String(health.operational_health_boundary ?? "Operational health is separate from financial integrity.")}</p></section>

    <section className="mt-6 rounded-xl border border-red-200 bg-red-50 p-5"><div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-start"><div><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-red-700">Release gate</p><h2 className="mt-1 text-xl font-extrabold text-red-950">{data.readiness?.decision ?? "NO-GO"}</h2></div><span className="rounded-full bg-red-100 px-3 py-1 text-xs font-extrabold text-red-800">Financial activation remains blocked</span></div><ul className="mt-4 grid gap-2 text-sm leading-6 text-red-900">{(data.readiness?.blockers ?? ["Readiness evidence is incomplete."]).map((blocker) => <li key={blocker}>• {blocker}</li>)}</ul><p className="mt-4 text-xs text-red-800">{data.readiness?.boundary}</p></section>
  </AdminPageLayout>;
}
