# CMS API

Admin endpoints require Sanctum authentication and permissions:

- `GET /api/admin/pages`
- `POST /api/admin/pages`
- `GET /api/admin/pages/{page}`
- `PUT /api/admin/pages/{page}`
- `POST /api/admin/pages/{page}/publish`
- `POST /api/admin/pages/{page}/unpublish`
- `GET /api/admin/pages/{page}/revisions`
- `POST /api/admin/pages/{page}/revisions/{revision}/restore`

Public delivery is `GET /api/content/pages/{slug}` and returns only a public page's published revision. Drafts, private pages, review notes, and permissions are excluded.
