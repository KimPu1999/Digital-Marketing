# Workspace architecture

`clients` remains the tenant authority. `workspace_definitions` is the allowlisted operational registry. `tenant_workspace_settings` stores only tenant preference and configuration version; it does not grant permissions or bypass subscriptions. `feature_definitions` links modules to workspaces and stores non-executable metadata. `resource_definitions` names measurable units; usage events and reservations are separate append-oriented foundations.

Unknown definitions are denied. Editable metadata never becomes a route, service, middleware, or executable code reference.
