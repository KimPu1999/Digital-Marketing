"use client";

import { csrfHeaders, ensureCsrfCookie } from "@/lib/csrf";

const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
const API_ORIGIN = API_URL.replace(/\/api$/, "");
export type AuthUser = { id: number; name: string; email: string; status?: string; email_verified?: boolean; phone?: string | null; company_name?: string | null; timezone?: string; language?: string; theme?: string; roles?: string[] };

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  const canRetryCsrf = method === "POST" && ["/auth/login", "/auth/admin-login", "/auth/customer-login", "/auth/logout"].includes(path);
  const send = () => fetch(`${API_URL}${path}`, { ...init, credentials: "include", headers: { Accept: "application/json", ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...csrfHeaders(), ...(init.headers ?? {}) } });
  let response: Response;
  try {
    if (!["GET", "HEAD", "OPTIONS"].includes(method)) await ensureCsrfCookie(API_ORIGIN);
    response = await send();
    if (response.status === 419 && canRetryCsrf) {
      await ensureCsrfCookie(API_ORIGIN, true);
      response = await send();
    }
  } catch { throw new Error("The authentication service is unavailable. Start the Laravel server on port 8000 and try again."); }
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    const status = response.status;
    const message = status === 401 ? "The email or password is incorrect." : status === 403 ? "This account is not allowed to sign in." : status === 419 ? "The security token expired. Refresh the page and try again." : status === 422 ? payload.message ?? "Please check the submitted fields." : status >= 500 ? "The authentication service encountered a server error." : payload.message ?? `Request failed with ${status}.`;
    throw new Error(message);
  }
  return payload as T;
}

export async function registerAccount(payload: Record<string, unknown>) { return request<{ data: AuthUser; message: string }>("/auth/register", { method: "POST", body: JSON.stringify(payload) }); }
export async function customerLogin(email: string, password: string, remember: boolean) { return request<{ data: AuthUser }>("/auth/customer-login", { method: "POST", body: JSON.stringify({ email, password, remember }) }); }
export async function authMe() { return request<{ data: AuthUser }>("/auth/me"); }
export async function authLogout() { return request<{ message: string }>("/auth/logout", { method: "POST" }); }
export async function forgotPassword(email: string) { return request<{ message: string }>("/auth/forgot-password", { method: "POST", body: JSON.stringify({ email }) }); }
export async function resetPassword(payload: Record<string, unknown>) { return request<{ message: string }>("/auth/reset-password", { method: "POST", body: JSON.stringify(payload) }); }
export async function updateProfile(payload: Record<string, unknown>) { return request<{ data: AuthUser }>("/auth/profile", { method: "PUT", body: JSON.stringify(payload) }); }
export async function changePassword(payload: Record<string, unknown>) { return request<{ message: string }>("/auth/password", { method: "PUT", body: JSON.stringify(payload) }); }
