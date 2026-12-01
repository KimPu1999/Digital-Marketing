"use client";

import { useAdminRequest } from "@/lib/admin-api";

type Dashboard = { data: { profiles: number; events_24h: number; active_sources: number; draft_messages: number; consent_withdrawals: number } };

export function CdpCenter() {
  const response = useAdminRequest<Dashboard>("/admin/cdp/dashboard", { data: { profiles: 0, events_24h: 0, active_sources: 0, draft_messages: 0, consent_withdrawals: 0 } });
  const data = response.data?.data;
  const cards = [["Unified profiles", data?.profiles ?? 0], ["Events, 24h", data?.events_24h ?? 0], ["Active sources", data?.active_sources ?? 0], ["Draft messages", data?.draft_messages ?? 0], ["Consent withdrawals", data?.consent_withdrawals ?? 0]];
  return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">Customer data platform</p><h1 className="mt-2 text-3xl font-extrabold">CDP & omnichannel</h1><p className="mt-2 max-w-2xl text-sm text-slate-500">Deterministic identity resolution, consent-aware events, and provider-ready message drafts. Website analytics remains on the existing analytics ingestion path.</p>{response.error && <p className="mt-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">{response.error}</p>}<div className="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">{cards.map(([label, value]) => <div className="rounded-2xl border border-slate-200 bg-white p-5" key={String(label)}><p className="text-xs font-bold uppercase tracking-wide text-slate-500">{label}</p><p className="mt-3 text-2xl font-extrabold text-slate-950">{value}</p></div>)}</div><section className="mt-6 rounded-2xl border border-slate-200 bg-white p-6"><h2 className="font-extrabold">Operational boundary</h2><p className="mt-2 text-sm leading-6 text-slate-600">Messages are created as drafts only after channel-specific consent is granted. Provider credentials, delivery callbacks, frequency limits, and live sending remain configuration-required.</p></section></main>;
}
