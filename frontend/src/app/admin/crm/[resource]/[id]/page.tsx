import { CrmClientDetail } from "@/components/crm-client-detail";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ resource: string; id: string }> }) {
  const { resource, id } = await params;
  if (resource === "clients") return <CrmClientDetail id={id} />;
  return <main className="mx-auto max-w-7xl p-6"><p className="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">This CRM detail page is available for clients. Open the record from the client list.</p></main>;
}
