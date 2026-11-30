import { BusinessIntelligencePage } from "@/components/business-intelligence";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <BusinessIntelligencePage section={section} />;
}
