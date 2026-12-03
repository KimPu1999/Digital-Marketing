# Modal and Drawer Guidelines

1. Use `BaseModal` for dialogs and `ConfirmDialog` for destructive actions.
2. Every overlay needs a visible top-right close button, an accessible label, and a Cancel action for forms.
3. Keep long content in the modal body with a maximum viewport height; keep title and action areas visible.
4. Lock page scrolling while an overlay is open and restore focus to the invoking control when it closes.
5. Escape and backdrop dismissal are appropriate for read-only detail views. Disable them for destructive confirmation and sensitive multi-step forms.
6. Do not show success or close the dialog until the API request has completed successfully. On failure, show the error and preserve the form.
7. Use semantic theme tokens (`bg-surface-elevated`, `text-foreground`, `border-border`) so dialogs remain readable in both themes.
8. Prefer a drawer only for record detail or contextual workflows. On small screens it must become a full-width, full-height sheet.
