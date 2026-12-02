export type PortalRow = Record<string, unknown>;
export type PortalPaginator = { data: PortalRow[]; current_page: number; last_page: number; per_page: number; total: number };
export type ClientOrganization = { id: number; identifier: string; full_name: string };
export type SupportResponse = { data: PortalPaginator; membership: { has_membership: boolean; client_count: number; email_verified: boolean }; organizations: ClientOrganization[] };

function object(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}
function integer(value: unknown): value is number {
  return typeof value === "number" && Number.isSafeInteger(value);
}
export function parsePaginator(value: unknown): PortalPaginator {
  if (!object(value) || !Array.isArray(value.data) || !value.data.every(object) ||
      !integer(value.current_page) || value.current_page < 1 ||
      !integer(value.last_page) || value.last_page < 1 ||
      !integer(value.per_page) || value.per_page < 1 ||
      !integer(value.total) || value.total < 0) {
    throw new Error("Invalid paginated response from the client API.");
  }
  return { data: value.data, current_page: value.current_page, last_page: value.last_page, per_page: value.per_page, total: value.total };
}
export function parseSupportResponse(value: unknown): SupportResponse {
  if (!object(value) || !object(value.membership) ||
      typeof value.membership.has_membership !== "boolean" ||
      !integer(value.membership.client_count) || value.membership.client_count < 0 ||
      typeof value.membership.email_verified !== "boolean" ||
      !Array.isArray(value.organizations) ||
      !value.organizations.every(org => object(org) && integer(org.id) && org.id > 0 &&
        typeof org.identifier === "string" && typeof org.full_name === "string") ||
      value.membership.client_count !== value.organizations.length ||
      value.membership.has_membership !== (value.organizations.length > 0)) {
    throw new Error("Invalid support membership response. Refresh or contact the agency.");
  }
  return { data: parsePaginator(value.data), membership: {
    has_membership: value.membership.has_membership,
    client_count: value.membership.client_count,
    email_verified: value.membership.email_verified
  }, organizations: value.organizations as ClientOrganization[] };
}
export function selectSupportOrganization(organizations: ClientOrganization[], selected: string): string {
  if (organizations.length === 1) return String(organizations[0].id);
  return organizations.some(org => String(org.id) === selected) ? selected : "";
}
