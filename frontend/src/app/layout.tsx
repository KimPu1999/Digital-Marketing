import type { Metadata } from "next";
import { Suspense } from "react";
import "./globals.css";
import { Analytics } from "@/components/analytics";
import { JsonLd, organizationJsonLd, metadataForPath } from "@/lib/seo";

export const metadata: Metadata = metadataForPath("/");

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="en" data-scroll-behavior="smooth" suppressHydrationWarning><body suppressHydrationWarning><Suspense fallback={<div className="min-h-screen bg-slate-50" />}>{children}</Suspense><JsonLd data={organizationJsonLd()} /><Analytics /></body></html>;
}
