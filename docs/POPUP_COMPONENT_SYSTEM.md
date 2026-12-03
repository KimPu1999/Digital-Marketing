# Popup Component System

The shared popup primitives live in `frontend/src/components/modal.tsx`.

## Components

- `BaseModal`: responsive dialog shell with title, description, scrollable body, optional footer, close button, Escape handling, and configurable backdrop dismissal.
- `CloseButton`: icon button with an accessible label and tooltip title. Use it for every dismissible popup.
- `ConfirmDialog`: destructive or irreversible action confirmation. It deliberately disables backdrop dismissal.
- `useOverlayLifecycle`: applies document scroll locking and restores focus when an overlay closes.

## Usage

```tsx
<BaseModal open={open} onClose={() => setOpen(false)} title="Edit record" description="Update the saved details.">
  <form>{/* fields */}</form>
</BaseModal>
```

Keep server errors inside the dialog, preserve entered values after failed submission, and close only after the API request succeeds. Use `dismissOnBackdrop={false}` for forms where accidental dismissal would be costly.
