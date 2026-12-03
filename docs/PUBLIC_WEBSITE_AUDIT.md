# Public Website Audit

The prior implementation used a static preview content module with API hydration. The key defect was service detail routing: the route rejected CMS service slugs not present in the local preview array. The services page also lacked live category discovery and search.

The repaired surface uses the existing `/api/content/services` and `/api/content/service-categories` endpoints, preserves published filtering, and reports unavailable/empty states without inventing records.

