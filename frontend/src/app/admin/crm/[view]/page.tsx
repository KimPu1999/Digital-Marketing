import { CrmPage } from "@/components/crm";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ view: string }> }) {
  const { view } = await params;
  return <CrmPage view={view} />;
}
