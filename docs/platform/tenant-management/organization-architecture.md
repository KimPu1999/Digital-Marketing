# Organization architecture

## Current state

`Client` is the platform tenant-like aggregate. `ClientMembership` links a client to a user with a role string and lifecycle status. This is sufficient for the current overview KPI, but it is not an organization tree.

## Target state

Introduce tenant-scoped organization nodes with explicit parent, type, effective dates, and ownership. Branches, departments, and teams should reference those nodes rather than encode hierarchy in free text. All queries must include tenant scope and all mutations must emit an audit event.

## Not implemented in this milestone

No organization-node migration or inferred hierarchy was added because existing company and finance entity rows do not establish a safe tenant boundary.
