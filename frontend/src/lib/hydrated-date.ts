import { useSyncExternalStore } from "react";

const subscribe = () => () => {};
const getServerSnapshot = () => "";
const getToday = () => new Date().toISOString().slice(0, 10);

export function useHydratedToday() {
  return useSyncExternalStore(subscribe, getToday, getServerSnapshot);
}

export function datePresets(today: string): Record<string, [string, string]> {
  if (!today) return {};
  const date = new Date(`${today}T00:00:00Z`);
  const offset = (days: number) => new Date(date.getTime() - days * 86400000).toISOString().slice(0, 10);
  return {
    today: [today, today],
    last7: [offset(6), today],
    last30: [offset(29), today],
    last90: [offset(89), today],
  };
}
