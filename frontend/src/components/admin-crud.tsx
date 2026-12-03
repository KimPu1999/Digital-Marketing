"use client";

import Link from "next/link";
import { Archive, Copy, Download, Ellipsis, Eye, History, Pencil, RotateCcw, Trash2 } from "lucide-react";

export type AdminRowAction = {
  key: "view" | "edit" | "delete" | "archive" | "restore" | "duplicate" | "download" | "history" | "more";
  label: string;
  href?: string;
  onClick?: () => void;
  disabled?: boolean;
  destructive?: boolean;
};

const icons = { view: Eye, edit: Pencil, delete: Trash2, archive: Archive, restore: RotateCcw, duplicate: Copy, download: Download, history: History, more: Ellipsis };

export function AdminRowActions({ actions }: { actions: AdminRowAction[] }) {
  return <div className="flex items-center justify-end gap-1" role="group" aria-label="Record actions">{actions.map((action) => { const Icon = icons[action.key]; const className = `inline-flex h-8 w-8 items-center justify-center rounded-lg transition focus:outline-none focus:ring-2 focus:ring-emerald-500 ${action.destructive ? "text-rose-600 hover:bg-rose-50" : "text-slate-500 hover:bg-slate-100 hover:text-emerald-700"} disabled:cursor-not-allowed disabled:opacity-40`; return action.href ? <Link key={action.key} href={action.href} className={className} aria-label={action.label} title={action.label}><Icon size={15} aria-hidden="true" /></Link> : <button key={action.key} type="button" className={className} onClick={action.onClick} disabled={action.disabled} aria-label={action.label} title={action.label}><Icon size={15} aria-hidden="true" /></button>; })}</div>;
}

export function AdminActionMenu({ actions }: { actions: AdminRowAction[] }) {
  return <details className="relative"><summary className="flex h-8 w-8 cursor-pointer list-none items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="More record actions" title="More actions"><Ellipsis size={16} /></summary><div className="absolute right-0 top-9 z-20 min-w-40 rounded-xl border border-slate-200 bg-white p-1 shadow-xl">{actions.map((action) => action.href ? <Link key={action.key} href={action.href} className="block rounded-lg px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">{action.label}</Link> : <button key={action.key} type="button" onClick={action.onClick} disabled={action.disabled} className="block w-full rounded-lg px-3 py-2 text-left text-xs font-bold text-slate-700 hover:bg-slate-50 disabled:opacity-40">{action.label}</button>)}</div></details>;
}
