import { BankingAccountDetail } from "@/components/banking";
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <BankingAccountDetail id={id} />; }
