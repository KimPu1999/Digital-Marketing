# Client Portal Design System

The portal uses the existing Northstar Emerald/Midnight tokens from `globals.css`: Emerald primary actions, Midnight text, Slate secondary text, white surfaces, and restrained Slate borders. Dark mode is controlled through the existing `data-theme` attribute and the shared `northstar.theme` preference.

## Interaction rules

- Minimum navigation/action target is approximately 40px.
- Icon-only controls have accessible labels and visible focus rings.
- Active navigation uses Emerald 50 with Emerald 700 text.
- Cards use 10–12px radius, compact padding, and minimal shadows.
- Empty, loading, and error states are distinct; API failures are not shown as empty records.
- Financial amounts are rendered from API data and are never calculated from frontend-entered values.
