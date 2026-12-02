# Platform administrator guide

Sign in at `http://localhost:3000/admin/login`, then open **Getting started** from the admin sidebar.

Platform administrators should first review **Platform control center**, **Tenant management**, and **Workspace management**. Approve or activate a business only through the existing platform workflows and required permissions. The setup dashboard marks platform access and workspace state from the current session and database records; it does not approve registrations or provision tenants automatically.

Useful routes:

- `/admin/getting-started`
- `/admin/platform`
- `/admin/platform/tenants`
- `/admin/platform/workspaces`
- `/admin/security/invitations`

Do not use a shared credential, bypass tenant authorization, or enable live payment/bank settlement providers as part of local setup.
