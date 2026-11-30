"use client";

import { useCallback, useEffect, useState } from "react";
import { csrfHeaders, ensureCsrfCookie } from "@/lib/csrf";
import { apiOrigin, apiUrl } from "@/lib/api-config";

export type ApiPagination<T> = { data: T[]; meta?: { current_page: number; last_page: number; total: number; per_page: number } };
export type AdminUser = { id: number; name: string; email: string; roles?: string[]; permissions?: string[] };
export type AdminState<T> = { data: T; loading: boolean; error: string | null };
const pendingGetRequests = new Map<string, Promise<unknown>>();

function unavailableMessage(error: unknown): Error {
  if (error instanceof TypeError && error.message.toLowerCase().includes("fetch")) {
    return new Error("The admin API is unavailable. Start the Laravel server on port 8000 and try again.");
  }
  return error instanceof Error ? error : new Error("The admin request could not be completed.");
}

function httpMessage(status: number, fallback?: string) {
  if (status === 401) return "Your administrator session has expired. Please sign in again.";
  if (status === 403) return "You do not have permission to perform this administrator action.";
  if (status === 404) return "The requested admin resource was not found.";
  if (status === 419) return "The security token expired. Refresh the page and try again.";
  if (status === 422) return fallback ?? "Please check the submitted fields.";
  if (status >= 500) return "The admin API encountered a server error. Check the Laravel logs.";
  return fallback ?? `Request failed with ${status}.`;
}

function canRetryCsrf(path: string, method: string) {
  return !["GET", "HEAD", "OPTIONS"].includes(method) && path !== "/sanctum/csrf-cookie";
}

async function apiRequest<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  const API_URL = apiUrl();
  const API_ORIGIN = apiOrigin();
  const run = async (): Promise<T> => {
    const request = async () => {
      const controller = new AbortController();
      const timeout = window.setTimeout(() => controller.abort(), method === "GET" ? 10000 : 20000);
      try {
        return await fetch(`${API_URL}${path}`, { ...init, credentials: "include", signal: init.signal ?? controller.signal, headers: { Accept: "application/json", ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...csrfHeaders(), ...(init.headers ?? {}) } });
      } finally { window.clearTimeout(timeout); }
    };
    let response: Response;
    try {
      if (!["GET", "HEAD", "OPTIONS"].includes(method) && path !== "/sanctum/csrf-cookie") await ensureCsrfCookie(API_ORIGIN);
      response = await request();
      if (response.status === 419 && canRetryCsrf(path, method)) {
        await ensureCsrfCookie(API_ORIGIN, true);
        response = await request();
      }
      if (["GET", "HEAD"].includes(method) && [408, 425, 429, 500, 502, 503, 504].includes(response.status)) {
        await new Promise((resolve) => window.setTimeout(resolve, 250));
        response = await request();
      }
    } catch (error) {
      throw unavailableMessage(error);
    }
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(httpMessage(response.status, payload.message ?? payload.error));
    return payload as T;
  };
  if (!["GET", "HEAD"].includes(method)) return run();
  const key = `${method}:${API_URL}${path}`;
  const existing = pendingGetRequests.get(key);
  if (existing) return existing as Promise<T>;
  const pending = run();
  pendingGetRequests.set(key, pending);
  try { return await pending; } finally { pendingGetRequests.delete(key); }
}

export async function csrfCookie() {
  try {
    await ensureCsrfCookie(apiOrigin());
  } catch (error) {
    throw unavailableMessage(error);
  }
}
export async function adminLogin(email: string, password: string, remember = false) { await csrfCookie(); return apiRequest<{ data: AdminUser }>("/auth/login", { method: "POST", body: JSON.stringify({ email, password, remember }) }); }
export async function adminLogout() { return apiRequest<{ message: string }>("/auth/logout", { method: "POST" }); }
export async function adminMe() { return apiRequest<{ data: AdminUser }>("/auth/me"); }

export function useAdminRequest<T>(path: string, fallback: T): AdminState<T> & { reload: () => void } {
  const [state, setState] = useState<AdminState<T>>({ data: fallback, loading: true, error: null });
  const [revision, setRevision] = useState(0);
  const reload = useCallback(() => setRevision((value) => value + 1), []);
  useEffect(() => { let active = true; apiRequest<T>(path).then((payload) => { if (active) setState({ data: payload, loading: false, error: null }); }).catch((error: unknown) => { if (active) setState((current) => ({ ...current, loading: false, error: error instanceof Error ? error.message : "Unable to load admin data." })); }); return () => { active = false; }; }, [path, revision]);
  return { ...state, reload };
}

export function useCurrentAdmin(enabled = true): AdminState<AdminUser | null> & { reload: () => void } {
  const state = useAdminRequest<{ data: AdminUser | null }>(enabled ? '/auth/me' : '/health', { data: null });
  return { data: enabled ? state.data.data : null, loading: enabled ? state.loading : false, error: enabled ? state.error : null, reload: state.reload };
}

export async function adminGet<T>(path: string) { return apiRequest<T>(path); }
export async function adminMutate<T>(path: string, method: string, body?: unknown) { return apiRequest<T>(path, { method, body: body instanceof FormData ? body : body === undefined ? undefined : JSON.stringify(body) }); }
export async function adminDownload(path: string) { const response = await fetch(apiUrl() + path, { credentials: "include", headers: { Accept: "text/csv" } }); if (!response.ok) throw new Error("Download failed with " + response.status + "."); return response.blob(); }

export const adminApi = { get: adminGet, mutate: adminMutate };
