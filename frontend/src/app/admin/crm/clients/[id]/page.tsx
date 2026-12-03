import { CrmClientDetail } from "@/components/crm-client-detail";

export const instant = false;

export default async function ClientDetailPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <CrmClientDetail id={id} />;
}
