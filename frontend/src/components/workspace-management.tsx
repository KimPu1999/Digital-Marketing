"use client";

import { useState } from "react";
import { adminGet, adminMutate, useAdminRequest } from "@/lib/admin-api";

type Workspace = { key: string; name: string; platform_available: boolean; tenant_preference: boolean; provisioning_status: string; configuration_version: number; effective_access: boolean; denial_reason?: string | null };
type Dashboard = { data: { kpis: Record<string, number>; workspaces: { key: string; name: string; availability_status: string; features_count: number }[]; resources: { key: string; name: string; unit: string; measurement_window: string }[]; measurement_source: string } };
type TenantResponse = { data: { tenant: { id: number; identifier: string; full_name: string; status: string }; workspaces: Workspace[] } };

const emptyDashboard: Dashboard = { data: { kpis: {}, workspaces: [], resources: [], measurement_source: "" } };
const emptyTenant: TenantResponse = { data: { tenant: { id: 0, identifier: "", full_name: "", status: "" }, workspaces: [] } };

export function WorkspaceManagement() {
  const dashboard = useAdminRequest<Dashboard>("/admin/platform/workspaces/overview", emptyDashboard);
  const tenants = useAdminRequest<{ data: { data: { id: number; identifier: string; full_name: string }[] } }>("/admin/platform/tenants?per_page=100", { data: { data: [] } });
  const [tenantId, setTenantId] = useState("");
  const [tenant, setTenant] = useState<TenantResponse>(emptyTenant);
  const [busy, setBusy] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  async function selectTenant(id: string) {
    setTenantId(id); setMessage(null);
    if (!id) { setTenant(emptyTenant); return; }
    setBusy("load");
    try { setTenant(await adminGet<TenantResponse>(`/admin/platform/tenants/${id}/workspace-settings`)); }
    catch (error) { setMessage(error instanceof Error ? error.message : "Unable to load workspace settings."); }
    finally { setBusy(null); }
  }

  async function toggle(workspace: Workspace) {
    if (!tenantId) return;
    setBusy(workspace.key); setMessage(null);
    try {
      const response = await adminMutate<{ manifest: Workspace[] }>(`/admin/platform/tenants/${tenantId}/workspace-settings`, "PATCH", { workspace_key: workspace.key, enabled: !workspace.tenant_preference, expected_version: workspace.configuration_version, reason: "Workspace setting changed from the Phase 05 management console." });
      setTenant({ ...tenant, data: { ...tenant.data, workspaces: response.manifest } });
      dashboard.reload();
      setMessage(`${workspace.name} is now ${workspace.tenant_preference ? "disabled" : "enabled"}.`);
    } catch (error) { setMessage(error instanceof Error ? error.message : "The workspace change was rejected."); }
    finally { setBusy(null); }
  }

  const kpi = (key: string) => dashboard.data.data.kpis[key] ?? "—";
  return (
    <main>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Platform control plane</p><h1 className="mt-2 text-3xl font-extrabold tracking-tight">Workspace management</h1><p className="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Authoritative workspace availability, tenant preferences, and resource definitions. Changes are versioned and audited.</p></div>
        <button className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700" onClick={() => { dashboard.reload(); if (tenantId) void selectTenant(tenantId); }}>Refresh</button>
      </div>
      {dashboard.error && <p className="mt-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">{dashboard.error}</p>}
      {message && <p className="mt-5 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{message}</p>}
      <section className="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-6">{[["Registered workspaces", "total_workspaces"], ["Globally available", "globally_available_workspaces"], ["Enabled tenant workspaces", "enabled_tenant_workspaces"], ["Restricted", "restricted_workspaces"], ["Registered modules", "registered_modules"], ["Active overrides", "active_tenant_overrides"]].map(([label, key]) => <div key={key} className="rounded-2xl border border-slate-200 bg-white p-4"><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{label}</p><p className="mt-2 text-2xl font-extrabold">{kpi(key)}</p><p className="mt-1 text-xs text-slate-400">Database-backed</p></div>)}</section>
      <section className="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div className="rounded-2xl border border-slate-200 bg-white p-5"><div className="flex items-center justify-between"><div><h2 className="font-extrabold">Workspace registry</h2><p className="mt-1 text-xs text-slate-500">Only registered application workspaces appear here.</p></div><span className="text-xs text-slate-400">{dashboard.data.data.measurement_source}</span></div><div className="mt-4 divide-y divide-slate-100">{dashboard.data.data.workspaces.map((workspace) => <div className="flex items-center justify-between gap-4 py-3" key={workspace.key}><div><p className="font-bold">{workspace.name}</p><p className="mt-1 text-xs text-slate-500">{workspace.key} · {workspace.features_count} registered modules</p></div><span className="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-bold capitalize text-emerald-700">{workspace.availability_status}</span></div>)}{!dashboard.data.data.workspaces.length && <p className="py-8 text-sm text-slate-500">No workspace definitions are available until the additive migration is applied.</p>}</div></div>
        <div className="rounded-2xl border border-slate-200 bg-white p-5">
          <h2 className="font-extrabold">Tenant workspace settings</h2>
          <p className="mt-1 text-xs text-slate-500">Select a tenant to review and change its preference. Effective access still depends on lifecycle, entitlement, provisioning, and member permissions.</p>
          <select value={tenantId} onChange={(event) => void selectTenant(event.target.value)} className="mt-4 h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm"><option value="">Select tenant…</option>{tenants.data.data.data.map((item) => <option key={item.id} value={item.id}>{item.full_name} · {item.identifier}</option>)}</select>
          {tenant.data.tenant.id > 0 && <div className="mt-4"><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{tenant.data.tenant.full_name} · {tenant.data.tenant.status}</p><div className="mt-3 grid gap-3">{tenant.data.workspaces.map((workspace) => <div className="rounded-xl border border-slate-100 p-3" key={workspace.key}><div className="flex items-start justify-between gap-3"><div><p className="font-bold">{workspace.name}</p><p className="mt-1 text-xs text-slate-500">{workspace.effective_access ? "Effective access available" : (workspace.denial_reason ?? "Restricted")} · v{workspace.configuration_version}</p></div><button disabled={busy !== null || !workspace.platform_available} onClick={() => void toggle(workspace)} className={`rounded-lg px-3 py-1.5 text-xs font-bold ${workspace.tenant_preference ? "bg-slate-100 text-slate-700" : "bg-emerald-600 text-white"}`}>{busy === workspace.key ? "Saving…" : workspace.tenant_preference ? "Disable" : "Enable"}</button></div></div>)}</div></div>}
          {busy === "load" && <p className="mt-4 text-xs text-slate-500">Loading tenant configuration…</p>}
        </div>
      </section>
      <section className="mt-6 rounded-2xl border border-slate-200 bg-white p-5"><h2 className="font-extrabold">Resource registry</h2><div className="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">{dashboard.data.data.resources.map((resource) => <div key={resource.key} className="rounded-xl bg-slate-50 p-4"><p className="font-bold">{resource.name}</p><p className="mt-1 text-xs text-slate-500">{resource.key} · {resource.unit} · {resource.measurement_window.replaceAll("_", " ")}</p></div>)}</div></section>
    </main>
  );
}
