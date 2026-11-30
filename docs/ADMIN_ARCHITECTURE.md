# Admin architecture — Phase 03

The admin application remains a client-side workspace inside the Next.js App Router. `AdminShell` owns session restoration, protected-route redirects, sidebar state, theme state, and shared workspace chrome. `admin-api.ts` owns authenticated requests, CSRF initialization, and API-unavailable errors. Feature modules remain in `admin.tsx` until they become large enough to split without duplicating contracts.

The Laravel API remains the authorization boundary. Frontend navigation and presentation checks do not grant access. Existing content, lead, media, settings, navigation, user, role, and audit endpoints are reused.

Unsupported ERP, client, project, campaign, finance, notification, and monitoring modules are intentionally absent from navigation because their backend contracts do not exist.
