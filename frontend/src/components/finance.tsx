"use client";

import { useEffect, useState } from "react";
import { adminGet } from "@/lib/admin-api";
import { AdminPageLayout, EmptyState, ErrorState, LoadingSkeleton, StatCard, StatusIndicator } from "@/components/admin-ui";

type FinanceData = { kpis: Record<string, string | number | null | Record<string, string>>; by_currency: Record<string, Record<string, string>>; currency_warning?: string | null };
type Envelope<T> = { data: T };
type Row = Record<string, unknown>;

export function FinancePage({ view = "dashboard" }: { view?: string }) {
  const [data, setData] = useState<unknown>(null); const [loading, setLoading] = useState(true); const [error, setError] = useState<string | null>(null);
  const path = view === "dashboard" ? "/admin/finance/dashboard" : `/admin/finance/${view}`;
  useEffect(() => { let active = true; adminGet<Envelope<unknown>>(path).then((response) => { if (active) setData(response.data); }).catch((reason) => { if (active) setError(reason instanceof Error ? reason.message : "Unable to load finance data."); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [path]);
  if (loading) return <LoadingSkeleton rows={5} />;
  if (error) return <ErrorState message={error} onRetry={() => window.location.reload()} />;
  if (view === "dashboard" || view === "reports") return <FinanceDashboard data={data as FinanceData} />;
  if (view === "pricing") { const pricing = data as { packages?: Row[]; services?: Row[] }; return <AdminPageLayout><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-emerald-700">Finance workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Pricing</h1><p className="mt-2 text-sm text-slate-500">Published and internal pricing records remain backed by the finance tables.</p><div className="mt-6 grid gap-6 xl:grid-cols-2"><section><h2 className="mb-3 font-extrabold">Packages</h2><FinanceTable rows={pricing.packages ?? []} /></section><section><h2 className="mb-3 font-extrabold">Services</h2><FinanceTable rows={pricing.services ?? []} /></section></div></AdminPageLayout>; }
  const rows = Array.isArray(data) ? data : ((data as { data?: Row[] })?.data ?? []);
  return <AdminPageLayout><div><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-emerald-700">Finance workspace</p><h1 className="mt-2 text-3xl font-extrabold capitalize tracking-tight">{view.replaceAll("-", " ")}</h1><p className="mt-2 text-sm text-slate-500">Authoritative finance records with server-side totals and pagination.</p></div><div className="mt-6">{rows.length ? <FinanceTable rows={rows} /> : <EmptyState title={`No ${view.replaceAll("-", " ")} records yet.`} description="Create records through the connected finance workflow or API." />}</div></AdminPageLayout>;
}

function FinanceDashboard({ data }: { data: FinanceData }) {
  const kpis = data?.kpis ?? {}; const value = (key: string) => { const item = kpis[key]; if (item && typeof item === "object") return Object.entries(item).map(([currency, amount]) => `${currency} ${amount}`).join(" · ") || "0"; return item ?? "0"; };
  return <AdminPageLayout><p className="text-xs font-extrabold uppercase tracking-[0.16em] text-emerald-700">Finance workspace</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Financial control center</h1><p className="mt-2 text-sm text-slate-500">Totals stay grouped by currency so reporting never combines incompatible amounts.</p>{data.currency_warning && <div className="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{data.currency_warning}</div>}<div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><StatCard label="Total invoiced" value={value("total_invoiced")} /><StatCard label="Confirmed payments" value={value("confirmed_payments")} tone="success" /><StatCard label="Outstanding" value={value("outstanding_receivables")} tone="warning" /><StatCard label="Net cash flow" value={value("net_cash_flow")} /></div><div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><StatCard label="Overdue receivables" value={value("overdue_receivables")} tone="warning" /><StatCard label="Pending verification" value={value("pending_payment_verification")} /><StatCard label="Active subscriptions" value={value("active_subscriptions")} /><StatCard label="Monthly recurring revenue" value={value("monthly_recurring_revenue")} tone="success" /></div><div className="mt-6"><FinanceTable rows={Object.entries(data.by_currency ?? {}).map(([currency, totals]) => ({ currency, ...totals }))} /></div></AdminPageLayout>;
}

function FinanceTable({ rows }: { rows: Row[] }) { if (!rows.length) return <EmptyState />; const columns = Object.keys(rows[0]).slice(0, 8); return <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white"><table className="w-full min-w-[680px] text-left text-sm"><thead><tr className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400">{columns.map((column) => <th key={column} className="px-4 py-3 font-bold">{column.replaceAll("_", " ")}</th>)}</tr></thead><tbody>{rows.slice(0, 50).map((row, index) => <tr key={String(row.id ?? row.number ?? row.currency ?? index)} className="border-b border-slate-100 last:border-0">{columns.map((column) => <td key={column} className="px-4 py-3 text-slate-700">{column === "status" && typeof row[column] === "string" ? <StatusIndicator status={row[column] as string} /> : typeof row[column] === "object" ? JSON.stringify(row[column]) : String(row[column] ?? "—")}</td>)}</tr>)}</tbody></table></div>; }
