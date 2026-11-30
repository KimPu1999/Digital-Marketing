import { PerformanceCenter } from "@/components/performance-center";

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <PerformanceCenter section={section} />;
}
