import type { Metadata } from "next";
import { Suspense } from "react";
import "./globals.css";
import { Analytics } from "@/components/analytics";
import { JsonLd, organizationJsonLd, metadataForPath } from "@/lib/seo";

export const metadata: Metadata = metadataForPath("/");

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const themeBootstrap = `(()=>{try{const p=localStorage.getItem("northstar.theme")||"system";const d=p==="system"?(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light"):p;document.documentElement.dataset.theme=d}catch(e){document.documentElement.dataset.theme="light"}})()`;
  return <html lang="en" data-scroll-behavior="smooth" suppressHydrationWarning><head><script dangerouslySetInnerHTML={{ __html: themeBootstrap }} /></head><body suppressHydrationWarning><Suspense fallback={<div className="min-h-screen bg-slate-50" />}>{children}</Suspense><JsonLd data={organizationJsonLd()} /><Analytics /></body></html>;
}
