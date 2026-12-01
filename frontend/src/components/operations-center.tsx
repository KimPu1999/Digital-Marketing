"use client";

import { useAdminRequest } from "@/lib/admin-api";

type Payload = { data: Record<string, unknown> };

export function OperationsCenter({ section = "overview" }: { section?: string }) {
  const path = section === "readiness" ? "/admin/launch/readiness" : section === "health" ? "/admin/system/health" : section === "flags" ? "/admin/system/feature-flags" : "/admin/system/overview";
  const response = useAdminRequest<Payload>(path, { data: {} });
  if (response.loading) return <div className="rounded-2xl border border-slate-200 bg-white p-8 text-sm font-semibold text-slate-500">Loading operations data…</div>;
  if (response.error) return <div className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-sm font-semibold text-rose-700">{response.error}</div>;
  const data = response.data.data;
  return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Production operations</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{section === "readiness" ? "Launch readiness" : section === "health" ? "System health" : section === "flags" ? "Feature flags" : "System overview"}</h1><p className="mt-2 text-sm text-slate-500">Verified runtime signals only. Unavailable measurements remain unavailable.</p><div className="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">{Object.entries(data).map(([key, value]) => <div className="rounded-2xl border border-slate-200 bg-white p-5" key={key}><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{key.replaceAll("_", " ")}</p><p className="mt-3 break-words text-sm font-bold text-slate-900">{typeof value === "object" ? JSON.stringify(value) : String(value ?? "—")}</p></div>)}</div></main>;
}
