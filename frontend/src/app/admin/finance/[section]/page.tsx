import { FinancePage } from "@/components/finance";

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <FinancePage view={section} />;
}
