"use client";

import { useState } from "react";
import { adminMutate, useAdminRequest } from "@/lib/admin-api";

type Domain = { id: number; domain: string; status: string; domain_type?: string; ownership_status?: string; routing_status?: string; certificate_status: string; client?: { id: number; full_name: string }; configuration_version?: number };
type Overview = { data: { kpis: Record<string, number>; measurement_source: string } };
type List = { data: { data: Domain[]; meta?: { current_page: number; last_page: number; total: number } } };

const emptyOverview: Overview = { data: { kpis: {}, measurement_source: "" } };
const emptyList: List = { data: { data: [] } };

export function DomainManagement() {
  const overview = useAdminRequest<Overview>("/admin/white-label/domains/overview", emptyOverview);
  const domains = useAdminRequest<List>("/admin/white-label/domains?per_page=50", emptyList);
  const tenants = useAdminRequest<{ data: { data: { id: number; full_name: string; identifier: string }[] } }>("/admin/platform/tenants?per_page=100", { data: { data: [] } });
  const [tenantId, setTenantId] = useState("");
  const [hostname, setHostname] = useState("");
  const [token, setToken] = useState("");
  const [selected, setSelected] = useState<number | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  async function addDomain(event: React.FormEvent) {
    event.preventDefault(); setSaving(true); setNotice(null);
    try {
      const response = await adminMutate<{ data: { domain: Domain; verification_token: string; dns: { name: string; value: string; expires_at: string } } }>("/admin/white-label/domains", "POST", { client_id: Number(tenantId), domain: hostname });
      setToken(response.data.verification_token); setSelected(response.data.domain.id); setHostname(""); domains.reload(); overview.reload(); setNotice(`Domain reserved. Publish TXT ${response.data.dns.name} with the one-time challenge shown below.`);
    } catch (error) { setNotice(error instanceof Error ? error.message : "The domain could not be reserved."); }
    finally { setSaving(false); }
  }

  async function verify(id: number) {
    if (!token) return;
    setSaving(true); setNotice(null);
    try { await adminMutate(`/admin/white-label/domains/${id}/verify`, "POST", { verification_token: token }); setToken(""); domains.reload(); overview.reload(); setNotice("Ownership verified. Routing and certificate readiness remain separate states."); }
    catch (error) { setNotice(error instanceof Error ? error.message : "Verification failed."); }
    finally { setSaving(false); }
  }

  async function disconnect(id: number) {
    setSaving(true); setNotice(null);
    try { await adminMutate(`/admin/white-label/domains/${id}/disconnect`, "POST", { reason: "Disconnected from the Phase 06 domain console." }); domains.reload(); overview.reload(); setNotice("Domain disconnected and retained for audit history."); }
    catch (error) { setNotice(error instanceof Error ? error.message : "The domain could not be disconnected."); }
    finally { setSaving(false); }
  }

  const kpi = (key: string) => overview.data.data.kpis[key] ?? "—";
  return <main>
    <div className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Tenant customization</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Domain management</h1><p className="mt-2 max-w-3xl text-sm text-slate-500">Ownership, routing, certificate, and activation are separate states. No domain becomes active from a saved flag alone.</p></div><button onClick={() => { overview.reload(); domains.reload(); }} className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-bold">Refresh</button></div>
    {notice && <p className="mt-5 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{notice}</p>}
    <section className="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">{[["Registered domains", "registered_domains"], ["Custom domains", "custom_domains"], ["Ownership verified", "ownership_verified"], ["Active HTTPS", "active_https"], ["Pending verification", "pending_verification"], ["Routing ready", "routing_ready"], ["Failed", "failed_verification"]].map(([label, key]) => <div key={key} className="rounded-2xl border border-slate-200 bg-white p-4"><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{label}</p><p className="mt-2 text-2xl font-extrabold">{kpi(key)}</p></div>)}</section>
    <section className="mt-6 grid gap-6 xl:grid-cols-[1fr_1.5fr]"><form onSubmit={addDomain} className="rounded-2xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Add custom domain</h2><p className="mt-1 text-xs leading-5 text-slate-500">The hostname is normalized and reserved transactionally. DNS and certificate infrastructure remain deployment-controlled.</p><label className="mt-4 grid gap-1 text-xs font-bold text-slate-600">Tenant<select required value={tenantId} onChange={(event) => setTenantId(event.target.value)} className="h-10 rounded-lg border border-slate-200 px-3 text-sm"><option value="">Select tenant…</option>{tenants.data.data.data.map((tenant) => <option key={tenant.id} value={tenant.id}>{tenant.full_name} · {tenant.identifier}</option>)}</select></label><label className="mt-3 grid gap-1 text-xs font-bold text-slate-600">Hostname<input required value={hostname} onChange={(event) => setHostname(event.target.value)} placeholder="portal.customer.example" className="h-10 rounded-lg border border-slate-200 px-3 text-sm" /></label><button disabled={saving || !tenantId} className="mt-4 h-10 rounded-lg bg-emerald-600 px-4 text-sm font-bold text-white disabled:opacity-50">{saving ? "Saving…" : "Reserve domain"}</button>{token && selected && <div className="mt-5 rounded-xl bg-slate-950 p-4 text-xs text-white"><p className="font-bold">Development verification challenge</p><p className="mt-2 break-all text-emerald-300">{token}</p><button type="button" onClick={() => void verify(selected)} className="mt-3 rounded-lg bg-white px-3 py-2 font-bold text-slate-950">Verify challenge</button></div>}</form>
    <section className="rounded-2xl border border-slate-200 bg-white p-5"><div className="flex items-center justify-between"><div><h2 className="font-extrabold">Registered domains</h2><p className="mt-1 text-xs text-slate-500">Source: {overview.data.data.measurement_source}</p></div><span className="text-xs text-slate-400">{domains.data.data.meta?.total ?? domains.data.data.data.length} records</span></div><div className="mt-4 overflow-x-auto"><table className="w-full text-left text-sm"><thead className="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-400"><tr><th className="py-3 pr-3">Hostname</th><th className="py-3 pr-3">Tenant</th><th className="py-3 pr-3">Ownership</th><th className="py-3 pr-3">Routing</th><th className="py-3 pr-3">Certificate</th><th className="py-3">Action</th></tr></thead><tbody className="divide-y divide-slate-100">{domains.data.data.data.map((domain) => <tr key={domain.id}><td className="py-3 pr-3 font-bold">{domain.domain}<span className="ml-2 rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold">{domain.status}</span></td><td className="py-3 pr-3 text-slate-600">{domain.client?.full_name ?? "—"}</td><td className="py-3 pr-3">{domain.ownership_status ?? "legacy"}</td><td className="py-3 pr-3">{domain.routing_status ?? "unavailable"}</td><td className="py-3 pr-3">{domain.certificate_status}</td><td className="py-3">{domain.status !== "disconnected" && <button disabled={saving} onClick={() => void disconnect(domain.id)} className="text-xs font-bold text-rose-700">Disconnect</button>}</td></tr>)}{!domains.data.data.data.length && <tr><td colSpan={6} className="py-10 text-center text-sm text-slate-500">No domains configured.</td></tr>}</tbody></table></div></section></section>
  </main>;
}
