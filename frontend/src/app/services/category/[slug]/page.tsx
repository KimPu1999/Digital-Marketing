import { PublicServiceCategoryPage } from "@/components/public-services";
import { getPageMetadata } from "@/lib/seo-data";

export const instant = false;
export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  return getPageMetadata("/services/category/" + slug, "Service Category | Northstar Digital");
}
export default async function Page({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  return <PublicServiceCategoryPage slug={slug} />;
}
