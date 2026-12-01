import { PlatformTenantDetail } from "@/components/platform-tenant-detail";

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <PlatformTenantDetail id={id} />;
}
