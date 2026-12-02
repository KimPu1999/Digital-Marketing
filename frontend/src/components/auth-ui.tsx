"use client";

import { Eye, EyeOff } from "lucide-react";
import { useState } from "react";

export function PasswordInput({ label, value, onChange, autoComplete = "current-password", error, minLength, maxLength }: { label: string; value: string; onChange: (value: string) => void; autoComplete?: string; error?: string; minLength?: number; maxLength?: number }) {
  const [visible, setVisible] = useState(false);
  return <label className="grid gap-2 text-sm font-bold text-slate-700">{label}<span className="relative"><input className="h-11 w-full rounded-lg border border-slate-200 bg-white px-3 pr-11 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100" type={visible ? "text" : "password"} value={value} onChange={(event) => onChange(event.target.value)} autoComplete={autoComplete} minLength={minLength} maxLength={maxLength} aria-invalid={Boolean(error)} required /><button type="button" onClick={() => setVisible((current) => !current)} className="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-500 hover:text-emerald-700" aria-label={visible ? `Hide ${label.toLowerCase()}` : `Show ${label.toLowerCase()}`}>{visible ? <EyeOff size={18} /> : <Eye size={18} />}</button></span>{error && <span className="text-xs font-semibold text-red-600">{error}</span>}</label>;
}

export function AuthLayout({ eyebrow, title, description, children }: { eyebrow: string; title: string; description: string; children: React.ReactNode }) {
  return <main className="flex min-h-screen items-center justify-center bg-slate-50 px-5 py-10"><div className="grid w-full max-w-5xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_30px_80px_-40px_rgba(15,23,42,0.35)] lg:grid-cols-[0.8fr_1.2fr]"><div className="hidden bg-slate-950 p-12 text-white lg:block"><div className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-xl font-extrabold text-slate-950">N</div><p className="mt-24 text-sm font-bold uppercase tracking-[0.18em] text-emerald-300">{eyebrow}</p><h1 className="mt-4 text-4xl font-extrabold leading-tight tracking-[-0.05em]">{title || "Make the next step clear."}</h1><p className="mt-5 max-w-sm leading-7 text-slate-300">{description}</p></div><div className="p-7 sm:p-12">{children}</div></div></main>;
}

export function AuthNotice({ message, error = false }: { message: string; error?: boolean }) { return <div role={error ? "alert" : "status"} className={`rounded-xl border p-4 text-sm ${error ? "border-red-200 bg-red-50 text-red-700" : "border-emerald-200 bg-emerald-50 text-emerald-700"}`}>{message}</div>; }
