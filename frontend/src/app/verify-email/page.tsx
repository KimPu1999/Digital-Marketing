"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";

export default function Page() {
  const verified = useSearchParams().get("verified") === "1";
  return <main className="flex min-h-screen items-center justify-center bg-slate-50 px-5"><div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm"><div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</div><h1 className="mt-5 text-2xl font-extrabold text-slate-950">{verified ? "Email verified" : "Verification link"}</h1><p className="mt-3 text-sm leading-6 text-slate-500">{verified ? "Your email address is verified. You can sign in to continue." : "This verification link may be invalid or expired."}</p><Link href="/login" className="mt-6 inline-flex h-11 items-center justify-center rounded-lg bg-emerald-600 px-5 text-sm font-bold text-white hover:bg-emerald-700">Go to sign in</Link></div></main>;
}
