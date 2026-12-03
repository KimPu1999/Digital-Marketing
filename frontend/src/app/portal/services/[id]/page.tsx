import { Suspense } from "react";
import { ClientPortalPage } from "@/components/client-portal";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <Suspense fallback={<div className="flex min-h-screen items-center justify-center bg-slate-50 text-sm text-slate-500">Loading client workspace…</div>}><ClientPortalPage view="service-detail" serviceId={id} /></Suspense>;
}
