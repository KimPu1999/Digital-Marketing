import { ProjectManagementPage } from "@/components/project-management";

export const instant = false;

export default async function Page({ params }: { params: Promise<{ view: string }> }) {
  const { view } = await params;
  return <ProjectManagementPage view={view} />;
}
