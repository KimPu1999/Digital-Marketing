import { FinancePage } from "@/components/finance";

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  // Keep the short, human-facing URL as an alias for the accounting overview.
  // The API exposes accounting resources below /accounting/overview, not
  // /accounting itself.
  return <FinancePage view={section === "accounting" ? "accounting-overview" : section} />;
}
