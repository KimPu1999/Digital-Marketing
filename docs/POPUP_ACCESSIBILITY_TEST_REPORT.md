# Popup Accessibility Test Report

## Automated/static checks

- Shared dialogs expose `role="dialog"` and `aria-modal="true"`.
- Titles and descriptions are connected through `aria-labelledby` and `aria-describedby`.
- Close controls have `aria-label` and `title` text.
- Escape handling and body scroll locking are implemented in one shared lifecycle utility.
- Reduced-motion support is present in the global stylesheet.

## Manual checks

The following should be verified in a running browser for each migrated screen: keyboard open/close, focus return, tab order, backdrop behavior, long-content scrolling, mobile layout, dark mode contrast, failed submission preservation, and successful submission closure.

Status for this pass: static checks implemented; live browser checklist not run because no local dev server was available during the session.
