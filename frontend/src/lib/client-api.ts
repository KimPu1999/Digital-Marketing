"use client";

import { csrfHeaders, ensureCsrfCookie } from "@/lib/csrf";
import { apiOrigin, apiUrl } from "@/lib/api-config";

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

export const clientGet = <T,>(path: string) => request<T>(path);
export const clientMutate = <T,>(path: string, method: string, body?: unknown) => request<T>(path, { method, body: body instanceof FormData ? body : body === undefined ? undefined : JSON.stringify(body) });
