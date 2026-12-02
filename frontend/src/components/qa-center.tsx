"use client";

import { useAdminRequest } from "@/lib/admin-api";
import { formatUiValue } from "@/components/ui-value";

type Check = { key: string; label: string; status: "passed" | "failed" | "not_recorded"; evidence?: Record<string, unknown> };
type ArtifactSummary = { status: "recorded" | "not_recorded"; count: number };
type QaDashboard = {
  data: {
    status: "ready" | "conditional" | "not_ready";
    checks: Check[];
    test_runs: ArtifactSummary;
    coverage: ArtifactSummary;
    bugs: ArtifactSummary;
    release_readiness: { status: string; release_blockers: Check[]; manual_review_required: Check[] };
  };
};

const fallback: QaDashboard = { data: { status: "conditional", checks: [], test_runs: { status: "not_recorded", count: 0 }, coverage: { status: "not_recorded", count: 0 }, bugs: { status: "not_recorded", count: 0 }, release_readiness: { status: "conditional", release_blockers: [], manual_review_required: [] } } };

function statusStyle(status: string) {
  if (status === "passed" || status === "ready") return "bg-emerald-50 text-emerald-700";
  if (status === "failed" || status === "not_ready") return "bg-red-50 text-red-700";
  return "bg-amber-50 text-amber-800";
}

function display(value: unknown) {
  if (value === null || value === undefined || value === "") return "—";
  return formatUiValue(value);
}

export function QaCenter() {
  const response = useAdminRequest<QaDashboard>("/admin/qa/dashboard", fallback);
  const data = response.data.data;
  const checks = Array.isArray(data.checks) ? data.checks : [];
  const cards = [
    ["Release readiness", data.status],
    ["Imported test runs", `${data.test_runs.count} · ${data.test_runs.status}`],
    ["Coverage artifacts", `${data.coverage.count} · ${data.coverage.status}`],
    ["Bug artifacts", `${data.bugs.count} · ${data.bugs.status}`],
  ];

  if (response.loading) return <main className="grid gap-4"><div className="h-8 w-56 animate-pulse rounded bg-slate-200" /><div className="h-32 animate-pulse rounded-2xl bg-slate-200" /></main>;
  if (response.error) return <main className="rounded-2xl border border-red-200 bg-red-50 p-6 text-sm font-semibold text-red-700">{response.error}</main>;

  return <main>
    <p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Quality assurance</p>
    <div className="mt-2 flex flex-wrap items-end justify-between gap-4"><div><h1 className="text-3xl font-extrabold tracking-tight text-slate-950">QA center</h1><p className="mt-2 max-w-2xl text-sm text-slate-500">Verified runtime checks and imported CI evidence. Missing evidence stays visible as not recorded.</p></div><button type="button" onClick={response.reload} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Refresh</button></div>
    <div className="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{cards.map(([label, value]) => <div className="rounded-2xl border border-slate-200 bg-white p-5" key={label}><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{label}</p><p className={`mt-3 inline-flex rounded-full px-2.5 py-1 text-sm font-extrabold ${statusStyle(String(value).split(" · ")[0])}`}>{value}</p></div>)}</div>
    <section className="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white"><div className="border-b border-slate-200 p-5"><h2 className="font-extrabold">Release checks</h2><p className="mt-1 text-sm text-slate-500">Runtime and repository evidence used by the release review.</p></div><div className="divide-y divide-slate-100">{checks.map((check) => <div className="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between" key={check.key}><div><p className="font-bold text-slate-800">{check.label}</p><p className="mt-1 break-all text-xs text-slate-500">{display(check.evidence)}</p></div><span className={`w-fit rounded-full px-2.5 py-1 text-xs font-extrabold ${statusStyle(check.status)}`}>{check.status.replaceAll("_", " ")}</span></div>)}{!checks.length && <p className="p-8 text-center text-sm text-slate-500">No QA checks were returned.</p>}</div></section>
    <p className="mt-5 text-xs text-slate-500">Command execution is intentionally unavailable from the admin workspace. Run the documented CI commands and import verified artifacts through the deployment process.</p>
  </main>;
}
