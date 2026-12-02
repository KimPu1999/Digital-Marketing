"use client";

import { csrfHeaders, ensureCsrfCookie } from "@/lib/csrf";
import { apiOrigin, apiUrl } from "@/lib/api-config";

const pendingGetRequests = new Map<string, Promise<unknown>>();

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  const send = () => fetch(apiUrl() + path, { ...init, credentials: "include", headers: { Accept: "application/json", ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...csrfHeaders(), ...(init.headers ?? {}) } });
  if (!["GET", "HEAD", "OPTIONS"].includes(method)) await ensureCsrfCookie(apiOrigin());
  let response = await send();
  if (response.status === 419 && !["GET", "HEAD", "OPTIONS"].includes(method)) { await ensureCsrfCookie(apiOrigin(), true); response = await send(); }
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(payload.message ?? (response.status === 401 ? "Please sign in again." : response.status === 403 ? "This customer account is not authorized for that record." : response.status === 419 ? "The security token expired. Refresh the page and try again." : `Request failed with ${response.status}.`));
  return payload as T;
}

export const clientGet = <T,>(path: string, signal?: AbortSignal) => {
  // A caller-provided signal opts out of sharing so navigation can cancel its own request.
  if (signal) return request<T>(path, { signal });
  const key = `${apiUrl()}${path}`;
  const existing = pendingGetRequests.get(key);
  if (existing) return existing as Promise<T>;
  const pending = request<T>(path);
  pendingGetRequests.set(key, pending);
  return pending.finally(() => pendingGetRequests.delete(key));
};
export const clientMutate = <T,>(path: string, method: string, body?: unknown) => request<T>(path, { method, body: body instanceof FormData ? body : body === undefined ? undefined : JSON.stringify(body) });
