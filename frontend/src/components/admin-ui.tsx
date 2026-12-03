"use client";

import { LoaderCircle, Search } from "lucide-react";

const control = "h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100";

export function AdminPageLayout({ children, className = "" }: { children: React.ReactNode; className?: string }) {
  return <div className={`min-w-0 ${className}`}>{children}</div>;
}

export function StatCard({ label, value, detail, tone = "default" }: { label: string; value: React.ReactNode; detail?: string; tone?: "default" | "success" | "warning" }) {
  const toneClass = tone === "success" ? "text-emerald-700" : tone === "warning" ? "text-amber-700" : "text-slate-950";
  return <article className="rounded-xl border border-slate-200 bg-white p-4"><p className="text-xs font-bold uppercase tracking-[0.12em] text-slate-500">{label}</p><p className={`mt-3 text-2xl font-extrabold tracking-tight ${toneClass}`}>{value}</p>{detail && <p className="mt-1 text-xs text-slate-500">{detail}</p>}</article>;
}

export function TableToolbar({ search, onSearch, children, placeholder = "Search records" }: { search: string; onSearch: (value: string) => void; children?: React.ReactNode; placeholder?: string }) {
  return <div className="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center"><label className="relative min-w-0 flex-1"><span className="sr-only">{placeholder}</span><Search size={16} className="absolute left-3 top-3 text-slate-400" /><input className={`${control} w-full pl-9`} value={search} onChange={(event) => onSearch(event.target.value)} placeholder={placeholder} /></label>{children}</div>;
}

export function StatusIndicator({ status }: { status: string }) {
  const positive = ["published", "approved", "qualified", "won", "active"].includes(status);
  const muted = ["archived", "lost", "inactive"].includes(status);
  return <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-extrabold capitalize ${positive ? "bg-emerald-50 text-emerald-700" : muted ? "bg-slate-100 text-slate-500" : "bg-amber-50 text-amber-700"}`}><span className="h-1.5 w-1.5 rounded-full bg-current" />{status}</span>;
}

export function LoadingSkeleton({ rows = 3 }: { rows?: number }) {
  return <div className="grid gap-3" aria-label="Loading"><LoaderCircle className="animate-spin text-emerald-600" size={18} />{Array.from({ length: rows }, (_, index) => <div key={index} className="h-10 animate-pulse rounded-lg bg-slate-100" />)}</div>;
}

export function EmptyState({ title = "No records yet.", description = "There are no records available in this view." }: { title?: string; description?: string }) {
  return <div className="rounded-xl border border-dashed border-slate-200 p-10 text-center"><p className="font-bold text-slate-700">{title}</p>{description && <p className="mt-2 text-sm text-slate-500">{description}</p>}</div>;
}

export function ErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return <div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"><p>{message}</p>{onRetry && <button type="button" onClick={onRetry} className="mt-3 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100">Try again</button>}</div>;
}

export { control as adminControlClass };
export { AdminActionMenu, AdminRowActions, type AdminRowAction } from "@/components/admin-crud";
