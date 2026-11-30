# CRM permissions

The role seeder adds `crm.read`, `crm.manage`, `crm.convert`, and `crm.export`. Sales Manager receives unrestricted CRM permissions within the admin boundary. Sales Representative receives CRM permissions with owner-based scoping for core CRM records and exports. Super Admin receives all permissions. Backend middleware and query scoping remain the source of truth; frontend navigation only hides unavailable CRM links.
