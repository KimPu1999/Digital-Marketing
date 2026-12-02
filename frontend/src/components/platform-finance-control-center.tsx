"use client";

import { useEffect, useState } from "react";
import { adminGet } from "@/lib/admin-api";
import { AdminPageLayout, ErrorState, LoadingSkeleton, StatCard } from "@/components/admin-ui";

type OperationalData = {
  tenant_counts: Record<string, number>;
  configuration_counts: Record<string, number>;
  posting_health: Record<string, number>;
  reconciliation: { status: string; reason: string };
  recovery: { status: string; reason: string };
  last_verified_at: string;
  boundary: string;
};

export function PlatformFinanceControlCenter() {
  const [data, setData] = useState<OperationalData | null>(null);
  const [error, setError] = useState<string | null>(null);
  useEffect(() => { let active = true; void adminGet<{ data: OperationalData }>("/admin/platform/finance/control-center").then((response) => { if (active) setData(response.data); }).catch((reason) => { if (active) setError(reason instanceof Error ? reason.message : "Unable to load finance operations."); }); return () => { active = false; }; }, []);
  if (error) return <ErrorState message={error} onRetry={() => window.location.reload()} />;
  if (!data) return <LoadingSkeleton rows={5} />;
  return <AdminPageLayout><p className="text-xs font-extrabold uppercase tracking-[0.2em] text-emerald-700">Platform administration</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">Tenant finance operations</h1><p className="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Configuration and accounting-health metadata across finance-enabled tenants. Confidential tenant financial amounts remain outside this view.</p><div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><StatCard label="Finance entitled" value={data.tenant_counts.finance_entitled} /><StatCard label="Finance enabled" value={data.tenant_counts.finance_enabled} tone="success" /><StatCard label="Requires setup" value={data.tenant_counts.requiring_accounting_setup} tone="warning" /><StatCard label="Finance restricted" value={data.tenant_counts.finance_restricted} tone="warning" /></div><div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><StatCard label="Tenant legal entities" value={data.configuration_counts.legal_entities} /><StatCard label="Tenant accounting books" value={data.configuration_counts.accounting_books} /><StatCard label="Config blockers" value={data.configuration_counts.books_with_configuration_errors} tone="warning" /><StatCard label="Posting exceptions" value={data.posting_health.unresolved_posting_events} tone="warning" /></div><section className="mt-6 grid gap-4 md:grid-cols-2"><div className="rounded-2xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold text-slate-950">Control status</h2><p className="mt-3 text-sm text-slate-600">Reconciliation: <strong>{data.reconciliation.status}</strong></p><p className="mt-1 text-sm text-slate-600">Recovery verification: <strong>{data.recovery.status}</strong></p><p className="mt-4 text-xs leading-5 text-slate-500">{data.reconciliation.reason} {data.recovery.reason}</p></div><div className="rounded-2xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold text-slate-950">Boundary</h2><p className="mt-3 text-sm leading-6 text-slate-600">{data.boundary}</p><p className="mt-4 text-xs text-slate-500">Verified {new Date(data.last_verified_at).toLocaleString()}</p></div></section></AdminPageLayout>;
}
