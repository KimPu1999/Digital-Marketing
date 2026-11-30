"use client";

const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");
export type AuthUser = { id: number; name: string; email: string; status?: string; email_verified?: boolean; phone?: string | null; company_name?: string | null; timezone?: string; language?: string; theme?: string; roles?: string[] };

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  let response: Response;
  try { response = await fetch(`${API_URL}${path}`, { ...init, credentials: "include", headers: { Accept: "application/json", ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...(init.headers ?? {}) } }); } catch { throw new Error("The authentication service is unavailable. Start the Laravel server on port 8000 and try again."); }
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(payload.message ?? `Request failed with ${response.status}.`);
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
