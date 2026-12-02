import fs from "node:fs";
import path from "node:path";
import process from "node:process";

const root = process.cwd();
const requiredFiles = [
  "src/lib/admin-api.ts",
  "src/lib/csrf.ts",
  "src/components/qa-center.tsx",
  "src/app/admin/qa/page.tsx",
  "src/components/client-portal.tsx",
  "src/components/marketing-workspace.tsx",
];

for (const relative of requiredFiles) {
  if (!fs.existsSync(path.join(root, relative))) throw new Error(`Missing frontend contract file: ${relative}`);
}

const adminApi = fs.readFileSync(path.join(root, "src/lib/admin-api.ts"), "utf8");
for (const marker of ["ensureCsrfCookie", "response.status === 419", "pendingGetRequests", "credentials: \"include\""]) {
  if (!adminApi.includes(marker)) throw new Error(`Admin API regression: ${marker}`);
}

const qa = fs.readFileSync(path.join(root, "src/components/qa-center.tsx"), "utf8");
for (const marker of ["/admin/qa/dashboard", "not_recorded", "Array.isArray(data.checks)"]) {
  if (!qa.includes(marker)) throw new Error(`QA center contract regression: ${marker}`);
}

console.log(`Frontend contract checks passed (${requiredFiles.length} files, CSRF/session/retry markers verified).`);

const clientPortal = fs.readFileSync(path.join(root, "src/components/client-portal.tsx"), "utf8");
for (const marker of ["type SupportResponse", "view === \"support\" ? response : response.data", "/client/support-tickets", "Refresh membership status", "parseSupportResponse", "recordRows(payload?.data.data)"]) {
  if (!clientPortal.includes(marker)) throw new Error(`Client support contract regression: ${marker}`);
}

console.log("Client support response mapping checks passed (top-level membership, paginator rows, refresh, and contract validation markers verified).");

const marketing = fs.readFileSync(path.join(root, "src/components/marketing-workspace.tsx"), "utf8");
for (const marker of ["ContentCalendarView", "ContentView", "MarketingSettingsView", "/admin/marketing/social/posts?per_page=100", "/admin/marketing/settings", "Provider publication and synchronized metrics", "Create content draft"]) {
  if (!marketing.includes(marker)) throw new Error(`Marketing calendar contract regression: ${marker}`);
}

console.log("Marketing calendar checks passed (local planning, API-backed drafts, and provider publication boundary verified).");
