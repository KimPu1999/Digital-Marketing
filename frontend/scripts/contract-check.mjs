import assert from "node:assert/strict";
import ts from "typescript";
import fs from "node:fs";
import path from "node:path";
import process from "node:process";

const root = process.cwd();
const requiredFiles = [
  "src/lib/admin-api.ts",
  "src/lib/csrf.ts",
  "src/components/qa-center.tsx",
  "src/app/admin/qa/page.tsx",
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


/* Executable regression tests for the actual Laravel support response envelope. */
const source = fs.readFileSync(path.join(root, "src/lib/client-portal-contract.ts"), "utf8");
const compiled = ts.transpileModule(source, { compilerOptions: { module: ts.ModuleKind.ESNext, target: ts.ScriptTarget.ES2022 } }).outputText;
const { parsePaginator, parseSupportResponse, selectSupportOrganization } = await import("data:text/javascript;base64," + Buffer.from(compiled).toString("base64"));
const paginator = { data: [{ id: 1, number: "TKT-1" }], current_page: 1, last_page: 1, per_page: 20, total: 1 };
const org = { id: 10, identifier: "CLI-10", full_name: "Synthetic client" };
const active = { data: paginator, membership: { has_membership: true, client_count: 1, email_verified: true }, organizations: [org] };
const inactive = { data: { ...paginator, data: [], total: 0 }, membership: { has_membership: false, client_count: 0, email_verified: true }, organizations: [] };
assert.equal(parseSupportResponse(active).membership.has_membership, true);
assert.equal(parseSupportResponse(inactive).membership.has_membership, false);
assert.deepEqual(parseSupportResponse(active).data.data, paginator.data);
assert.throws(() => parseSupportResponse(active.data), /Invalid support membership response/);
assert.throws(() => parseSupportResponse({ ...active, membership: {} }), /Invalid support membership response/);
assert.throws(() => parseSupportResponse({ ...active, organizations: [] }), /Invalid support membership response/);
assert.throws(() => parsePaginator({ data: [] }), /Invalid paginated response/);
assert.equal(selectSupportOrganization([org], ""), "10");
const second = { id: 11, identifier: "CLI-11", full_name: "Second client" };
assert.equal(selectSupportOrganization([org, second], ""), "");
assert.equal(selectSupportOrganization([org, second], "11"), "11");
assert.equal(selectSupportOrganization([org, second], "99"), "");
assert.equal(selectSupportOrganization([], "10"), "");
assert.equal(selectSupportOrganization([second], "10"), "11");
const component = fs.readFileSync(path.join(root, "src/components/client-portal.tsx"), "utf8");
for (const marker of ['parseSupportResponse(await clientGet<unknown>("/client/support-tickets"', 'payload?.data.data', 'await refresh();', 'Refresh membership status', 'disabled={!canSubmit}', 'view === "settings"', 'parsePaginator(response.data)', '"/client/settings", "PUT"']) {
  assert.ok(component.includes(marker), "Missing client portal integration: " + marker);
}
console.log("Client portal response parser and organization selection regression checks passed.");
