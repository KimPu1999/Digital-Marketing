import { PublicServiceDetailPage } from "@/components/public-services";
import { getPageMetadata } from "@/lib/seo-data";

export const instant = false;
export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  return getPageMetadata("/services/" + slug, "Digital Marketing Service | Northstar Digital");
}
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <PublicServiceDetailPage slug={slug} />; }
