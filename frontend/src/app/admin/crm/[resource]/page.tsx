import { CrmPage } from "@/components/crm";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ resource: string }> }) {
  const { resource } = await params;
  return <CrmPage view={resource} />;
}
