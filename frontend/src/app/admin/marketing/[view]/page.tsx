import { MarketingWorkspace } from "@/components/marketing-workspace";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ view: string }> }) {
  const { view } = await params;
  return <MarketingWorkspace view={view} />;
}
