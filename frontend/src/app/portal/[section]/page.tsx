import { ClientPortalPage } from "@/components/client-portal";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <ClientPortalPage view={section} />;
}
