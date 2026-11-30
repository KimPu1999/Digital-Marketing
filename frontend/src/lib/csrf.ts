"use client";

function xsrfToken(): string | null {
  if (typeof document === "undefined") return null;
  const value = document.cookie.split("; ").find((cookie) => cookie.startsWith("XSRF-TOKEN="))?.slice("XSRF-TOKEN=".length);
  return value ? decodeURIComponent(value) : null;
}

export async function ensureCsrfCookie(apiOrigin: string) {
  const response = await fetch(`${apiOrigin}/sanctum/csrf-cookie`, { credentials: "include", headers: { Accept: "application/json" } });
  if (!response.ok) throw new Error(`Unable to initialize the security token (${response.status}).`);
}

export function csrfHeaders(): HeadersInit {
  const token = xsrfToken();
  return token ? { "X-XSRF-TOKEN": token } : {};
}
