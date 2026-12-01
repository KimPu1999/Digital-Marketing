"use client";

import { useAdminRequest } from "@/lib/admin-api";

type Agent = { id: number; name: string; slug: string; status: string; automation_level: string; allowed_tools?: string[]; runs_count?: number };
type Payload = { data: { data?: Agent[] } };

export function AiAgentsCenter() {
  const response = useAdminRequest<Payload>("/admin/ai/agents", { data: { data: [] } });
  const agents = response.data?.data?.data ?? [];
  return <main><p className="text-xs font-extrabold uppercase tracking-[0.18em] text-emerald-700">AI operations</p><h1 className="mt-2 text-3xl font-extrabold">Agent registry</h1><p className="mt-2 max-w-2xl text-sm text-slate-500">Versioned agents produce proposals through the existing AI gateway. Tool calls and higher-autonomy runs remain approval-gated.</p>{response.error && <p className="mt-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-700">{response.error}</p>}<section className="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">{agents.map((agent) => <article className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" key={agent.id}><div className="flex items-start justify-between gap-3"><h2 className="font-extrabold text-slate-900">{agent.name}</h2><span className="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-bold uppercase text-slate-600">{agent.status}</span></div><p className="mt-2 text-xs text-slate-500">{agent.slug} · {agent.automation_level}</p><p className="mt-4 text-sm text-slate-600">{agent.allowed_tools?.length ?? 0} approved tool definitions · {agent.runs_count ?? 0} runs</p></article>)}{!agents.length && <article className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500">No agents are configured. Create a draft from the secured admin API before publishing.</article>}</section></main>;
}
