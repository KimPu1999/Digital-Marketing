"use client";

import { useAdminRequest } from "@/lib/admin-api";
import { UiValue } from "@/components/ui-value";

const paths: Record<string, string> = {
  growth: "/admin/growth/overview",
  domains: "/admin/white-label/domains",
  partners: "/admin/partners",
  languages: "/admin/global/languages",
};

type Props = { area: keyof typeof paths };

export function GrowthCenter({ area }: Props) {
  const response = useAdminRequest<{ data: unknown }>(paths[area], { data: [] });
  const payload = response.data?.data;
  const isList = Array.isArray(payload);
  const entries = isList ? payload : Object.entries((payload ?? {}) as Record<string, unknown>);

  return (
    <main>
      <p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Phase 21 foundation</p>
      <h1 className="mt-2 text-3xl font-extrabold capitalize">{area === "growth" ? "Growth overview" : area}</h1>
      <p className="mt-2 max-w-2xl text-sm text-slate-500">Tenant-aware growth, white-label, partner, and global configuration surfaces. Live DNS, payments, and payouts remain infrastructure-controlled.</p>
      {response.loading ? <p className="mt-8 text-sm text-slate-500">Loading…</p> : (
        <section className="mt-8 grid gap-4 md:grid-cols-2">
          {(entries as unknown[]).map((item, index) => {
            const value = Array.isArray(item) ? item[1] : item;
            const label = Array.isArray(item) ? item[0] : `Record ${index + 1}`;
            return <article key={String(label)} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p className="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-400">{String(label)}</p><p className="mt-3 break-words text-sm text-slate-700"><UiValue value={value} /></p></article>;
          })}
          {!entries.length && <article className="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">No records have been measured or configured yet.</article>}
        </section>
      )}
      {response.error && <p className="mt-4 text-sm text-rose-600">{response.error}</p>}
    </main>
  );
}
