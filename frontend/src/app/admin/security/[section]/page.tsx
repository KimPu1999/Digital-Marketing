import { SecurityCenter } from "@/components/security-center";

export default async function Page({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  return <SecurityCenter section={section} />;
}
