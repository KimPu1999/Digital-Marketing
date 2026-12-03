"use client";

import { useEffect, useId, useRef } from "react";
import { X, AlertTriangle } from "lucide-react";

let openOverlays = 0;

export function useOverlayLifecycle(open: boolean, onClose: () => void, dismissOnEscape: boolean) {
  const previousFocus = useRef<HTMLElement | null>(null);
  useEffect(() => {
    if (!open) return;
    previousFocus.current = document.activeElement as HTMLElement | null;
    openOverlays += 1;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const focusDialog = () => {
      const dialog = document.querySelector<HTMLElement>('[role="dialog"]');
      const first = dialog?.querySelector<HTMLElement>('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
      first?.focus();
    };
    const handleKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape" && dismissOnEscape && openOverlays === 1) onClose();
      if (event.key === "Tab") {
        const dialog = document.querySelector<HTMLElement>('[role="dialog"]');
        const focusable = dialog ? Array.from(dialog.querySelectorAll<HTMLElement>('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')).filter((item) => !item.hasAttribute("disabled")) : [];
        if (!focusable.length) return;
        const first = focusable[0]; const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
      }
    };
    document.addEventListener("keydown", handleKeyDown);
    window.requestAnimationFrame(focusDialog);
    return () => {
      document.removeEventListener("keydown", handleKeyDown);
      openOverlays = Math.max(0, openOverlays - 1);
      document.body.style.overflow = previousOverflow;
      previousFocus.current?.focus();
    };
  }, [dismissOnEscape, onClose, open]);
}

export function CloseButton({ onClick, label = "Close dialog" }: { onClick: () => void; label?: string }) {
  return <button type="button" onClick={onClick} aria-label={label} title={label} className="rounded-lg p-2 text-muted-foreground transition hover:bg-muted hover:text-foreground focus:outline-none focus:ring-4 focus:ring-emerald-100"><X size={18} aria-hidden="true" /></button>;
}

export function BaseModal({ open, onClose, title, description, children, footer, size = "md", dismissOnBackdrop = true, dismissOnEscape = true }: { open: boolean; onClose: () => void; title: string; description?: string; children: React.ReactNode; footer?: React.ReactNode; size?: "sm" | "md" | "lg" | "xl"; dismissOnBackdrop?: boolean; dismissOnEscape?: boolean }) {
  const titleId = useId();
  const descriptionId = useId();
  useOverlayLifecycle(open, onClose, dismissOnEscape);
  if (!open) return null;
  const widths = { sm: "max-w-md", md: "max-w-xl", lg: "max-w-2xl", xl: "max-w-4xl" };
  return <div className="ns-modal-backdrop fixed inset-0 z-[100] flex items-end justify-center p-4 sm:items-center" onMouseDown={(event) => { if (dismissOnBackdrop && event.target === event.currentTarget) onClose(); }}><section role="dialog" aria-modal="true" aria-labelledby={titleId} aria-describedby={description ? descriptionId : undefined} className={`ns-modal-panel flex max-h-[min(92vh,900px)] w-full ${widths[size]} flex-col overflow-hidden rounded-2xl border border-border bg-surface-elevated shadow-2xl`}><header className="flex shrink-0 items-start justify-between gap-4 border-b border-border px-5 py-4"><div><h2 id={titleId} className="text-lg font-extrabold text-foreground">{title}</h2>{description && <p id={descriptionId} className="mt-1 text-sm text-muted-foreground">{description}</p>}</div><CloseButton onClick={onClose} /></header><div className="min-h-0 flex-1 overflow-y-auto px-5 py-5">{children}</div>{footer && <footer className="flex shrink-0 flex-wrap justify-end gap-2 border-t border-border px-5 py-4">{footer}</footer>}</section></div>;
}

export function ConfirmDialog({ open, onClose, onConfirm, title, message, confirmLabel = "Confirm", busy = false }: { open: boolean; onClose: () => void; onConfirm: () => void; title: string; message: string; confirmLabel?: string; busy?: boolean }) {
  return <BaseModal open={open} onClose={onClose} title={title} size="sm" dismissOnBackdrop={false} dismissOnEscape={!busy}><div className="flex gap-3"><AlertTriangle className="mt-0.5 shrink-0 text-amber-500" size={20} aria-hidden="true" /><p className="text-sm leading-6 text-muted-foreground">{message}</p></div><div className="mt-6 flex justify-end gap-2"><button type="button" onClick={onClose} disabled={busy} className="rounded-lg border border-border px-4 py-2 text-sm font-bold text-foreground">Cancel</button><button type="button" onClick={onConfirm} disabled={busy} className="rounded-lg bg-rose-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-50">{busy ? "Working…" : confirmLabel}</button></div></BaseModal>;
}
