"use client";

let refreshPromise: Promise<void> | null = null;

function xsrfToken(): string | null {
  if (typeof document === "undefined") return null;
  const value = document.cookie.split("; ").find((cookie) => cookie.startsWith("XSRF-TOKEN="))?.slice("XSRF-TOKEN=".length);
  return value ? decodeURIComponent(value) : null;
}

export async function ensureCsrfCookie(apiOrigin: string, force = false) {
  if (!force && xsrfToken()) return;
  if (refreshPromise) return refreshPromise;
  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 10000);
  refreshPromise = fetch(`${apiOrigin}/sanctum/csrf-cookie`, { credentials: "include", headers: { Accept: "application/json" }, signal: controller.signal })
    .then((response) => {
      if (!response.ok) throw new Error(`Unable to initialize the security token (${response.status}).`);
    })
    .finally(() => {
      window.clearTimeout(timeout);
      refreshPromise = null;
    });
  return refreshPromise;
}

export function csrfHeaders(): HeadersInit {
  const token = xsrfToken();
  return token ? { "X-XSRF-TOKEN": token } : {};
}
