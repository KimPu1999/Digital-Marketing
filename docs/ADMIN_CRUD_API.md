# Admin CRUD API Contract

The frontend uses the centralized `adminGet` and `adminMutate` clients. Existing route conventions are preserved:

- `GET /api/admin/{resource}` — list
- `GET /api/admin/{resource}/{id}` — detail
- `POST /api/admin/{resource}` — create
- `PATCH`/`PUT /api/admin/{resource}/{id}` — authorized update
- `DELETE /api/admin/{resource}/{id}` — only where the resource policy permits

Specialized transitions such as publish, restore, approve, verify, reconcile, suspend, and close remain separate endpoints. Responses must retain pagination, capabilities, and validation metadata; failed responses are not treated as success.
