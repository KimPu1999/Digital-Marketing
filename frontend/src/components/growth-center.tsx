"use client";

import { useAdminRequest, adminMutate } from "@/lib/admin-api";
import { UiValue } from "@/components/ui-value";
import { AdminPageLayout, EmptyState, ErrorState, LoadingSkeleton, StatusIndicator, adminControlClass } from "@/components/admin-ui";
import { useState } from "react";

const paths: Record<string, string> = {
  growth: "/admin/growth/overview",
  domains: "/admin/white-label/domains",
  partners: "/admin/partners",
  languages: "/admin/global/languages",
};

type Props = { area: keyof typeof paths };

export function GrowthCenter({ area }: Props) {
  if (area === "partners") return <PartnersPage />;
  return <GrowthDataPage area={area} />;
}

function GrowthDataPage({ area }: Props) {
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

type Partner = { id: number; name: string; type: string; status: string; code: string; country?: string | null; referral_links_count?: number; created_at?: string };
type PartnerResponse = { data: { data: Partner[]; meta?: { total?: number; current_page?: number; last_page?: number } } };

function PartnersPage() {
  const response = useAdminRequest<PartnerResponse>("/admin/partners?per_page=50", { data: { data: [] } });
  const [open, setOpen] = useState(false); const [saving, setSaving] = useState(false); const [error, setError] = useState<string | null>(null);
  const [form, setForm] = useState({ name: "", type: "technology", country: "" });
  const rows = response.data.data.data;
  async function save(event: React.FormEvent) { event.preventDefault(); setSaving(true); setError(null); try { await adminMutate("/admin/partners", "POST", { ...form, country: form.country || undefined }); setOpen(false); setForm({ name: "", type: "technology", country: "" }); response.reload(); } catch (reason) { setError(reason instanceof Error ? reason.message : "Unable to submit partner."); } finally { setSaving(false); } }
  return <AdminPageLayout><div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Growth & ecosystem</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">Partners</h1><p className="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Manage tenant-aware partner submissions and referral relationships. Live payouts and payment settlement remain infrastructure-controlled.</p></div><button type="button" onClick={() => { setError(null); setOpen(true); }} className="h-10 rounded-lg bg-emerald-600 px-4 text-sm font-extrabold text-white hover:bg-emerald-700">Add partner</button></div>{error && <div className="mt-5"><ErrorState message={error} /></div>}{response.error ? <div className="mt-6"><ErrorState message={response.error} onRetry={response.reload} /></div> : response.loading ? <div className="mt-6"><LoadingSkeleton rows={5} /></div> : <section className="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white"><div className="overflow-x-auto">{rows.length ? <table className="w-full min-w-[720px] text-left text-sm"><thead className="border-b border-slate-100 bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th className="px-5 py-3">Partner</th><th className="px-5 py-3">Type</th><th className="px-5 py-3">Status</th><th className="px-5 py-3">Referral links</th><th className="px-5 py-3">Created</th></tr></thead><tbody className="divide-y divide-slate-100">{rows.map((partner) => <tr key={partner.id}><td className="px-5 py-4"><p className="font-bold text-slate-900">{partner.name}</p><p className="mt-1 text-xs text-slate-500">{partner.code} · {partner.country ?? "Country not set"}</p></td><td className="px-5 py-4 capitalize text-slate-700">{partner.type}</td><td className="px-5 py-4"><StatusIndicator status={partner.status} /></td><td className="px-5 py-4 text-slate-700">{partner.referral_links_count ?? 0}</td><td className="px-5 py-4 text-xs text-slate-500">{partner.created_at ? new Date(partner.created_at).toLocaleDateString() : "—"}</td></tr>)}</tbody></table> : <div className="p-5"><EmptyState title="No partners yet." description="Add a partner submission to begin a referral relationship. Approval and payout settlement remain separate controlled workflows." /></div>}</div></section>}{open && <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/30 p-4 sm:items-center"><form onSubmit={save} className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl"><div className="flex items-center justify-between"><div><p className="text-xs font-bold uppercase tracking-[0.16em] text-emerald-600">Partner onboarding</p><h2 className="mt-1 text-xl font-extrabold">Add partner</h2></div><button type="button" onClick={() => setOpen(false)} className="text-sm font-bold text-slate-500">Close</button></div><div className="mt-5 grid gap-4"><label className="grid gap-1.5 text-xs font-bold text-slate-600">Name<input required className={adminControlClass} value={form.name} onChange={(event) => setForm((current) => ({ ...current, name: event.target.value }))} /></label><label className="grid gap-1.5 text-xs font-bold text-slate-600">Partner type<select className={adminControlClass} value={form.type} onChange={(event) => setForm((current) => ({ ...current, type: event.target.value }))}><option value="technology">Technology</option><option value="marketing">Marketing</option><option value="agency">Agency</option><option value="integration">Integration</option><option value="referral">Referral</option><option value="reseller">Reseller</option></select></label><label className="grid gap-1.5 text-xs font-bold text-slate-600">Country code<input maxLength={2} className={adminControlClass} value={form.country} onChange={(event) => setForm((current) => ({ ...current, country: event.target.value.toUpperCase() }))} placeholder="MM" /></label></div><div className="mt-6 flex justify-end gap-2"><button type="button" onClick={() => setOpen(false)} className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-bold text-slate-600">Cancel</button><button disabled={saving} className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">{saving ? "Submitting…" : "Submit partner"}</button></div></form></div>}</AdminPageLayout>;
}
