import { OperationsCenter } from "@/components/operations-center";

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <OperationsCenter section={section} />;
}
