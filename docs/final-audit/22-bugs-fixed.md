# Bugs fixed

- Added release-time authorization synchronization and additive migration coverage.
- Removed services.manage from the sales-manager built-in role and revoked the existing database grant safely.
- Fixed the client project route production build by adding Suspense around the client hook consumer and declaring instant=false for the configured Next.js build.
