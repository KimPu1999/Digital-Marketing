# Raw JSON inventory

## Findings

The frontend contained generic table and detail renderers that displayed nested API values with `JSON.stringify`, including finance tables, finance-group tables, client-portal panels, operations cards, growth cards, CRM detail drawers, AI values, security values, QA values, and CRM client related records.

## Resolution

The shared `ui-value` formatter now renders booleans, arrays, and objects as readable labels and compact key/value summaries. Generic tables use this formatter instead of exposing serialized payloads. Request bodies, stream parsing, search normalization, and editable JSON configuration controls remain serialization concerns rather than response rendering.

## Remaining intentional serialization

`JSON.stringify` remains in API request construction, analytics event submission, stream parsing, and JSON configuration editors where a structured value must be submitted or edited. These are not raw API response displays.
