"use client";

import { csrfHeaders, ensureCsrfCookie } from "@/lib/csrf";
import { apiOrigin, apiUrl } from "@/lib/api-config";
export type AuthUser = { id: number; name: string; email: string; status?: string; email_verified?: boolean; phone?: string | null; company_name?: string | null; timezone?: string; language?: string; theme?: string; roles?: string[] };
let authenticatedUserRequest: Promise<{ data: AuthUser }> | null = null;

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  const API_URL = apiUrl();
  const API_ORIGIN = apiOrigin();
  const canRetryCsrf = method === "POST" && ["/auth/login", "/auth/admin-login", "/auth/customer-login", "/auth/logout"].includes(path);
  const send = () => { const controller = new AbortController(); const timeout = window.setTimeout(() => controller.abort(), method === "GET" ? 10000 : 20000); return fetch(`${API_URL}${path}`, { ...init, credentials: "include", signal: init.signal ?? controller.signal, headers: { Accept: "application/json", ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...csrfHeaders(), ...(init.headers ?? {}) } }).finally(() => window.clearTimeout(timeout)); };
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
    const message = status === 401 ? "The email or password is incorrect." : status === 403 ? payload.message ?? "This account is not allowed to sign in." : status === 419 ? "The security token expired. Refresh the page and try again." : status === 422 ? payload.message ?? "Please check the submitted fields." : status >= 500 ? "The authentication service encountered a server error." : payload.message ?? `Request failed with ${status}.`;
    throw new Error(message);
  }
  return payload as T;
}

export async function registerAccount(payload: Record<string, unknown>) { return request<{ data: AuthUser; message: string }>("/auth/register", { method: "POST", body: JSON.stringify(payload) }); }
export async function customerLogin(email: string, password: string, remember: boolean) { return request<{ data: AuthUser }>("/auth/customer-login", { method: "POST", body: JSON.stringify({ email, password, remember }) }); }
export function authMe() { if (authenticatedUserRequest) return authenticatedUserRequest; authenticatedUserRequest = request<{ data: AuthUser }>("/auth/me").finally(() => { authenticatedUserRequest = null; }); return authenticatedUserRequest; }
export async function authLogout() { return request<{ message: string }>("/auth/logout", { method: "POST" }); }
export async function resendVerification() { return request<{ message: string }>("/auth/email/resend", { method: "POST" }); }
export type RegistrationPlan = { id: number; name: string; slug: string; description?: string | null; currency?: string; billing_frequency?: string; price?: string | null; setup_fee?: string | null; features?: string[]; finance_prices?: Array<{ id: number; currency: string; billing_frequency: string; price: string; setup_fee: string; trial_days: number }> };
export type BusinessRegistration = { id: number; reference: string; status: string; version: number; business: { business_name: string; legal_name?: string | null; business_type?: string | null; industry?: string | null; website?: string | null; country?: string | null; address?: string | null; business_phone?: string | null }; owner: { name: string; email: string; email_verified: boolean }; plan: { id: number; name: string; slug: string; currency: string; billing_frequency: string; price: string; setup_fee: string; trial_days: number } | null; next_action: string };
export async function getRegistrationPlans() { return request<{ data: RegistrationPlan[] }>("/business-registration/plans"); }
export async function getRegistrationStatus() { return request<{ data: BusinessRegistration | null; account: { email_verified: boolean } }>("/business-registration/status"); }
export async function createBusinessRegistration(payload: Record<string, unknown>) { return request<{ data: BusinessRegistration }>("/business-registration", { method: "POST", body: JSON.stringify(payload) }); }
export async function updateBusinessRegistration(id: number, payload: Record<string, unknown>) { return request<{ data: BusinessRegistration }>("/business-registration/" + id, { method: "PATCH", body: JSON.stringify(payload) }); }
export async function selectBusinessRegistrationPlan(id: number, payload: Record<string, unknown>) { return request<{ data: BusinessRegistration }>("/business-registration/" + id + "/select-plan", { method: "POST", body: JSON.stringify(payload) }); }
export async function submitBusinessRegistration(id: number) { return request<{ data: BusinessRegistration }>("/business-registration/" + id + "/submit", { method: "POST" }); }
export async function forgotPassword(email: string) { return request<{ message: string }>("/auth/forgot-password", { method: "POST", body: JSON.stringify({ email }) }); }
export async function resetPassword(payload: Record<string, unknown>) { return request<{ message: string }>("/auth/reset-password", { method: "POST", body: JSON.stringify(payload) }); }
export async function updateProfile(payload: Record<string, unknown>) { return request<{ data: AuthUser }>("/auth/profile", { method: "PUT", body: JSON.stringify(payload) }); }
export async function changePassword(payload: Record<string, unknown>) { return request<{ message: string }>("/auth/password", { method: "PUT", body: JSON.stringify(payload) }); }
