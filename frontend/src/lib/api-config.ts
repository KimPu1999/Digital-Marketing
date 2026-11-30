const configuredApiUrl = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/$/, "");

/** Keep local API cookies readable when the app is opened as localhost or 127.0.0.1. */
export function apiUrl(): string {
  if (typeof window === "undefined") return configuredApiUrl;

  try {
    const url = new URL(configuredApiUrl);
    const localHosts = new Set(["localhost", "127.0.0.1"]);
    if (localHosts.has(url.hostname) && localHosts.has(window.location.hostname)) {
      url.hostname = window.location.hostname;
    }
    return url.toString().replace(/\/$/, "");
  } catch {
    return configuredApiUrl;
  }
}

export function apiOrigin(): string {
  return apiUrl().replace(/\/api$/, "");
}
