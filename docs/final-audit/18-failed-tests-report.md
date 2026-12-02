# Failed tests report

Initial failures found and fixed:

1. PhaseThreeApiTest allowed sales-manager to manage services. The built-in permission registry was corrected and migration 2026_12_02_000700 removes the over-grant from existing databases.
2. The frontend production build rejected usePathname on the client project route outside Suspense. The route now uses Suspense and instant=false for the configured cache-components build.

Final backend and frontend verification passed after both fixes.
