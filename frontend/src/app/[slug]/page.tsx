import { notFound } from "next/navigation";
import { CmsPageRenderer } from "@/components/cms-renderer";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const apiUrl = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
  const response = await fetch(`${apiUrl}/content/pages/${encodeURIComponent(slug)}`, { cache: "no-store" }).catch(() => null);
  if (!response?.ok) notFound();
  const payload = await response.json() as { data: Parameters<typeof CmsPageRenderer>[0]["page"] };
  return <CmsPageRenderer page={payload.data} />;
}
