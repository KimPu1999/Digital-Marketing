import { ClientPortalPage } from "@/components/client-portal";

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <ClientPortalPage view="project-detail" projectId={id} />;
}
