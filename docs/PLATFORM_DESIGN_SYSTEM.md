# Platform design system — Phase 02

## Tokens

The shared CSS token layer lives in `frontend/src/app/globals.css`.

| Token | Light | Dark |
| --- | --- | --- |
| Background | `#F8FAFC` | `#0B1120` |
| Surface | `#FFFFFF` | `#111827` |
| Primary | `#059669` | `#10B981` |
| Accent | `#047857` | `#34D399` |
| Text | `#0F172A` | `#F9FAFB` |
| Secondary text | `#64748B` | `#94A3B8` |
| Border | `#E2E8F0` | `#1F2937` |

## Shared patterns

`Container`, `PrimaryButton`, `SecondaryButton`, `SectionHeading`, `FAQAccordion`, `Header`, and `Footer` are the shared public primitives. Focus-visible outlines and reduced-motion behavior are global. The public header now includes a services menu, responsive navigation, theme switching, and a persistent header that does not overlap content.

The current marketing pages still contain legacy blue utility classes in some page sections. Those should be migrated to token-backed emerald utilities during the next visual pass; the global token layer and shared shell are already in place.
