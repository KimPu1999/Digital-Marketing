import type { ReactNode } from "react";

export function formatUiValue(value: unknown, depth = 0): string {
  if (value === null || value === undefined || value === "") return "—";
  if (typeof value === "boolean") return value ? "Yes" : "No";
  if (typeof value !== "object") return String(value);
  if (depth > 2) return "Details available";
  if (Array.isArray(value)) return value.length ? value.slice(0, 5).map((item) => formatUiValue(item, depth + 1)).join(" · ") + (value.length > 5 ? ` · +${value.length - 5} more` : "") : "None";
  const entries = Object.entries(value as Record<string, unknown>);
  return entries.length ? entries.slice(0, 6).map(([key, item]) => `${key.replaceAll("_", " ")}: ${formatUiValue(item, depth + 1)}`).join(" · ") + (entries.length > 6 ? " · More details available" : "") : "None";
}

export function UiValue({ value, className }: { value: unknown; className?: string }): ReactNode {
  return <span className={className}>{formatUiValue(value)}</span>;
}
