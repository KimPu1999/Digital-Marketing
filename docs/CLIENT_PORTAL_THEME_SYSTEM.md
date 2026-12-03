# Client Portal Theme System

The root layout applies the stored appearance before hydration. The client shell then synchronizes the preference without reloading or refetching business data.

Supported values:

- `light`: fixed premium light palette.
- `dark`: fixed Midnight palette.
- `system`: follows `prefers-color-scheme` and updates when the OS preference changes.

The local browser preference is stored as `northstar.theme`. A `storage` listener keeps open tabs synchronized. Theme state does not contain credentials or tenant data.

Semantic CSS variables are the source of truth and are exposed through Tailwind theme aliases. Existing legacy utility classes receive focused dark-mode compatibility overrides while page components migrate to semantic classes.
