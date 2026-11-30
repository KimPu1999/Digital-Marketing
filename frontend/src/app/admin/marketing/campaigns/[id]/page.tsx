import { MarketingCampaignDetail } from "@/components/marketing-workspace";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <MarketingCampaignDetail id={id} />;
}
