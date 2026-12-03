# Northstar — Phase 20.2.3 Report

## Root cause

The dark-mode CSS cascade mapped `.text-slate-500` and `.text-slate-400` to `var(--muted)`. In the centralized token system, `--muted` is the muted surface color, not the readable text color. Dashboard descriptions, KPI labels, sidebar metadata, and profile metadata therefore inherited a dark surface value. Warning/error utility classes also retained light-mode text values on dark status surfaces.

## Fixes

- Mapped dark muted text utilities to `--muted-foreground` (`#94A3B8`).
- Added readable dark overrides for amber warnings, red errors, blue information text, and Emerald links.
- Added Midnight input/select/textarea colors and border treatment.
- Added theme-aware WebKit and Firefox scrollbar styling for the client sidebar.
- Tightened dashboard KPI cards and changed the desktop layout to four columns, with three columns on large tablet/desktop widths, two on tablet, and one on mobile.
- Reduced KPI label tracking and improved label/value hierarchy.
- Updated dashboard cards, billing panels, campaign panels, quick actions, and membership warnings to use semantic surfaces and borders.
- Preserved active-membership warning logic and all Laravel authorization/data behavior.

## Verification

- `npm run build` passed; 99 routes generated.
- `git diff --check` passed.
- Existing portal authorization tests remain the regression reference: 13 tests, 75 assertions passed in the previous verification run.
- Browser computed-style inspection, screenshots, and the Next.js development overlay could not be inspected because browser control is unavailable in this environment. No claim is made that the reported development indicator was browser-verified.

## Remaining limitation

Some legacy account and generic collection components still use light-oriented utility classes. The global semantic compatibility selectors now cover common surfaces and text, but those components should be migrated fully to semantic classes during their dedicated page redesigns.
