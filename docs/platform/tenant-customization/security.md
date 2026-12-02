# Security

Hostname input rejects schemes, paths, queries, fragments, ports, IP literals, invalid labels, and reserved infrastructure names. Domain uniqueness is checked inside a transaction. Disconnects retain records and disable routing state. Existing Sanctum, administrator, permission, CSRF, and audit boundaries are reused.
